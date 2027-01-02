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
        self::assertStringContainsString('letsfixRequireTicketReadAccess()', $list);
        self::assertStringContainsString('unresolved', $list);
        self::assertStringContainsString('new Ticket($db)', $list);
        self::assertStringContainsString('->fetchAll(', $list);
        self::assertStringContainsString("getEntity('ticket')", $list);
        self::assertStringNotContainsString('Native Dolibarr Ticket list integration is pending.', $list);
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

    public function testDescriptorRegistersTheCustomRestApi(): void
    {
        $descriptor = file_get_contents($this->moduleRoot() . '/core/modules/modLetsfixTickets.class.php');
        $api = file_get_contents($this->moduleRoot() . '/class/api_letsfixtickets.class.php');

        self::assertIsString($descriptor);
        self::assertIsString($api);
        self::assertStringContainsString("'api' => 1", $descriptor);
        self::assertStringContainsString('class Letsfixtickets extends DolibarrApi', $api);
        self::assertStringContainsString('@url GET tickets', $api);
        self::assertStringContainsString('@url POST tickets', $api);
        self::assertStringContainsString('getDefaultRef()', $api);
        self::assertStringContainsString('@url POST import/supportcandy/dry-run', $api);
        self::assertStringContainsString('@url POST import/supportcandy/run', $api);
        self::assertStringContainsString("'migrate'", $api);
        self::assertStringContainsString('confirm_staging_run', $api);
        self::assertStringContainsString('@url POST import/supportcandy/rollback', $api);
        $mapping = file_get_contents($this->moduleRoot() . '/class/letsfixticketsmapping.class.php');
        self::assertStringContainsString("'\\''.\$this->db->idate(dol_now()).'\\'", $mapping);
    }

    public function testSetupPageIsNotAScaffoldAndUsesApprovedStagingHostSetting(): void
    {
        $setup = file_get_contents($this->moduleRoot() . '/admin/setup.php');

        self::assertIsString($setup);
        self::assertStringContainsString('LETSFIXTICKETS_STAGING_HOSTS', $setup);
        self::assertStringContainsString('dolibarr_set_const', $setup);
        self::assertStringNotContainsString('module setup scaffold', strtolower($setup));
    }

    public function testSetupPageCanSaveAndIsRestrictedToAdministrators(): void
    {
        $setup = file_get_contents($this->moduleRoot() . '/admin/setup.php');

        // verifyToken() does not exist in Dolibarr (CSRF is checked by main.inc.php); dolibarr_set_const() needs admin.lib.php.
        self::assertStringNotContainsString('verifyToken', $setup);
        self::assertStringContainsString("/core/lib/admin.lib.php", $setup);
        self::assertStringContainsString("hasRight('letsfixtickets', 'admin')", $setup);
        self::assertStringContainsString('accessforbidden()', $setup);
    }

    public function testSetupPageSaveRequestRunsWithRealDolibarrFunctionNames(): void
    {
        $output = $this->runAdminPage('setup.php', '$user = new LftUser(1, []);', [
            'action' => 'save_staging_hosts',
            'LETSFIXTICKETS_STAGING_HOSTS' => 'stg.example.test',
        ]);

        self::assertStringContainsString('SAVED LETSFIXTICKETS_STAGING_HOSTS=stg.example.test;', $output);
        self::assertStringContainsString('FOOTER', $output);
    }

    public function testMigrationPageOpensForAdministratorsAndMigrationRightOnly(): void
    {
        self::assertStringContainsString('FOOTER', $this->runAdminPage('migration.php', '$user = new LftUser(1, []);'));
        self::assertStringContainsString('FOOTER', $this->runAdminPage('migration.php', '$user = new LftUser(0, ["migrate"]);'));
        self::assertStringContainsString('DENIED', $this->runAdminPage('migration.php', '$user = new LftUser(0, ["read"]);'));
    }

    private function runAdminPage(string $page, string $userCode, array $post = []): string
    {
        $root = sys_get_temp_dir() . '/lft_page_' . uniqid();
        mkdir($root . '/core/lib', 0777, true);
        file_put_contents($root . '/core/lib/admin.lib.php', '<?php
            function dolibarr_set_const($db, $name, $value) { echo "SAVED $name=$value;"; return 1; }');
        file_put_contents($root . '/main.inc.php', '<?php
            define("DOL_DOCUMENT_ROOT", __DIR__);
            class LftUser {
                public function __construct(public int $admin, private array $granted) {}
                public function hasRight($module, $right) { return in_array($right, $this->granted, true); }
            }
            ' . $userCode . '
            $conf = (object) ["entity" => 1, "global" => new stdClass()];
            $db = new class { public function escape($v) { return $v; } };
            function accessforbidden() { echo "DENIED"; exit; } function restrictedArea() { accessforbidden(); }
            function llxHeader() {} function llxFooter() { echo "FOOTER"; }
            function setEventMessages() {} function newToken() { return "t"; }
            function dol_escape_htmltag($v) { return htmlspecialchars($v); }');
        file_put_contents($root . '/run.php', '<?php
            $_SERVER["CONTEXT_DOCUMENT_ROOT"] = __DIR__;
            $_SERVER["PHP_SELF"] = "' . $page . '";
            $_POST = ' . var_export($post, true) . ';
            require ' . var_export($this->moduleRoot() . '/admin/' . $page, true) . ';');

        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/run.php') . ' 2>&1', $output, $exitCode);
        array_map('unlink', [$root . '/core/lib/admin.lib.php', $root . '/main.inc.php', $root . '/run.php']);
        array_map('rmdir', [$root . '/core/lib', $root . '/core', $root]);
        $output = implode("\n", $output);

        self::assertSame(0, $exitCode, $output);

        return $output;
    }

    public function testRollbackReportsMappingRowsDeletedAndMigrationGuardIsConfigured(): void
    {
        $runner = file_get_contents($this->moduleRoot() . '/class/letsfixticketsmigrationrunner.class.php');
        $api = file_get_contents($this->moduleRoot() . '/class/api_letsfixtickets.class.php');

        self::assertIsString($runner);
        self::assertIsString($api);
        self::assertStringContainsString('SELECT COUNT(*) as nb', $runner);
        self::assertStringContainsString("mappings_deleted'", $runner);
        self::assertStringContainsString('isStagingHost', $api);
        self::assertStringContainsString('LETSFIXTICKETS_STAGING_HOSTS', $api);
    }

    public function testMigrationRunnerCreatesSyntheticAgentsAndNativeCategoryDefinitions(): void
    {
        $runner = file_get_contents($this->moduleRoot() . '/class/letsfixticketsmigrationrunner.class.php');

        self::assertIsString($runner);
        self::assertStringContainsString('ensureAgentAccounts', $runner);
        self::assertStringContainsString('ensureCategoryDefinitions', $runner);
        self::assertStringContainsString("map('agent'", $runner);
        self::assertStringContainsString('SUPPORTCANDY_CATEGORY_', $runner);
    }

    public function testMigrationRunnerCreatesCustomerContactsAndExternalUsers(): void
    {
        $runner = file_get_contents($this->moduleRoot() . '/class/letsfixticketsmigrationrunner.class.php');

        self::assertIsString($runner);
        self::assertStringContainsString('ensureCustomerAccounts', $runner);
        self::assertStringContainsString("map('customer_contact'", $runner);
        self::assertStringContainsString("map('customer_user'", $runner);
        self::assertStringContainsString('$user->socid', $runner);
    }

    public function testRollbackAndIdempotencyRemediationContracts(): void
    {
        $runner = file_get_contents($this->moduleRoot() . '/class/letsfixticketsmigrationrunner.class.php');
        $store = file_get_contents($this->moduleRoot() . '/class/letsfixticketsidempotencystore.class.php');

        self::assertIsString($runner);
        self::assertIsString($store);
        self::assertStringContainsString('customer_user', $runner);
        self::assertStringContainsString('customer_contact', $runner);
        self::assertStringContainsString('dolibarr_category', $runner);
        self::assertStringContainsString('tryClaim', $store);
        self::assertStringContainsString('ON DUPLICATE KEY UPDATE', $store);
    }

    public function testNativeTicketExtrafieldInstallerDeclaresApprovedFields(): void
    {
        $installerPath = $this->moduleRoot() . '/class/letsfixticketsextrafields.class.php';

        self::assertFileExists($installerPath);
        $installer = file_get_contents($installerPath);
        self::assertIsString($installer);
        self::assertStringContainsString("'ticket'", $installer);
        self::assertStringContainsString('addExtraField(', $installer);

        foreach ([
            'device_type',
            'device_brand',
            'device_model',
            'reception_visual_inspection',
            'sc_ticket_id',
            'sc_customer_id',
            'sc_agent_id',
            'sc_attachment_id',
            'ticket_origin',
        ] as $field) {
            self::assertStringContainsString("'" . $field . "'", $installer);
        }
    }

    public function testGlobalAdministratorCanReadModulePagesWithoutGrantingNormalUsersAccess(): void
    {
        $libraryPath = $this->moduleRoot() . '/lib/letsfixtickets.lib.php';

        self::assertFileExists($libraryPath);
        $library = file_get_contents($libraryPath);
        self::assertIsString($library);
        self::assertStringContainsString('if (empty($user->admin))', $library);
        self::assertStringContainsString("restrictedArea(\$user, 'letsfixtickets'", $library);
        self::assertStringContainsString("restrictedArea(\$user, 'ticket')", $library);

        foreach (['ticket_list.php', 'ticket_card.php'] as $page) {
            $contents = file_get_contents($this->moduleRoot() . '/' . $page);
            self::assertIsString($contents);
            self::assertStringContainsString('letsfixRequireTicketReadAccess();', $contents);
        }
    }

    public function testCustomTicketDetailDelegatesToNativeCardAfterObjectAuthorization(): void
    {
        $detail = file_get_contents($this->moduleRoot() . '/ticket_card.php');

        self::assertIsString($detail);
        self::assertStringContainsString('new Ticket($db)', $detail);
        self::assertStringContainsString('$ticket->fetch($id)', $detail);
        self::assertStringContainsString("restrictedArea(\$user, 'ticket', \$ticket->id)", $detail);
        self::assertStringContainsString("DOL_URL_ROOT.'/ticket/card.php?id='", $detail);
        self::assertStringNotContainsString('Native Dolibarr Ticket detail integration is pending.', $detail);
    }

    public function testExternalUsersAreRedirectedAwayFromNativeTicketTimelines(): void
    {
        $hookPath = $this->moduleRoot() . '/class/actions_letsfixtickets.class.php';
        $hook = file_get_contents($hookPath);
        $descriptor = file_get_contents($this->moduleRoot() . '/core/modules/modLetsfixTickets.class.php');

        self::assertFileExists($hookPath);
        self::assertIsString($hook);
        self::assertIsString($descriptor);
        self::assertStringContainsString("'ticketmessaging'", $descriptor);
        self::assertStringContainsString("'ticketagenda'", $descriptor);
        self::assertStringContainsString('empty($user->socid)', $hook);
        self::assertStringContainsString("DOL_URL_ROOT.'/ticket/card.php?id='", $hook);
    }
}
