<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Domain\InvalidStatusException;
use Letsfix\Tickets\Domain\InvalidTransitionException;
use Letsfix\Tickets\Domain\TicketDomain;
use PHPUnit\Framework\TestCase;

final class TicketDomainTest extends TestCase
{
    public function testStatusCatalogLoadsStableSemanticFlags(): void
    {
        $domain = TicketDomain::create();

        self::assertTrue($domain->isClosed('delivered'));
        self::assertTrue($domain->isWaitingCustomer('waiting_customer'));
        self::assertTrue($domain->isWaitingInternal('waiting_internal'));
        self::assertFalse($domain->isClosed('new'));
    }

    public function testDuplicateStatusCodeIsRejected(): void
    {
        $this->expectException(InvalidStatusException::class);
        $this->expectExceptionMessage('Duplicate ticket status code: new');

        TicketDomain::fromStatusCatalog([
            ['status_code' => 'new', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'new', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
        ]);
    }

    public function testValidTransitionIsAccepted(): void
    {
        $domain = TicketDomain::create();

        self::assertTrue($domain->canTransition('new', 'received'));
    }

    public function testInvalidTransitionIsRejected(): void
    {
        $domain = TicketDomain::create();

        $this->expectException(InvalidTransitionException::class);
        $this->expectExceptionMessage('Invalid ticket transition: delivered -> new');

        $domain->assertTransition('delivered', 'new');
    }

    public function testUnknownStatusIsRejected(): void
    {
        $this->expectException(InvalidStatusException::class);
        $this->expectExceptionMessage('Unknown ticket status code: unknown');

        TicketDomain::create()->assertTransition('unknown', 'new');
    }

    public function testCustomerCannotViewInternalNotes(): void
    {
        $domain = TicketDomain::create();

        self::assertFalse($domain->canViewInternalNotes('customer'));
    }

    public function testTechnicianAndAdminCanViewInternalNotes(): void
    {
        $domain = TicketDomain::create();

        self::assertTrue($domain->canViewInternalNotes('technician'));
        self::assertTrue($domain->canViewInternalNotes('admin'));
    }

    public function testIntegrationRoleHasNoInternalNoteVisibility(): void
    {
        $domain = TicketDomain::create();

        self::assertFalse($domain->canViewInternalNotes('integration'));
    }
}
