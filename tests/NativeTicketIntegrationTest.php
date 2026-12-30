<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Integration\NativeTicketAdapter;
use Letsfix\Tickets\Integration\NativeTicketIntegrationException;
use PHPUnit\Framework\TestCase;

final class NativeTicketIntegrationTest extends TestCase
{
    public function testNativeTicketFieldsRemainIntact(): void
    {
        $adapter = NativeTicketAdapter::create();
        $ticket = $adapter->createTicket([
            'ref' => 'TK260001',
            'subject' => 'Printer repair',
            'status_code' => 'new',
            'fk_soc' => 42,
        ]);

        self::assertSame('TK260001', $ticket['ref']);
        self::assertSame('Printer repair', $ticket['subject']);
        self::assertSame(42, $ticket['fk_soc']);
        self::assertSame('new', $ticket['status_code']);
    }

    public function testLetsfixStatusMapsToNativeSemantics(): void
    {
        $adapter = NativeTicketAdapter::create();

        self::assertSame(0, $adapter->nativeStatus('new'));
        self::assertSame(2, $adapter->nativeStatus('assigned'));
        self::assertSame(3, $adapter->nativeStatus('in_progress'));
        self::assertSame(5, $adapter->nativeStatus('waiting_customer'));
        self::assertSame(7, $adapter->nativeStatus('waiting_internal'));
        self::assertSame(8, $adapter->nativeStatus('closed'));
        self::assertSame(9, $adapter->nativeStatus('canceled'));
    }

    public function testUnknownStatusMappingIsRejected(): void
    {
        $adapter = NativeTicketAdapter::create();

        $this->expectException(NativeTicketIntegrationException::class);
        $this->expectExceptionMessage('No native Ticket status mapping for: unknown');

        $adapter->nativeStatus('unknown');
    }

    public function testExtrafieldsRoundTripWithoutCustomTableOwnership(): void
    {
        $adapter = NativeTicketAdapter::create();
        $ticket = $adapter->createTicket([
            'ref' => 'TK260002',
            'subject' => 'Laptop diagnosis',
            'status_code' => 'diagnosis',
            'extrafields' => [
                'device_type' => 'Laptop',
                'device_brand' => 'Dell',
                'sc_ticket_id' => '501',
            ],
        ]);

        self::assertSame('Laptop', $ticket['extrafields']['device_type']);
        self::assertSame('Dell', $ticket['extrafields']['device_brand']);
        self::assertSame('501', $ticket['extrafields']['sc_ticket_id']);
    }

    public function testCustomerIdentityMapsOnceToThirdParty(): void
    {
        $adapter = NativeTicketAdapter::create();
        $adapter->registerIdentityMapping('customer', 'supportcandy', '900', 'thirdparty', 11);

        $first = $adapter->mapIdentity('customer', 'supportcandy', '900');
        $second = $adapter->mapIdentity('customer', 'supportcandy', '900');

        self::assertSame($first, $second);
        self::assertSame(['type' => 'thirdparty', 'target_id' => 11], $first);
    }

    public function testAgentIdentityMapsToDolibarrUserWithoutNumericEqualityAssumption(): void
    {
        $adapter = NativeTicketAdapter::create();
        $adapter->registerIdentityMapping('agent', 'supportcandy', '900', 'dolibarr_user', 2);

        $mapping = $adapter->mapIdentity('agent', 'supportcandy', '900');

        self::assertSame(['type' => 'dolibarr_user', 'target_id' => 2], $mapping);
    }

    public function testUnmappedIdentityDoesNotInventNativeTargetId(): void
    {
        $adapter = NativeTicketAdapter::create();

        $this->expectException(NativeTicketIntegrationException::class);
        $this->expectExceptionMessage('No native target mapping for customer');

        $adapter->mapIdentity('customer', 'supportcandy', 'unmapped-900');
    }

    public function testAttachmentUsesNativeDocumentPath(): void
    {
        $adapter = NativeTicketAdapter::create();

        $attachment = $adapter->attachDocument('TK260001', 'document.pdf', 'application/pdf');

        self::assertSame('native_document', $attachment['storage']);
        self::assertSame('ticket', $attachment['owner_type']);
        self::assertSame('TK260001', $attachment['owner_ref']);
    }

    public function testMissingOrphanIdentityIsRejected(): void
    {
        $adapter = NativeTicketAdapter::create();

        $this->expectException(NativeTicketIntegrationException::class);
        $this->expectExceptionMessage('Missing source identity mapping');

        $adapter->mapIdentity('customer', 'supportcandy', '');
    }
}
