<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../htdocs/custom/letsfixtickets/class/letsfixticketsapicore.class.php';

final class MemoryStore
{
    public array $rows = [];
    public function find(string $key): ?array
    {
        return $this->rows[$key] ?? null;
    }
    public function save(string $key, array $entry): void
    {
        $this->rows[$key] = $entry;
    }
    public function tryClaim(string $key, array $entry): bool
    {
        if (isset($this->rows[$key])) {
            return false;
        }
        $this->rows[$key] = $entry;
        return true;
    }
    public function releaseClaim(string $key): void
    {
        unset($this->rows[$key]);
    }
}

final class DolibarrApiCoreTest extends TestCase
{
    public function testRoleResolution(): void
    {
        self::assertSame('admin', \LetsfixTicketsApiCore::resolveRole(['read' => true, 'write' => true, 'admin' => true, 'socid' => 0]));
        self::assertSame('technician', \LetsfixTicketsApiCore::resolveRole(['read' => true, 'write' => true, 'socid' => 0]));
        self::assertSame('customer', \LetsfixTicketsApiCore::resolveRole(['read' => true, 'write' => true, 'socid' => 7]));
        self::assertSame('customer', \LetsfixTicketsApiCore::resolveRole(['read' => true]));
        self::assertSame('none', \LetsfixTicketsApiCore::resolveRole([]));
    }

    public function testPaginationValidation(): void
    {
        self::assertSame(['limit' => 10, 'offset' => 0], \LetsfixTicketsApiCore::pagination(10, 0));
        foreach ([[0, 0], [-1, 0], [10, -1], [1001, 0]] as [$l, $o]) {
            try {
                \LetsfixTicketsApiCore::pagination($l, $o);
                self::fail('expected 400');
            } catch (\LetsfixTicketsApiException $e) {
                self::assertSame(400, $e->getHttpCode());
            }
        }
    }

    public function testWriteRequiresKeyAndRole(): void
    {
        $store = new MemoryStore();
        try {
            \LetsfixTicketsApiCore::executeWrite($store, 'POST', 'tickets', 'technician', ' ', [], static fn () => []);
            self::fail('expected 400');
        } catch (\LetsfixTicketsApiException $e) {
            self::assertSame(400, $e->getHttpCode());
        }
        try {
            \LetsfixTicketsApiCore::executeWrite($store, 'POST', 'tickets', 'customer', 'k', [], static fn () => []);
            self::fail('expected 403');
        } catch (\LetsfixTicketsApiException $e) {
            self::assertSame(403, $e->getHttpCode());
        }
        self::assertSame([], $store->rows);
    }

    public function testReplayAndConflict(): void
    {
        $store = new MemoryStore();
        $calls = 0;
        $op = static function () use (&$calls): array {
            $calls++;
            return ['id' => 42];
        };
        $payload = ['subject' => 'A', 'b' => 1, 'a' => 2];
        $first = \LetsfixTicketsApiCore::executeWrite($store, 'POST', 'tickets', 'technician', 'k1', $payload, $op);
        $second = \LetsfixTicketsApiCore::executeWrite($store, 'POST', 'tickets', 'admin', 'k1', ['a' => 2, 'b' => 1, 'subject' => 'A'], $op);
        self::assertSame($first, $second);
        self::assertSame(1, $calls);

        foreach ([['POST', 'tickets', ['subject' => 'B']], ['POST', 'tickets/1/threads', $payload]] as [$m, $r, $p]) {
            try {
                \LetsfixTicketsApiCore::executeWrite($store, $m, $r, 'technician', 'k1', $p, $op);
                self::fail('expected 409');
            } catch (\LetsfixTicketsApiException $e) {
                self::assertSame(409, $e->getHttpCode());
            }
        }
        self::assertSame(1, $calls);
    }

    public function testConcurrentReplayIsBlockedWhileClaimIsInProgress(): void
    {
        $store = new MemoryStore();
        self::assertTrue($store->tryClaim('k-race', [
            'operation' => 'POST tickets',
            'payload_hash' => 'hash',
            'response' => null,
        ]));

        try {
            \LetsfixTicketsApiCore::executeWrite(
                $store,
                'POST',
                'tickets',
                'technician',
                'k-race',
                ['subject' => 'Race'],
                static fn (): array => ['id' => 99]
            );
            self::fail('expected 409');
        } catch (\LetsfixTicketsApiException $e) {
            self::assertSame(409, $e->getHttpCode());
        }
    }

    public function testFailedWriteReleasesClaimForRetry(): void
    {
        $store = new MemoryStore();
        try {
            \LetsfixTicketsApiCore::executeWrite(
                $store,
                'POST',
                'tickets',
                'technician',
                'k-retry',
                ['subject' => 'Retry'],
                static function (): array {
                    throw new \RuntimeException('write failed');
                }
            );
            self::fail('expected operation failure');
        } catch (\RuntimeException $e) {
            self::assertSame('write failed', $e->getMessage());
        }

        $retry = \LetsfixTicketsApiCore::executeWrite(
            $store,
            'POST',
            'tickets',
            'technician',
            'k-retry',
            ['subject' => 'Retry'],
            static fn (): array => ['id' => 100]
        );
        self::assertSame(['id' => 100], $retry);
    }

    public function testCustomerMaskingStripsInternalData(): void
    {
        $ticket = [
            'id' => 1,
            'subject' => 'x',
            'internal_notes' => 'secret',
            'ip_address' => '1.2.3.4',
            'threads' => [
                ['id' => 1, 'message' => 'public', 'is_internal' => false],
                ['id' => 2, 'message' => 'private', 'is_internal' => true],
            ],
        ];
        $masked = \LetsfixTicketsApiCore::mask('customer', $ticket);
        self::assertArrayNotHasKey('internal_notes', $masked);
        self::assertArrayNotHasKey('ip_address', $masked);
        self::assertCount(1, $masked['threads']);
        self::assertSame($ticket, \LetsfixTicketsApiCore::mask('technician', $ticket));
    }

    public function testStatusMapping(): void
    {
        self::assertSame(8, \LetsfixTicketsApiCore::nativeStatus('closed'));
        self::assertSame('waiting_customer', \LetsfixTicketsApiCore::statusCode(5));
        $this->expectException(\LetsfixTicketsApiException::class);
        \LetsfixTicketsApiCore::nativeStatus('bogus');
    }

    public function testTicketPayloadValidation(): void
    {
        \LetsfixTicketsApiCore::validateTicketPayload(['subject' => 'Hi', 'message' => 'body']);
        foreach ([[], ['subject' => ''], ['subject' => 'x'], ['subject' => 'x', 'message' => 'm', 'status' => 'bogus']] as $p) {
            try {
                \LetsfixTicketsApiCore::validateTicketPayload($p);
                self::fail('expected 400');
            } catch (\LetsfixTicketsApiException $e) {
                self::assertSame(400, $e->getHttpCode());
            }
        }
    }

    public function testAttachmentValidation(): void
    {
        \LetsfixTicketsApiCore::validateAttachment('a.pdf', 100);
        \LetsfixTicketsApiCore::validateAttachment('a.mp4', 100);
        \LetsfixTicketsApiCore::validateAttachment('a.mov', 100);
        foreach ([['a.exe', 100], ['../a.pdf', 100], ['a.pdf', 0], ['a.pdf', 20 * 1024 * 1024]] as [$n, $s]) {
            try {
                \LetsfixTicketsApiCore::validateAttachment($n, $s);
                self::fail('expected 400');
            } catch (\LetsfixTicketsApiException $e) {
                self::assertSame(400, $e->getHttpCode());
            }
        }
    }

    public function testStagingHostGuardAcceptsConfiguredHostAndRejectsProduction(): void
    {
        self::assertTrue(\LetsfixTicketsApiCore::isStagingHost('stg.core.letsfix.es', ''));
        self::assertTrue(\LetsfixTicketsApiCore::isStagingHost('staging.example.test', 'staging.example.test,other.example.test'));
        self::assertFalse(\LetsfixTicketsApiCore::isStagingHost('core.letsfix.es', ''));
    }
}
