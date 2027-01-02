<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../htdocs/custom/letsfixtickets/class/letsfixticketsmigrationplanner.class.php';

final class SupportCandyMigrationPlannerTest extends TestCase
{
    private function export(): array
    {
        $ticket = static fn ($id, $status = 4) => [
            'source_id' => $id, 'subject' => "T$id", 'status' => ['source_id' => $status], 'priority' => ['source_id' => 3],
            'category' => ['source_id' => 2], 'customer_source_id' => 5, 'assigned_agent_source_ids' => [2],
            'created_at' => '2025-02-07 07:15:06', 'updated_at' => '2025-02-08 07:15:06', 'closed_at' => null,
        ];

        return [
            'tickets' => [$ticket(1), $ticket(4, 5)],
            'threads' => [
                ['source_id' => 1, 'parent_ticket_source_id' => 1, 'type' => 'system', 'is_internal' => false, 'author_source_id' => '5', 'timestamp' => '2025-02-07 07:15:06', 'body' => '<p>Broken</p>'],
                ['source_id' => 2, 'parent_ticket_source_id' => 1, 'type' => 'system', 'is_internal' => false, 'author_source_id' => '2', 'timestamp' => '2025-02-07 07:29:59', 'body' => '{"slug": "status", "prev": "1", "new": 2}'],
                ['source_id' => 3, 'parent_ticket_source_id' => 1, 'type' => 'internal_note', 'is_internal' => true, 'author_source_id' => '2', 'timestamp' => '2025-02-07 07:38:36', 'body' => 'secret'],
                ['source_id' => 4, 'parent_ticket_source_id' => 1, 'type' => 'reply', 'is_internal' => false, 'author_source_id' => '2', 'timestamp' => '2025-02-07 07:57:14', 'body' => 'hello'],
                ['source_id' => 5, 'parent_ticket_source_id' => 4, 'type' => 'system', 'is_internal' => false, 'author_source_id' => '5', 'timestamp' => '2025-02-07 07:15:06', 'body' => 'desc'],
            ],
            'customers' => [['source_id' => 5, 'name' => 'Customer 005', 'email' => 'c@example.invalid']],
            'agents' => [['source_id' => 2, 'name' => 'Agent 002']],
            'attachments' => [['source_id' => 25, 'parent_ticket_source_id' => 1, 'parent_thread_source_id' => 4, 'filename' => 'a.mp4', 'size_bytes' => 3000]],
            'test_fixtures' => [],
        ];
    }

    public function testPlansTicketsThreadsAndSkipsSystemEvents(): void
    {
        $plan = \LetsfixTicketsMigrationPlanner::plan($this->export());
        self::assertSame(2, $plan['counts']['tickets_planned']);
        $first = $plan['tickets'][0];
        self::assertSame('<p>Broken</p>', $first['message']);
        self::assertSame('closed', $first['status']);
        self::assertSame('HIGH', $first['severity_code']);
        self::assertCount(2, $first['threads']);
        self::assertTrue($first['threads'][0]['is_internal']);
        self::assertFalse($first['threads'][1]['is_internal']);
        self::assertSame(1, $plan['counts']['system_events_skipped']);
        self::assertSame('in_progress', $plan['tickets'][1]['status']);
    }

    public function testFixtureCasesAreClassified(): void
    {
        $export = $this->export();
        $dup = $export['tickets'][0];
        $conflict = $dup;
        $conflict['subject'] = 'Different';
        $export['test_fixtures'] = [
            'duplicate_tickets' => [$dup, $dup],
            'pending_ticket' => ['source_id' => 'synthetic-pending-001', 'subject' => 'P', 'status' => ['source_id' => 8], 'priority' => ['source_id' => 2], 'category' => ['source_id' => 1], 'customer_source_id' => 'missing', 'assigned_agent_source_ids' => [], 'created_at' => null, 'closed_at' => null],
            'unknown_status_ticket' => ['source_id' => 'u-1', 'status' => ['source_id' => 999999], 'subject' => 'U'],
            'orphan_reply' => ['source_id' => 'o-1', 'parent_ticket_source_id' => 'nope', 'type' => 'reply', 'is_internal' => false, 'body' => 'x'],
            'attachments' => [
                ['source_id' => 'bad', 'parent_ticket_source_id' => 1, 'filename' => 'malware.exe', 'size_bytes' => 4096],
                ['source_id' => 'big', 'parent_ticket_source_id' => 1, 'filename' => 'v.mp4', 'size_bytes' => 15728640],
            ],
        ];
        $plan = \LetsfixTicketsMigrationPlanner::plan($export);

        self::assertSame(2, $plan['counts']['duplicates_skipped']);
        self::assertSame(3, $plan['counts']['tickets_planned']);
        self::assertSame('new', $plan['tickets'][2]['status']);
        self::assertNull($plan['tickets'][2]['created_at']);
        $reasons = array_column($plan['rejected'], 'reason', 'source_id');
        self::assertSame('unknown_status', $reasons['u-1']);
        self::assertSame('orphan_parent', $reasons['o-1']);
        self::assertSame('disallowed_type', $reasons['bad']);
        self::assertSame('oversized', $reasons['big']);
        self::assertContains('customer_unresolved', array_column($plan['warnings'], 'code'));
        self::assertSame(1, $plan['counts']['attachments_planned']);
    }

    public function testConflictingDuplicateIsRejected(): void
    {
        $export = $this->export();
        $other = $export['tickets'][0];
        $other['subject'] = 'Different';
        $export['test_fixtures'] = ['duplicate_tickets' => [$other]];
        $plan = \LetsfixTicketsMigrationPlanner::plan($export);
        self::assertSame('conflicting_duplicate', array_column($plan['rejected'], 'reason', 'source_id')[1]);
        self::assertSame(2, $plan['counts']['tickets_planned']);
    }

    public function testRejectsBadSchemaAndUnstableIds(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        \LetsfixTicketsMigrationPlanner::plan(['schema_version' => '9', 'tickets' => []]);
    }

    public function testResumeWindowIsDeterministic(): void
    {
        $plan = \LetsfixTicketsMigrationPlanner::plan($this->export());
        self::assertSame([1], array_column(\LetsfixTicketsMigrationPlanner::window($plan, 0, 1), 'source_id'));
        self::assertSame([4], array_column(\LetsfixTicketsMigrationPlanner::window($plan, 1, 5), 'source_id'));
    }

    public function testReturnsSyntheticAgentAndNativeCategoryRemediationData(): void
    {
        $export = $this->export();
        $export['agents'] = [
            ['source_id' => 1, 'name' => 'Agent 001', 'email' => 'agent001@example.invalid', 'role' => 'administrator'],
            ['source_id' => 2, 'name' => 'Agent 002', 'email' => 'agent002@example.invalid', 'role' => 'administrator'],
        ];
        $export['tickets'][0]['category'] = ['source_id' => 2, 'label' => 'Reparación'];
        $export['tickets'][1]['category'] = ['source_id' => 3, 'label' => 'Diagnóstico'];

        $plan = \LetsfixTicketsMigrationPlanner::plan($export);

        self::assertSame('Agent 001', $plan['agents'][0]['name']);
        self::assertSame('sc_agent_1', $plan['agents'][0]['login']);
        self::assertSame('SUPPORTCANDY_CATEGORY_2', $plan['category_definitions'][0]['code']);
        self::assertSame('Reparación', $plan['category_definitions'][0]['label']);
        self::assertSame('SUPPORTCANDY_CATEGORY_2', $plan['tickets'][0]['category_code']);
        self::assertSame('SUPPORTCANDY_CATEGORY_3', $plan['tickets'][1]['category_code']);
    }

    public function testReturnsSyntheticCustomerContactAndExternalUserData(): void
    {
        $export = $this->export();
        $export['tickets'] = [$export['tickets'][0]];
        $plan = \LetsfixTicketsMigrationPlanner::plan($export);

        self::assertSame('Customer 005', $plan['customers'][0]['name']);
        self::assertSame('sc_customer_5', $plan['customers'][0]['login']);
        self::assertSame('Customer', $plan['customers'][0]['firstname']);
        self::assertSame('005', $plan['customers'][0]['lastname']);
    }
}
