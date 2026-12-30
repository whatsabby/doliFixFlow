<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Migration\MigrationEngine;
use Letsfix\Tickets\Migration\MigrationException;
use PHPUnit\Framework\TestCase;

final class MigrationTest extends TestCase
{
    public function testDryRunNeverPersistsRecords(): void
    {
        $writes = [];
        $engine = new MigrationEngine(static function (array $record) use (&$writes): int {
            $writes[] = $record;
            return count($writes);
        });

        $report = $engine->migrate([
            ['source_system' => 'supportcandy', 'source_id' => '101', 'title' => 'Printer'],
        ], true);

        self::assertSame([], $writes);
        self::assertSame(1, $report['preview_count']);
        self::assertSame(0, $report['persisted_count']);
    }

    public function testReimportDoesNotCreateDuplicateTicket(): void
    {
        $writes = [];
        $engine = new MigrationEngine(static function (array $record) use (&$writes): int {
            $writes[] = $record;
            return count($writes);
        });

        $records = [['source_system' => 'supportcandy', 'source_id' => '101', 'title' => 'Printer']];

        $first = $engine->migrate($records, false);
        $second = $engine->migrate($records, false);

        self::assertSame(1, $first['persisted_count']);
        self::assertSame(0, $second['persisted_count']);
        self::assertSame(1, count($writes));
    }

    public function testMissingIdentityIsRejected(): void
    {
        $engine = new MigrationEngine(static fn (array $record): int => 1);

        $this->expectException(MigrationException::class);
        $this->expectExceptionMessage('Missing migration identity: source_system/source_id');

        $engine->migrate([['title' => 'Printer']], false);
    }

    public function testResumeContinuesAfterInterruptedBatchWithoutDuplicates(): void
    {
        $writes = [];
        $engine = new MigrationEngine(static function (array $record) use (&$writes): int {
            $writes[] = $record;
            return count($writes);
        });

        $records = [
            ['source_system' => 'supportcandy', 'source_id' => '201', 'title' => 'One'],
            ['source_system' => 'supportcandy', 'source_id' => '202', 'title' => 'Two'],
        ];

        $engine->migrate([array_slice($records, 0, 1)[0]], false);
        $report = $engine->resume($records, 1);

        self::assertSame(1, $report['persisted_count']);
        self::assertSame(2, count($writes));
    }

    public function testStaleResumeOffsetFailsSafely(): void
    {
        $engine = new MigrationEngine(static fn (array $record): int => 1);

        $this->expectException(MigrationException::class);
        $this->expectExceptionMessage('Invalid resume offset');

        $engine->resume([['source_system' => 'supportcandy', 'source_id' => '1']], 9);
    }
}
