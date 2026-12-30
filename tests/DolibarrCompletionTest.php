<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use PHPUnit\Framework\TestCase;

final class DolibarrCompletionTest extends TestCase
{
    private function moduleRoot(): string
    {
        return dirname(__DIR__) . '/htdocs/custom/letsfixtickets';
    }

    public function testModuleHasDatabaseMappingSchema(): void
    {
        $tableFile = $this->moduleRoot() . '/sql/llx_letsfixtickets_mapping.sql';

        self::assertFileExists($tableFile);
        $sql = file_get_contents($tableFile);
        self::assertIsString($sql);
        self::assertStringContainsString('llx_letsfixtickets_mapping', $sql);
        self::assertStringContainsString('source_system', $sql);
        self::assertStringContainsString('source_entity', $sql);
        self::assertStringContainsString('source_id', $sql);
        self::assertStringContainsString('target_type', $sql);
        self::assertStringContainsString('target_id', $sql);
    }

    public function testModuleHasDaoAndApiImplementationSkeletons(): void
    {
        self::assertFileExists($this->moduleRoot() . '/class/letsfixticketsmapping.class.php');
        self::assertFileExists($this->moduleRoot() . '/class/api_letsfixtickets.class.php');

        $api = file_get_contents($this->moduleRoot() . '/class/api_letsfixtickets.class.php');
        self::assertIsString($api);
        self::assertStringContainsString('letsfixtickets', strtolower($api));
    }

    public function testModuleHasOperationalListAndDetailPages(): void
    {
        self::assertFileExists($this->moduleRoot() . '/ticket_list.php');
        self::assertFileExists($this->moduleRoot() . '/ticket_card.php');

        $list = file_get_contents($this->moduleRoot() . '/ticket_list.php');
        self::assertIsString($list);
        self::assertStringContainsString('restrictedArea', $list);
        self::assertStringContainsString('unresolved', $list);
    }

    public function testModuleHasMigrationCliAndPackageBuildFiles(): void
    {
        self::assertFileExists($this->moduleRoot() . '/scripts/migrate_supportcandy.php');
        self::assertFileExists($this->moduleRoot() . '/build/makepack-letsfixtickets.conf');
        self::assertFileExists($this->moduleRoot() . '/build/build_package.ps1');
    }

    public function testDescriptorDeclaresRightsAndMenuEntries(): void
    {
        $descriptor = file_get_contents($this->moduleRoot() . '/core/modules/modLetsfixTickets.class.php');

        self::assertIsString($descriptor);
        self::assertStringContainsString("rights_class = 'letsfixtickets'", $descriptor);
        self::assertStringContainsString("depends = array('modTicket')", $descriptor);
        self::assertStringContainsString("'tickets'", $descriptor);
        self::assertStringContainsString("'migrate'", $descriptor);
    }

    public function testDescriptorLoadsSqlWithTrailingSlash(): void
    {
        $descriptor = file_get_contents($this->moduleRoot() . '/core/modules/modLetsfixTickets.class.php');

        self::assertIsString($descriptor);
        self::assertStringContainsString("_load_tables('/letsfixtickets/sql/')", $descriptor);
    }
}
