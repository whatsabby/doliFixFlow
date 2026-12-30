<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Staging\PackageManifest;
use Letsfix\Tickets\Staging\StagingException;
use Letsfix\Tickets\Staging\StagingMigration;
use PHPUnit\Framework\TestCase;

final class Phase10StagingTest extends TestCase
{
    public function testDryRunProducesPreviewWithZeroWrites(): void
    {
        $migration = new StagingMigration();

        $report = $migration->dryRun([
            ['source_system' => 'supportcandy', 'source_id' => '101', 'entity' => 'ticket'],
            ['source_system' => 'supportcandy', 'source_id' => '900', 'entity' => 'customer'],
        ]);

        self::assertSame(2, $report['preview_count']);
        self::assertSame(0, $report['persisted_count']);
    }

    public function testReconciliationUsesSourceIdentityDedupe(): void
    {
        $migration = new StagingMigration();
        $records = [
            ['source_system' => 'supportcandy', 'source_id' => '101', 'entity' => 'ticket'],
            ['source_system' => 'supportcandy', 'source_id' => '101', 'entity' => 'ticket'],
        ];

        $report = $migration->run($records);

        self::assertSame(1, $report['persisted_count']);
        self::assertSame(1, $report['dedupe_count']);
    }

    public function testInterruptedResumeStartsAtApprovedOffset(): void
    {
        $migration = new StagingMigration();
        $records = [
            ['source_system' => 'supportcandy', 'source_id' => '201', 'entity' => 'ticket'],
            ['source_system' => 'supportcandy', 'source_id' => '202', 'entity' => 'ticket'],
            ['source_system' => 'supportcandy', 'source_id' => '203', 'entity' => 'ticket'],
        ];

        $report = $migration->resume($records, 1);

        self::assertSame(2, $report['persisted_count']);
    }

    public function testMissingSourceIdentityBlocksRecord(): void
    {
        $migration = new StagingMigration();

        $this->expectException(StagingException::class);
        $this->expectExceptionMessage('Missing source identity');

        $migration->run([['entity' => 'ticket']]);
    }

    public function testPackageLayoutRequiresDescriptorAndRequiredDirectories(): void
    {
        $manifest = PackageManifest::validate([
            'core/modules/modLetsfixTickets.class.php' => 'descriptor',
            'admin/' => 'directory',
            'class/' => 'directory',
            'sql/' => 'directory',
            'langs/' => 'directory',
            'lib/' => 'directory',
            'docs/' => 'directory',
        ]);

        self::assertTrue($manifest['valid']);
    }

    public function testBrokenPackageLayoutIsRejected(): void
    {
        $this->expectException(StagingException::class);
        $this->expectExceptionMessage('Missing required package entry');

        PackageManifest::validate([
            'admin/' => 'directory',
        ]);
    }

    public function testChecksumMatchesBuiltManifest(): void
    {
        $manifest = PackageManifest::fromFiles([
            'core/modules/modLetsfixTickets.class.php' => 'mod descriptor',
            'admin/setup.php' => 'setup page',
        ]);

        self::assertTrue(PackageManifest::verifyChecksum($manifest));
    }

    public function testChecksumMismatchIsRejected(): void
    {
        $manifest = PackageManifest::fromFiles([
            'core/modules/modLetsfixTickets.class.php' => 'mod descriptor',
        ]);
        $manifest['files']['core/modules/modLetsfixTickets.class.php']['sha256'] = str_repeat('0', 64);

        $this->expectException(StagingException::class);
        $this->expectExceptionMessage('SHA-256 checksum mismatch');

        PackageManifest::verifyChecksum($manifest, true);
    }
}
