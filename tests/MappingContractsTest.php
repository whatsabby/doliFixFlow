<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Mapping\ExtrafieldCatalog;
use Letsfix\Tickets\Mapping\MappingCatalog;
use Letsfix\Tickets\Mapping\MappingException;
use Letsfix\Tickets\Mapping\SourceIdentityRegistry;
use Letsfix\Tickets\Mapping\ThreadType;
use PHPUnit\Framework\TestCase;

final class MappingContractsTest extends TestCase
{
    public function testExtrafieldCatalogDefinesLetsfixRepairFields(): void
    {
        $catalog = ExtrafieldCatalog::letsfixDefaults();

        self::assertTrue($catalog->has('device_type'));
        self::assertTrue($catalog->has('device_brand'));
        self::assertTrue($catalog->has('sc_ticket_id'));
        self::assertTrue($catalog->has('sc_customer_id'));
        self::assertTrue($catalog->has('sc_attachment_id'));
    }

    public function testStatusAndPriorityMappingsRejectUnknownValues(): void
    {
        $catalog = MappingCatalog::create([
            'status' => ['supportcandy:new' => 'new'],
            'priority' => ['supportcandy:normal' => 'normal'],
        ]);

        self::assertSame('new', $catalog->resolve('status', 'supportcandy:new'));

        $this->expectException(MappingException::class);
        $catalog->resolve('status', 'supportcandy:unknown');
    }

    public function testPriorityMappingCanBeDefinedWithoutImplicitFallback(): void
    {
        $catalog = MappingCatalog::create([
            'priority' => ['supportcandy:normal' => 'normal'],
        ]);

        self::assertSame('normal', $catalog->resolve('priority', 'supportcandy:normal'));
    }

    public function testSourceIdentitySeparatesEntityTypesWithSameNumericId(): void
    {
        $registry = new SourceIdentityRegistry();

        $ticket = $registry->key('supportcandy', 'ticket', '900');
        $customer = $registry->key('supportcandy', 'customer', '900');

        self::assertNotSame($ticket, $customer);
        self::assertSame($ticket, $registry->key('supportcandy', 'ticket', '900'));
    }

    public function testSourceIdentityRejectsMissingParts(): void
    {
        $registry = new SourceIdentityRegistry();

        $this->expectException(MappingException::class);
        $this->expectExceptionMessage('Missing source identity');

        $registry->key('supportcandy', 'ticket', '');
    }

    public function testConflictingIdentityMappingIsRejected(): void
    {
        $registry = new SourceIdentityRegistry();

        $registry->register('supportcandy', 'ticket', '101', 'dolibarr_ticket', 55);

        $this->expectException(MappingException::class);
        $this->expectExceptionMessage('Conflicting source identity mapping');

        $registry->register('supportcandy', 'ticket', '101', 'dolibarr_ticket', 56);
    }

    public function testThreadTypePreservesPublicAndInternalVisibility(): void
    {
        self::assertSame('internal', ThreadType::normalize('note'));
        self::assertSame('public', ThreadType::normalize('reply'));
        self::assertTrue(ThreadType::isInternal('note'));
        self::assertFalse(ThreadType::isInternal('reply'));
    }

    public function testUnknownThreadTypeIsRejected(): void
    {
        $this->expectException(MappingException::class);

        ThreadType::normalize('unknown');
    }
}
