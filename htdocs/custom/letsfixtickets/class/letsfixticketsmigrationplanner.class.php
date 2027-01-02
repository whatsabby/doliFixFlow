<?php

/**
 * Dolibarr-independent SupportCandy export planner. It validates the export, classifies every record and
 * produces a deterministic import plan. It never touches a database.
 */
class LetsfixTicketsMigrationPlanner
{
    const SCHEMA_VERSION = '1.0';
    const MAX_ATTACHMENT_BYTES = 10485760;
    const ATTACHMENT_EXTENSIONS = array('pdf', 'png', 'jpg', 'jpeg', 'gif', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'mp4', 'mov');

    // SupportCandy status id => module status code
    const STATUS_MAP = array(
        1 => 'new', 8 => 'new', 9 => 'read', 14 => 'assigned',
        10 => 'in_progress', 13 => 'in_progress', 5 => 'in_progress', 6 => 'in_progress',
        2 => 'waiting_customer', 3 => 'waiting_internal', 7 => 'waiting_internal',
        4 => 'closed', 11 => 'closed', 12 => 'closed', 15 => 'canceled',
    );
    const PRIORITY_MAP = array(1 => 'LOW', 2 => 'NORMAL', 3 => 'HIGH');
    // Staging only ships the native OTHER category; SupportCandy categories collapse to it until the owner approves new dictionary entries.
    const CATEGORY_MAP = array(1 => 'OTHER', 2 => 'OTHER', 3 => 'OTHER', 4 => 'OTHER');

    public static function plan(array $export)
    {
        if (isset($export['schema_version']) && (string) $export['schema_version'] !== self::SCHEMA_VERSION) {
            throw new InvalidArgumentException('Unsupported schema_version');
        }
        if (! isset($export['tickets']) || ! is_array($export['tickets'])) {
            throw new InvalidArgumentException('tickets array is required');
        }

        $fixtures = isset($export['test_fixtures']) && is_array($export['test_fixtures']) ? $export['test_fixtures'] : array();
        $customers = self::index(isset($export['customers']) ? $export['customers'] : array());
        $agents = self::index(isset($export['agents']) ? $export['agents'] : array());

        $rawTickets = $export['tickets'];
        foreach (array('duplicate_tickets') as $key) {
            if (! empty($fixtures[$key])) {
                $rawTickets = array_merge($rawTickets, $fixtures[$key]);
            }
        }
        foreach (array('pending_ticket', 'unknown_status_ticket') as $key) {
            if (! empty($fixtures[$key])) {
                $rawTickets[] = $fixtures[$key];
            }
        }

        $rawThreads = isset($export['threads']) ? $export['threads'] : array();
        if (! empty($fixtures['orphan_reply'])) {
            $rawThreads[] = $fixtures['orphan_reply'];
        }
        $rawAttachments = isset($export['attachments']) ? $export['attachments'] : array();
        if (! empty($fixtures['attachments'])) {
            $rawAttachments = array_merge($rawAttachments, $fixtures['attachments']);
        }

        $counts = array(
            'tickets_detected' => count($rawTickets), 'tickets_planned' => 0, 'duplicates_skipped' => 0,
            'threads_detected' => count($rawThreads), 'threads_planned' => 0, 'internal_threads_planned' => 0, 'system_events_skipped' => 0,
            'attachments_detected' => count($rawAttachments), 'attachments_planned' => 0,
            'customers_detected' => count($customers), 'agents_detected' => count($agents), 'rejected' => 0,
        );
        $rejected = array();
        $warnings = array();
        $tickets = array();
        $seen = array();
        $customersUsed = array();
        $categoryDefinitions = array();

        foreach ($rawTickets as $raw) {
            $id = isset($raw['source_id']) ? $raw['source_id'] : null;
            if ($id === null || $id === '') {
                $rejected[] = self::reject('ticket', '', 'missing_source_id');
                continue;
            }
            $statusId = isset($raw['status']['source_id']) ? (int) $raw['status']['source_id'] : 0;
            if (! isset(self::STATUS_MAP[$statusId])) {
                $rejected[] = self::reject('ticket', $id, 'unknown_status');
                continue;
            }
            $fingerprint = self::fingerprint($raw);
            if (isset($seen[(string) $id])) {
                if ($seen[(string) $id] === $fingerprint) {
                    $counts['duplicates_skipped']++;
                } else {
                    $rejected[] = self::reject('ticket', $id, 'conflicting_duplicate');
                }
                continue;
            }
            $seen[(string) $id] = $fingerprint;

            $customerId = isset($raw['customer_source_id']) ? $raw['customer_source_id'] : null;
            if ($customerId === null || ! isset($customers[(string) $customerId])) {
                $warnings[] = array('code' => 'customer_unresolved', 'entity' => 'ticket', 'source_id' => $id);
                $customerId = null;
            } else {
                $customersUsed[(string) $customerId] = true;
            }
            $priorityId = isset($raw['priority']['source_id']) ? (int) $raw['priority']['source_id'] : 0;
            $categoryId = isset($raw['category']['source_id']) ? (int) $raw['category']['source_id'] : 0;
            $categoryLabel = isset($raw['category']['label']) ? trim((string) $raw['category']['label']) : '';
            $categoryCode = $categoryId > 0 ? 'SUPPORTCANDY_CATEGORY_'.$categoryId : 'OTHER';
            if ($categoryId > 0 && $categoryLabel !== '' && ! isset($categoryDefinitions[$categoryCode])) {
                $categoryDefinitions[$categoryCode] = array('code' => $categoryCode, 'label' => $categoryLabel);
            }
            $tickets[(string) $id] = array(
                'source_id' => $id,
                'subject' => isset($raw['subject']) ? (string) $raw['subject'] : '',
                'message' => '',
                'status' => self::STATUS_MAP[$statusId],
                'severity_code' => isset(self::PRIORITY_MAP[$priorityId]) ? self::PRIORITY_MAP[$priorityId] : 'NORMAL',
                'category_code' => $categoryCode,
                'customer_source_id' => $customerId,
                'agent_source_ids' => isset($raw['assigned_agent_source_ids']) ? array_values($raw['assigned_agent_source_ids']) : array(),
                'created_at' => ! empty($raw['created_at']) ? $raw['created_at'] : null,
                'closed_at' => ! empty($raw['closed_at']) ? $raw['closed_at'] : null,
                'threads' => array(),
                'attachments' => array(),
            );
        }

        usort($rawThreads, function ($a, $b) {
            return strcmp(isset($a['timestamp']) ? (string) $a['timestamp'] : '', isset($b['timestamp']) ? (string) $b['timestamp'] : '');
        });
        $threadSeen = array();
        foreach ($rawThreads as $thread) {
            $id = isset($thread['source_id']) ? $thread['source_id'] : '';
            $parent = isset($thread['parent_ticket_source_id']) ? (string) $thread['parent_ticket_source_id'] : '';
            if (! isset($tickets[$parent])) {
                $rejected[] = self::reject('thread', $id, 'orphan_parent');
                continue;
            }
            if (isset($threadSeen[(string) $id])) {
                $counts['duplicates_skipped']++;
                continue;
            }
            $threadSeen[(string) $id] = true;
            $body = isset($thread['body']) ? (string) $thread['body'] : '';
            $type = isset($thread['type']) ? $thread['type'] : 'reply';
            if ($type === 'system' && self::isChangeLog($body)) {
                $counts['system_events_skipped']++;
                continue;
            }
            if ($type === 'system' && $tickets[$parent]['message'] === '' && empty($thread['is_internal'])) {
                $tickets[$parent]['message'] = $body;
                continue;
            }
            $tickets[$parent]['threads'][] = array(
                'source_id' => $id,
                'is_internal' => ! empty($thread['is_internal']) || $type === 'internal_note',
                'author_source_id' => isset($thread['author_source_id']) ? (string) $thread['author_source_id'] : '',
                'timestamp' => isset($thread['timestamp']) ? $thread['timestamp'] : null,
                'body' => $body,
            );
            $counts['threads_planned']++;
            if ($tickets[$parent]['threads'][count($tickets[$parent]['threads']) - 1]['is_internal']) {
                $counts['internal_threads_planned']++;
            }
        }

        foreach ($tickets as $key => $ticket) {
            if ($ticket['message'] === '') {
                $tickets[$key]['message'] = $ticket['subject'];
                $warnings[] = array('code' => 'description_missing', 'entity' => 'ticket', 'source_id' => $ticket['source_id']);
            }
        }

        foreach ($rawAttachments as $att) {
            $id = isset($att['source_id']) ? $att['source_id'] : '';
            $parent = isset($att['parent_ticket_source_id']) ? (string) $att['parent_ticket_source_id'] : '';
            $name = isset($att['filename']) ? (string) $att['filename'] : '';
            $size = isset($att['size_bytes']) ? (int) $att['size_bytes'] : 0;
            if (! isset($tickets[$parent])) {
                $rejected[] = self::reject('attachment', $id, 'orphan_parent');
            } elseif ($name === '' || $name !== basename(str_replace('\\', '/', $name)) || strpos($name, '..') !== false) {
                $rejected[] = self::reject('attachment', $id, 'invalid_filename');
            } elseif (! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::ATTACHMENT_EXTENSIONS, true)) {
                $rejected[] = self::reject('attachment', $id, 'disallowed_type');
            } elseif ($size < 1 || $size > self::MAX_ATTACHMENT_BYTES) {
                $rejected[] = self::reject('attachment', $id, 'oversized');
            } else {
                $tickets[$parent]['attachments'][] = array('source_id' => $id, 'filename' => $name, 'size_bytes' => $size);
                $counts['attachments_planned']++;
            }
        }

        $counts['tickets_planned'] = count($tickets);
        $counts['rejected'] = count($rejected);
        $counts['customers_planned'] = count($customersUsed);

        $agentRows = array();
        foreach ($agents as $sourceId => $agent) {
            $agentRows[] = array(
                'source_id' => (string) $sourceId,
                'name' => isset($agent['name']) ? (string) $agent['name'] : 'Agent '.str_pad((string) $sourceId, 3, '0', STR_PAD_LEFT),
                'email' => isset($agent['email']) ? (string) $agent['email'] : 'agent'.$sourceId.'@example.invalid',
                'role' => isset($agent['role']) ? (string) $agent['role'] : '',
                'login' => 'sc_agent_'.$sourceId,
            );
        }
        usort($agentRows, function ($a, $b) {
            return strcmp($a['source_id'], $b['source_id']);
        });

        $customerRows = array();
        foreach (array_intersect_key($customers, $customersUsed) as $sourceId => $customer) {
            $customerRows[] = array(
                'source_id' => (string) $sourceId,
                'name' => isset($customer['name']) ? (string) $customer['name'] : 'Customer '.$sourceId,
                'email' => isset($customer['email']) ? (string) $customer['email'] : 'customer'.$sourceId.'@example.invalid',
                'login' => 'sc_customer_'.$sourceId,
                'firstname' => 'Customer',
                'lastname' => str_pad((string) $sourceId, 3, '0', STR_PAD_LEFT),
            );
        }
        usort($customerRows, function ($a, $b) {
            return strcmp($a['source_id'], $b['source_id']);
        });

        $categoryRows = array_values($categoryDefinitions);
        usort($categoryRows, function ($a, $b) {
            return strcmp($a['code'], $b['code']);
        });

        return array(
            'counts' => $counts,
            'tickets' => array_values($tickets),
            'customers' => $customerRows,
            'agents' => $agentRows,
            'category_definitions' => $categoryRows,
            'rejected' => $rejected,
            'warnings' => $warnings,
        );
    }

    public static function window(array $plan, $offset, $limit)
    {
        return array_slice($plan['tickets'], max(0, (int) $offset), max(1, (int) $limit));
    }

    private static function index($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            if (isset($row['source_id'])) {
                $out[(string) $row['source_id']] = $row;
            }
        }

        return $out;
    }

    private static function reject($entity, $id, $reason)
    {
        return array('entity' => $entity, 'source_id' => $id, 'reason' => $reason);
    }

    private static function fingerprint(array $raw)
    {
        unset($raw['duplicate_of'], $raw['duplicate_instance'], $raw['synthetic']);
        ksort($raw);

        return md5(json_encode($raw));
    }

    private static function isChangeLog($body)
    {
        $decoded = json_decode($body, true);

        return is_array($decoded) && isset($decoded['slug']);
    }
}
