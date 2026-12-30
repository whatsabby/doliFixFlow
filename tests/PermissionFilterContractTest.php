<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Security\PermissionMatrix;
use Letsfix\Tickets\Security\RestrictedPayloadFilter;
use Letsfix\Tickets\Security\SecurityPolicyException;
use PHPUnit\Framework\TestCase;

final class PermissionFilterContractTest extends TestCase
{
    public function testUnknownRoleDefaultsToDeny(): void
    {
        $matrix = PermissionMatrix::create();

        self::assertFalse($matrix->can('unknown', 'ticket.read'));
        self::assertFalse($matrix->can('', 'ticket.read'));
    }

    public function testCustomerPermissionsAreReadOnlyForOwnTicketScope(): void
    {
        $matrix = PermissionMatrix::create();

        self::assertTrue($matrix->can('customer', 'ticket.read.own'));
        self::assertTrue($matrix->can('customer', 'ticket.create'));
        self::assertTrue($matrix->can('customer', 'ticket.reply'));
        self::assertFalse($matrix->can('customer', 'ticket.internal_note'));
        self::assertFalse($matrix->can('customer', 'ticket.update'));
    }

    public function testTechnicianPermissionScopeIsOperationalOnly(): void
    {
        $matrix = PermissionMatrix::create();

        self::assertTrue($matrix->can('technician', 'ticket.read'));
        self::assertTrue($matrix->can('technician', 'ticket.update'));
        self::assertTrue($matrix->can('technician', 'ticket.internal_note'));
        self::assertFalse($matrix->can('technician', 'migration.run'));
        self::assertFalse($matrix->can('technician', 'module.admin'));
    }

    public function testAdminHasApprovedConfigurationAndMigrationPermissions(): void
    {
        $matrix = PermissionMatrix::create();

        self::assertTrue($matrix->can('admin', 'ticket.assign'));
        self::assertTrue($matrix->can('admin', 'migration.run'));
        self::assertTrue($matrix->can('admin', 'module.admin'));
    }

    public function testIntegrationRoleHasMinimumApiPermissions(): void
    {
        $matrix = PermissionMatrix::create();

        self::assertTrue($matrix->can('integration', 'ticket.read'));
        self::assertTrue($matrix->can('integration', 'ticket.update'));
        self::assertFalse($matrix->can('integration', 'ticket.internal_note'));
        self::assertFalse($matrix->can('integration', 'module.admin'));
    }

    public function testForbiddenPermissionReturnsExplicitPolicyError(): void
    {
        $matrix = PermissionMatrix::create();

        $this->expectException(SecurityPolicyException::class);
        $this->expectExceptionMessage('403 Forbidden: ticket.update');

        $matrix->assertCan('customer', 'ticket.update');
    }

    public function testCustomerPayloadExcludesRestrictedFieldsAndInternalThreads(): void
    {
        $payload = RestrictedPayloadFilter::forRole('customer', [
            'ticket_id' => 10,
            'title' => 'Repair',
            'internal_notes' => ['Private'],
            'ip_address' => '127.0.0.1',
            'auth_code' => 'secret',
            'threads' => [
                ['body' => 'Public', 'is_internal' => false],
                ['body' => 'Private', 'is_internal' => true],
            ],
        ]);

        self::assertArrayNotHasKey('internal_notes', $payload);
        self::assertArrayNotHasKey('ip_address', $payload);
        self::assertArrayNotHasKey('auth_code', $payload);
        self::assertSame([['body' => 'Public', 'is_internal' => false]], $payload['threads']);
    }

    public function testFixedListFiltersRemainStable(): void
    {
        self::assertSame(
            ['all', 'unresolved', 'unassigned', 'mine', 'closed'],
            RestrictedPayloadFilter::listFilters()
        );
    }
}
