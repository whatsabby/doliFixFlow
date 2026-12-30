<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\MigrationCore\ExportNormalizer;
use Letsfix\Tickets\MigrationCore\MigrationCoreException;
use Letsfix\Tickets\MigrationCore\MigrationPlan;
use PHPUnit\Framework\TestCase;

final class ExportMigrationCoreTest extends TestCase
{
    public function testExportNormalizerAddsEntityIdentityAndAuditFields(): void
    {
        $normalized = ExportNormalizer::normalize([
            'source_system' => 'supportcandy',
            'entity' => 'ticket',
            'source_id' => '101',
            'created_at' => '2026-01-01T10:00:00+00:00',
            'payload' => ['subject' => 'Printer repair'],
        ]);

        self::assertSame('supportcandy', $normalized['source_system']);
        self::assertSame('ticket', $normalized['source_entity']);
        self::assertSame('101', $normalized['source_id']);
        self::assertSame(['subject' => 'Printer repair'], $normalized['payload']);
        self::assertArrayHasKey('normalized_at', $normalized);
    }

    public function testMissingIdentityIsRejected(): void
    {
        $this->expectException(MigrationCoreException::class);
        $this->expectExceptionMessage('Missing source identity');

        ExportNormalizer::normalize([
            'entity' => 'ticket',
            'payload' => ['subject' => 'Printer repair'],
        ]);
    }

    public function testCatalogParserRejectsDuplicateSourceCode(): void
    {
        $this->expectException(MigrationCoreException::class);
        $this->expectExceptionMessage('Duplicate catalog code');

        ExportNormalizer::normalizeCatalog('status', [
            ['source_code' => 'new', 'label' => 'New'],
            ['source_code' => 'new', 'label' => 'Duplicate'],
        ]);
    }

    public function testThreadTypeNormalizesPublicAndInternalValues(): void
    {
        self::assertSame('public', ExportNormalizer::normalizeThreadType('reply'));
        self::assertSame('internal', ExportNormalizer::normalizeThreadType('note'));
    }

    public function testUnknownThreadTypeIsRejected(): void
    {
        $this->expectException(MigrationCoreException::class);

        ExportNormalizer::normalizeThreadType('unknown');
    }

    public function testDryRunPlanProducesNoWritesAndReconciliationCounts(): void
    {
        $plan = MigrationPlan::fromRecords([
            ExportNormalizer::normalize(['source_system' => 'supportcandy', 'entity' => 'ticket', 'source_id' => '101', 'payload' => []]),
            ExportNormalizer::normalize(['source_system' => 'supportcandy', 'entity' => 'customer', 'source_id' => '900', 'payload' => []]),
        ]);

        $report = $plan->execute(true);

        self::assertSame(2, $report['preview_count']);
        self::assertSame(0, $report['persisted_count']);
        self::assertSame(['create' => 2, 'update' => 0, 'skip' => 0, 'fail' => 0], $report['actions']);
    }

    public function testReimportDedupesAndResumeStartsAtOffset(): void
    {
        $records = [
            ExportNormalizer::normalize(['source_system' => 'supportcandy', 'entity' => 'ticket', 'source_id' => '101', 'payload' => []]),
            ExportNormalizer::normalize(['source_system' => 'supportcandy', 'entity' => 'ticket', 'source_id' => '102', 'payload' => []]),
            ExportNormalizer::normalize(['source_system' => 'supportcandy', 'entity' => 'ticket', 'source_id' => '103', 'payload' => []]),
        ];

        $plan = MigrationPlan::fromRecords($records);
        $first = $plan->execute(false);
        $second = $plan->execute(false);
        $resume = $plan->resume(1)->execute(false);

        self::assertSame(3, $first['actions']['create']);
        self::assertSame(3, $second['actions']['skip']);
        self::assertSame(2, $resume['actions']['skip']);
    }

    public function testReconciliationFailsOnConflictingDuplicateIdentity(): void
    {
        $records = [
            ExportNormalizer::normalize(['source_system' => 'supportcandy', 'entity' => 'ticket', 'source_id' => '101', 'payload' => ['subject' => 'First']]),
            ExportNormalizer::normalize(['source_system' => 'supportcandy', 'entity' => 'ticket', 'source_id' => '101', 'payload' => ['subject' => 'Second']]),
        ];

        $this->expectException(MigrationCoreException::class);
        $this->expectExceptionMessage('Conflicting duplicate source identity');

        MigrationPlan::fromRecords($records);
    }
}
