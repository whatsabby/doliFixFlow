<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Api\ApiConflictException;
use Letsfix\Tickets\Api\ApiContractException;
use Letsfix\Tickets\Api\IdempotencyLedger;
use Letsfix\Tickets\Api\TicketPayloadFilter;
use PHPUnit\Framework\TestCase;

final class IdempotentApiTest extends TestCase
{
    public function testSameKeyAndPayloadReturnsRecordedLogicalResult(): void
    {
        $ledger = new IdempotencyLedger();
        $payload = ['title' => 'Printer repair', 'status_code' => 'new'];

        $first = $ledger->execute('write:create', 'key-001', $payload, static fn (): array => ['ticket_id' => 42]);
        $second = $ledger->execute('write:create', 'key-001', $payload, static fn (): array => ['ticket_id' => 99]);

        self::assertSame(['ticket_id' => 42], $first);
        self::assertSame($first, $second);
    }

    public function testSameKeyWithDifferentPayloadReturnsConflict(): void
    {
        $ledger = new IdempotencyLedger();

        $ledger->execute('write:update', 'key-002', ['title' => 'First'], static fn (): array => ['ticket_id' => 7]);

        $this->expectException(ApiConflictException::class);
        $this->expectExceptionMessage('409 Conflict: idempotency key reused with different payload');

        $ledger->execute('write:update', 'key-002', ['title' => 'Second'], static fn (): array => ['ticket_id' => 8]);
    }

    public function testMissingIdempotencyKeyIsRejected(): void
    {
        $ledger = new IdempotencyLedger();

        $this->expectException(ApiContractException::class);
        $this->expectExceptionMessage('400 Invalid request: idempotency_key is required');

        $ledger->execute('write:create', '', ['title' => 'Ticket'], static fn (): array => ['ticket_id' => 1]);
    }

    public function testKeyCannotBeReusedAcrossDifferentOperations(): void
    {
        $ledger = new IdempotencyLedger();

        $ledger->execute('write:create', 'key-003', ['title' => 'Ticket'], static fn (): array => ['ticket_id' => 1]);

        $this->expectException(ApiConflictException::class);

        $ledger->execute('write:update', 'key-003', ['title' => 'Ticket'], static fn (): array => ['ticket_id' => 1]);
    }

    public function testCustomerPayloadExcludesInternalNotes(): void
    {
        $payload = TicketPayloadFilter::forRole('customer', [
            'ticket_id' => 10,
            'title' => 'Repair',
            'internal_notes' => ['Diagnostic secret'],
            'threads' => [['body' => 'Public'], ['body' => 'Private', 'is_internal' => true]],
        ]);

        self::assertArrayNotHasKey('internal_notes', $payload);
        self::assertSame([['body' => 'Public']], $payload['threads']);
    }

    public function testTechnicianPayloadIncludesInternalNotes(): void
    {
        $payload = TicketPayloadFilter::forRole('technician', [
            'ticket_id' => 10,
            'internal_notes' => ['Diagnostic'],
        ]);

        self::assertSame(['Diagnostic'], $payload['internal_notes']);
    }

    public function testListResponseShapeIsStable(): void
    {
        $response = TicketPayloadFilter::listResponse([['ticket_id' => 1]], 10, 0, 1);

        self::assertSame(['items', 'limit', 'offset', 'total'], array_keys($response));
    }

    public function testExpiredEntryIsAcceptedForReplayWithNewLogicalWrite(): void
    {
        $ledger = new IdempotencyLedger(1);
        $payload = ['title' => 'Ticket'];

        $first = $ledger->executeAt('write:create', 'key-expired', $payload, 100, static fn (): array => ['ticket_id' => 1]);
        $second = $ledger->executeAt('write:create', 'key-expired', $payload, 102, static fn (): array => ['ticket_id' => 2]);

        self::assertSame(['ticket_id' => 1], $first);
        self::assertSame(['ticket_id' => 2], $second);
    }
}
