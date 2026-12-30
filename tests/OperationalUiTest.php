<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Ui\OperationalUi;
use Letsfix\Tickets\Ui\UiConfigurationException;
use Letsfix\Tickets\Ui\UiPermissionException;
use PHPUnit\Framework\TestCase;

final class OperationalUiTest extends TestCase
{
    public function testSetupValuesPersistAndValidate(): void
    {
        $ui = OperationalUi::create();

        $saved = $ui->saveSetup([
            'lf.profile.id' => 'brand',
            'lf.module.slug' => 'letsfixtickets',
            'lf.api.base_prefix' => '/api/letsfixtickets',
        ]);

        self::assertSame('letsfixtickets', $saved['lf.module.slug']);
        self::assertSame('/api/letsfixtickets', $saved['lf.api.base_prefix']);
    }

    public function testInvalidSetupModuleSlugIsRejected(): void
    {
        $ui = OperationalUi::create();

        $this->expectException(UiConfigurationException::class);
        $this->expectExceptionMessage('Invalid module slug');

        $ui->saveSetup([
            'lf.profile.id' => 'brand',
            'lf.module.slug' => 'Invalid slug!',
            'lf.api.base_prefix' => '/api/letsfixtickets',
        ]);
    }

    public function testCustomerCannotViewInternalNotes(): void
    {
        $ui = OperationalUi::create();

        $detail = $ui->ticketDetail('customer', [
            'ticket_id' => 10,
            'title' => 'Repair',
            'internal_notes' => ['Private diagnosis'],
            'threads' => [
                ['body' => 'Public reply', 'is_internal' => false],
                ['body' => 'Private reply', 'is_internal' => true],
            ],
        ]);

        self::assertArrayNotHasKey('internal_notes', $detail);
        self::assertSame([['body' => 'Public reply', 'is_internal' => false]], $detail['threads']);
    }

    public function testTechnicianCanUseAssignedOperationalActions(): void
    {
        $ui = OperationalUi::create();

        self::assertTrue($ui->can('technician', 'ticket.read'));
        self::assertTrue($ui->can('technician', 'ticket.update'));
        self::assertTrue($ui->can('technician', 'ticket.internal_note'));
        self::assertFalse($ui->can('technician', 'module.admin'));
    }

    public function testAdminHasFullApprovedScope(): void
    {
        $ui = OperationalUi::create();

        self::assertTrue($ui->can('admin', 'ticket.read'));
        self::assertTrue($ui->can('admin', 'ticket.update'));
        self::assertTrue($ui->can('admin', 'ticket.assign'));
        self::assertTrue($ui->can('admin', 'migration.run'));
        self::assertTrue($ui->can('admin', 'module.admin'));
    }

    public function testUnauthorizedDirectAccessIsDenied(): void
    {
        $ui = OperationalUi::create();

        $this->expectException(UiPermissionException::class);
        $this->expectExceptionMessage('403 Forbidden: ticket.update');

        $ui->assertCan('customer', 'ticket.update');
    }

    public function testFixedListFiltersRemainStable(): void
    {
        $ui = OperationalUi::create();

        self::assertSame(['all', 'unresolved', 'unassigned', 'mine', 'closed'], $ui->listFilters());
    }

    public function testIntegrationActorHasMinimumScope(): void
    {
        $ui = OperationalUi::create();

        self::assertTrue($ui->can('integration', 'ticket.read'));
        self::assertTrue($ui->can('integration', 'ticket.create'));
        self::assertTrue($ui->can('integration', 'ticket.update'));
        self::assertFalse($ui->can('integration', 'ticket.internal_note'));
        self::assertFalse($ui->can('integration', 'module.admin'));
    }
}
