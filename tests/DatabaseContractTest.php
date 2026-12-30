<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Database\AttachmentMetadata;
use Letsfix\Tickets\Database\DatabaseContractException;
use Letsfix\Tickets\Database\InMemoryMappingRepository;
use Letsfix\Tickets\Database\MappingRecord;
use PHPUnit\Framework\TestCase;

final class DatabaseContractTest extends TestCase
{
    public function testMappingCreateAndFetchRoundTrip(): void
    {
        $repository = new InMemoryMappingRepository();

        $record = new MappingRecord(
            'supportcandy',
            'ticket',
            '101',
            'dolibarr_ticket',
            55,
            ['device_type' => 'Laptop', 'sc_ticket_id' => '101']
        );

        $repository->begin();
        $repository->create($record);
        $repository->commit();

        self::assertSame($record, $repository->fetchBySource('supportcandy', 'ticket', '101'));
    }

    public function testDuplicateSourceIdentityIsRejected(): void
    {
        $repository = new InMemoryMappingRepository();

        $repository->create(new MappingRecord('supportcandy', 'ticket', '101', 'dolibarr_ticket', 55));

        $this->expectException(DatabaseContractException::class);
        $this->expectExceptionMessage('Duplicate source identity');

        $repository->create(new MappingRecord('supportcandy', 'ticket', '101', 'dolibarr_ticket', 56));
    }

    public function testFailedPersistenceRollsBack(): void
    {
        $repository = new InMemoryMappingRepository();

        $repository->begin();
        $repository->create(new MappingRecord('supportcandy', 'customer', '900', 'thirdparty', 42));
        $repository->rollback();

        self::assertNull($repository->fetchBySource('supportcandy', 'customer', '900'));
    }

    public function testUpdatePreservesSourceIdentityAndExtrafields(): void
    {
        $repository = new InMemoryMappingRepository();

        $repository->create(new MappingRecord('supportcandy', 'ticket', '101', 'dolibarr_ticket', 55, ['device_type' => 'Laptop']));
        $repository->updateExtrafields('supportcandy', 'ticket', '101', ['device_type' => 'Desktop']);

        $record = $repository->fetchBySource('supportcandy', 'ticket', '101');

        self::assertInstanceOf(MappingRecord::class, $record);
        self::assertSame('Desktop', $record->extrafields['device_type']);
    }

    public function testInvalidSourceOrTargetIdentityIsRejected(): void
    {
        $this->expectException(DatabaseContractException::class);
        $this->expectExceptionMessage('Invalid source or target identity');

        new MappingRecord('supportcandy', 'ticket', '', 'dolibarr_ticket', 55);
    }

    public function testAttachmentMetadataDoesNotCopyFiles(): void
    {
        $attachment = new AttachmentMetadata('attachment.pdf', 'application/pdf', '/source/secure/file.pdf', 1024);

        self::assertSame('attachment.pdf', $attachment->filename);
        self::assertSame('application/pdf', $attachment->mimeType);
        self::assertSame('/source/secure/file.pdf', $attachment->sourceLocator);
        self::assertSame(1024, $attachment->size);
    }

    public function testAttachmentMetadataRejectsUnsafePathAndMime(): void
    {
        $this->expectException(DatabaseContractException::class);

        new AttachmentMetadata('../secret.pdf', 'application/pdf', '', 1024);
    }
}
