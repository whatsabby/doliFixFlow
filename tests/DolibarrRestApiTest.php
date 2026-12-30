<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Rest\RestApi;
use Letsfix\Tickets\Rest\RestConflictException;
use Letsfix\Tickets\Rest\RestForbiddenException;
use Letsfix\Tickets\Rest\RestValidationException;
use PHPUnit\Framework\TestCase;

final class DolibarrRestApiTest extends TestCase
{
    public function testRouteCatalogUsesParameterizedModuleSlug(): void
    {
        $api = RestApi::create('letsfixtickets');

        self::assertSame(['/tickets', '/tickets/{id}', '/tickets/{id}/threads', '/statuses', '/import/supportcandy/dry-run'], $api->routes());
        self::assertSame('/api/letsfixtickets/tickets', $api->path('/tickets'));
    }

    public function testWriteReplayReturnsSameLogicalResponse(): void
    {
        $api = RestApi::create('letsfixtickets');
        $payload = ['title' => 'Printer repair'];

        $first = $api->write('POST', '/tickets', 'integration', 'key-api-1', $payload, static fn (): array => ['ticket_id' => 55]);
        $second = $api->write('POST', '/tickets', 'integration', 'key-api-1', $payload, static fn (): array => ['ticket_id' => 99]);

        self::assertSame(['ticket_id' => 55], $first);
        self::assertSame($first, $second);
    }

    public function testSameKeyWithDifferentPayloadReturnsConflict(): void
    {
        $api = RestApi::create('letsfixtickets');

        $api->write('PUT', '/tickets/55', 'admin', 'key-api-2', ['title' => 'First'], static fn (): array => ['ticket_id' => 55]);

        $this->expectException(RestConflictException::class);
        $this->expectExceptionMessage('409 Conflict');

        $api->write('PUT', '/tickets/55', 'admin', 'key-api-2', ['title' => 'Second'], static fn (): array => ['ticket_id' => 55]);
    }

    public function testMissingIdempotencyKeyReturnsValidationError(): void
    {
        $api = RestApi::create('letsfixtickets');

        $this->expectException(RestValidationException::class);
        $this->expectExceptionMessage('400 Invalid request');

        $api->write('POST', '/tickets', 'integration', '', ['title' => 'Printer'], static fn (): array => ['ticket_id' => 1]);
    }

    public function testUnauthorizedRoleIsForbidden(): void
    {
        $api = RestApi::create('letsfixtickets');

        $this->expectException(RestForbiddenException::class);
        $this->expectExceptionMessage('403 Forbidden');

        $api->write('POST', '/tickets', 'customer', 'key-api-3', ['title' => 'Printer'], static fn (): array => ['ticket_id' => 1]);
    }

    public function testCustomerReadPayloadMasksInternalNotes(): void
    {
        $api = RestApi::create('letsfixtickets');

        $payload = $api->readPayload('customer', [
            'ticket_id' => 55,
            'internal_notes' => ['Private'],
            'threads' => [
                ['body' => 'Public', 'is_internal' => false],
                ['body' => 'Private', 'is_internal' => true],
            ],
        ]);

        self::assertArrayNotHasKey('internal_notes', $payload);
        self::assertSame([['body' => 'Public', 'is_internal' => false]], $payload['threads']);
    }

    public function testListResponseHasStablePaginationShape(): void
    {
        $api = RestApi::create('letsfixtickets');

        $response = $api->listResponse([['ticket_id' => 55]], 20, 40, 41);

        self::assertSame(['items', 'limit', 'offset', 'total'], array_keys($response));
    }

    public function testKeyCannotBeReusedAcrossDifferentRoutes(): void
    {
        $api = RestApi::create('letsfixtickets');

        $api->write('POST', '/tickets', 'admin', 'key-api-4', ['title' => 'Printer'], static fn (): array => ['ticket_id' => 55]);

        $this->expectException(RestConflictException::class);

        $api->write('PUT', '/tickets/55', 'admin', 'key-api-4', ['title' => 'Printer'], static fn (): array => ['ticket_id' => 55]);
    }
}
