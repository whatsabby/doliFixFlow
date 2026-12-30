<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Rest\ApiRouteCatalog;
use Letsfix\Tickets\Rest\InMemoryIdempotencyStore;
use Letsfix\Tickets\Rest\RestApiContract;
use Letsfix\Tickets\Rest\RestConflictException;
use Letsfix\Tickets\Rest\RestValidationException;
use PHPUnit\Framework\TestCase;

final class ApiRouteContractTest extends TestCase
{
    public function testRouteCatalogIncludesTicketAndMigrationRoutes(): void
    {
        $catalog = new ApiRouteCatalog('letsfixtickets');

        self::assertSame('/api/letsfixtickets/tickets', $catalog->path('tickets'));
        self::assertSame('/api/letsfixtickets/import/supportcandy/dry-run', $catalog->path('import.dry_run'));
        self::assertTrue($catalog->has('tickets'));
        self::assertTrue($catalog->has('import.run'));
    }

    public function testUnknownRouteIsRejected(): void
    {
        $catalog = new ApiRouteCatalog('letsfixtickets');

        $this->expectException(RestValidationException::class);

        $catalog->path('unknown');
    }

    public function testAuthorizationHookRejectsUnsupportedRole(): void
    {
        $contract = RestApiContract::create('letsfixtickets', new InMemoryIdempotencyStore());

        $this->expectException(RestConflictException::class);
        $this->expectExceptionMessage('403 Forbidden');

        $contract->executeWrite('POST', 'tickets', 'customer', 'key-6', ['title' => 'Printer'], static fn (): array => ['ticket_id' => 1]);
    }

    public function testDurableStoreReplayReturnsRecordedResponse(): void
    {
        $store = new InMemoryIdempotencyStore();
        $contract = RestApiContract::create('letsfixtickets', $store);

        $first = $contract->executeWrite('POST', 'tickets', 'integration', 'key-6-1', ['title' => 'Printer'], static fn (): array => ['ticket_id' => 1]);
        $second = $contract->executeWrite('POST', 'tickets', 'integration', 'key-6-1', ['title' => 'Printer'], static fn (): array => ['ticket_id' => 2]);

        self::assertSame(['ticket_id' => 1], $first);
        self::assertSame($first, $second);
    }

    public function testDurableStoreConflictDoesNotCallWrite(): void
    {
        $store = new InMemoryIdempotencyStore();
        $contract = RestApiContract::create('letsfixtickets', $store);
        $calls = 0;

        $contract->executeWrite('POST', 'tickets', 'integration', 'key-6-2', ['title' => 'Printer'], static function () use (&$calls): array {
            $calls++;
            return ['ticket_id' => 1];
        });

        $this->expectException(RestConflictException::class);

        $contract->executeWrite('POST', 'tickets', 'integration', 'key-6-2', ['title' => 'Laptop'], static function () use (&$calls): array {
            $calls++;
            return ['ticket_id' => 2];
        });
    }

    public function testMissingKeyIsRejectedBeforeAuthorizationWrite(): void
    {
        $contract = RestApiContract::create('letsfixtickets', new InMemoryIdempotencyStore());

        $this->expectException(RestValidationException::class);

        $contract->executeWrite('POST', 'tickets', 'integration', '', ['title' => 'Printer'], static fn (): array => ['ticket_id' => 1]);
    }

    public function testPaginationRejectsInvalidLimitsAndOffsets(): void
    {
        $contract = RestApiContract::create('letsfixtickets', new InMemoryIdempotencyStore());

        $this->expectException(RestValidationException::class);

        $contract->pagination(0, -1);
    }

    public function testStablePaginationShape(): void
    {
        $contract = RestApiContract::create('letsfixtickets', new InMemoryIdempotencyStore());

        $page = $contract->pagination(20, 40);

        self::assertSame(['limit' => 20, 'offset' => 40], $page);
    }
}
