<?php

require_once DOL_DOCUMENT_ROOT.'/ticket/class/ticket.class.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
require_once __DIR__.'/letsfixticketsapicore.class.php';
require_once __DIR__.'/letsfixticketsmapping.class.php';
require_once __DIR__.'/letsfixticketsmigrationplanner.class.php';

/**
 * Applies a LetsfixTicketsMigrationPlanner plan to the native Dolibarr Ticket tables.
 * Every source record is tracked in llx_letsfixtickets_mapping so re-runs and resumes never duplicate data.
 */
class LetsfixTicketsMigrationRunner
{
    const SYSTEM = 'supportcandy';

    private $db;
    private $user;

    public function __construct($db, $user)
    {
        $this->db = $db;
        $this->user = $user;
    }

    /**
     * Read-only reconciliation of a window of the plan against existing mappings and dictionaries.
     */
    public function dryRun(array $plan, $offset, $limit)
    {
        $window = LetsfixTicketsMigrationPlanner::window($plan, $offset, $limit);
        $report = array('would_create' => 0, 'already_mapped' => 0, 'blockers' => array());
        $dictionaries = array(
            'severity_code' => $this->codes('c_ticket_severity'),
            'category_code' => $this->codes('c_ticket_category'),
        );
        foreach ($window as $ticket) {
            foreach ($dictionaries as $field => $codes) {
                if (! in_array($ticket[$field], $codes, true)) {
                    $report['blockers'][] = array('source_id' => $ticket['source_id'], 'reason' => 'unmapped_'.$field, 'value' => $ticket[$field]);
                }
            }
            if ($this->mapped('ticket', $ticket['source_id']) > 0) {
                $report['already_mapped']++;
            } else {
                $report['would_create']++;
            }
        }
        $report['window'] = array('offset' => (int) $offset, 'limit' => (int) $limit, 'tickets' => count($window));

        return $report;
    }

    public function run(array $plan, $offset, $limit)
    {
        $window = LetsfixTicketsMigrationPlanner::window($plan, $offset, $limit);
        $report = array(
            'created' => 0, 'skipped_existing' => 0, 'failed' => 0, 'threads_created' => 0, 'customers_created' => 0,
            'attachments_mapped' => 0, 'failures' => array(),
            'window' => array('offset' => (int) $offset, 'limit' => (int) $limit, 'tickets' => count($window)),
        );
        $customers = array();
        foreach ($plan['customers'] as $customer) {
            $customers[(string) $customer['source_id']] = $customer;
        }

        foreach ($window as $ticket) {
            if ($this->mapped('ticket', $ticket['source_id']) > 0) {
                $report['skipped_existing']++;
                continue;
            }
            $this->db->begin();
            try {
                $stats = $this->importTicket($ticket, $customers);
                $this->db->commit();
                $report['created']++;
                $report['threads_created'] += $stats['threads'];
                $report['customers_created'] += $stats['customers'];
                $report['attachments_mapped'] += $stats['attachments'];
            } catch (Exception $e) {
                $this->db->rollback();
                $report['failed']++;
                $report['failures'][] = array('source_id' => $ticket['source_id'], 'error' => $e->getMessage());
            }
        }

        return $report;
    }

    /**
     * Removes everything this migration created (tickets, thirdparties, messages) and its mappings, so a batch can be redone.
     */
    public function rollback()
    {
        $report = array('tickets_deleted' => 0, 'customers_deleted' => 0, 'mappings_deleted' => 0, 'failures' => array());
        foreach (array('ticket' => 'tickets_deleted', 'customer' => 'customers_deleted') as $entity => $counter) {
            $resql = $this->db->query('SELECT rowid, target_id FROM '.MAIN_DB_PREFIX."letsfixtickets_mapping WHERE source_system = '".self::SYSTEM."' AND source_entity = '".$entity."' AND entity = ".((int) $GLOBALS['conf']->entity));
            $rows = array();
            while ($resql && ($obj = $this->db->fetch_object($resql))) {
                $rows[] = (int) $obj->target_id;
            }
            foreach (array_unique($rows) as $targetId) {
                $object = $entity === 'ticket' ? new Ticket($this->db) : new Societe($this->db);
                if ($object->fetch($targetId) > 0) {
                    $result = $entity === 'ticket' ? $object->delete($this->user, 1) : $object->delete($targetId, $this->user, 1);
                    if ($result < 0) {
                        $report['failures'][] = array('entity' => $entity, 'target_id' => $targetId, 'error' => $object->error);
                        continue;
                    }
                    if ($entity === 'ticket') {
                        $this->db->query('DELETE FROM '.MAIN_DB_PREFIX."actioncomm WHERE elementtype = 'ticket' AND fk_element = ".((int) $targetId));
                    }
                    $report[$counter]++;
                }
            }
        }
        if (empty($report['failures'])) {
            $this->db->query('DELETE FROM '.MAIN_DB_PREFIX."letsfixtickets_mapping WHERE source_system = '".self::SYSTEM."' AND entity = ".((int) $GLOBALS['conf']->entity));
            $report['mappings_deleted'] = (int) $this->db->affected_rows($this->db->query('SELECT 1'));
        }

        return $report;
    }

    private function lastMessageId($ticketId)
    {
        $resql = $this->db->query('SELECT MAX(id) as mid FROM '.MAIN_DB_PREFIX."actioncomm WHERE elementtype = 'ticket' AND fk_element = ".((int) $ticketId));
        $obj = $resql ? $this->db->fetch_object($resql) : null;

        return $obj ? (int) $obj->mid : 0;
    }

    private function importTicket(array $plan, array $customers)
    {
        $stats = array('threads' => 0, 'customers' => 0, 'attachments' => 0);
        $socid = 0;
        if ($plan['customer_source_id'] !== null && isset($customers[(string) $plan['customer_source_id']])) {
            $socid = $this->thirdparty($customers[(string) $plan['customer_source_id']], $stats);
        }

        $ticket = new Ticket($this->db);
        $ticket->subject = $plan['subject'];
        $ticket->message = $plan['message'];
        $ticket->type_code = 'OTHER';
        $ticket->category_code = $plan['category_code'];
        $ticket->severity_code = $plan['severity_code'];
        $ticket->fk_soc = $socid;
        $ticket->fk_user_create = $this->user->id;
        $ticket->fk_statut = Ticket::STATUS_NOT_READ;
        $ticket->ref = $ticket->getDefaultRef();
        $ticket->array_options = array(
            'options_sc_ticket_id' => (string) $plan['source_id'],
            'options_sc_customer_id' => $plan['customer_source_id'] === null ? '' : (string) $plan['customer_source_id'],
            'options_sc_agent_id' => implode(',', $plan['agent_source_ids']),
            'options_ticket_origin' => 'supportcandy',
        );
        $id = $ticket->create($this->user, 1);
        if ($id <= 0) {
            throw new Exception('ticket_create_failed: '.$ticket->error);
        }

        $native = LetsfixTicketsApiCore::nativeStatus($plan['status']);
        $sql = 'UPDATE '.MAIN_DB_PREFIX.'ticket SET fk_statut = '.((int) $native);
        if ($plan['created_at']) {
            $sql .= ", datec = '".$this->db->idate($this->time($plan['created_at']))."'";
        }
        if (in_array($plan['status'], array('closed', 'canceled'), true)) {
            $closed = $plan['closed_at'] ? $plan['closed_at'] : $plan['created_at'];
            $sql .= $closed ? ", date_close = '".$this->db->idate($this->time($closed))."'" : '';
        }
        $sql .= ' WHERE rowid = '.((int) $id);
        if (! $this->db->query($sql)) {
            throw new Exception('ticket_update_failed: '.$this->db->lasterror());
        }
        $this->map('ticket', $plan['source_id'], 'ticket', $id);

        foreach ($plan['threads'] as $thread) {
            $ticket->message = $thread['body'];
            $ticket->private = $thread['is_internal'] ? 1 : 0;
            if ($ticket->createTicketMessage($this->user, 1) <= 0) {
                throw new Exception('thread_create_failed: '.$ticket->error);
            }
            $messageId = $this->lastMessageId($id);
            if ($messageId > 0 && $thread['timestamp']) {
                $when = "'".$this->db->idate($this->time($thread['timestamp']))."'";
                $this->db->query('UPDATE '.MAIN_DB_PREFIX.'actioncomm SET datep = '.$when.', datec = '.$when.' WHERE id = '.((int) $messageId));
            }
            $this->map('thread', $thread['source_id'], 'actioncomm', $messageId);
            $stats['threads']++;
        }

        // The export carries attachment metadata only, so binary content cannot be materialised; keep the traceability.
        foreach ($plan['attachments'] as $attachment) {
            $this->map('attachment', $attachment['source_id'], 'ticket', $id);
            $stats['attachments']++;
        }

        return $stats;
    }

    private function thirdparty(array $customer, array &$stats)
    {
        $existing = $this->mapped('customer', $customer['source_id']);
        if ($existing > 0) {
            return $existing;
        }
        $soc = new Societe($this->db);
        $soc->name = isset($customer['name']) ? $customer['name'] : 'SupportCandy customer '.$customer['source_id'];
        $soc->email = isset($customer['email']) ? $customer['email'] : '';
        $soc->client = 1;
        $soc->code_client = -1;
        $soc->entity = 1;
        $id = $soc->create($this->user);
        if ($id <= 0) {
            throw new Exception('thirdparty_create_failed: '.$soc->error);
        }
        $this->map('customer', $customer['source_id'], 'thirdparty', $id);
        $stats['customers']++;

        return (int) $id;
    }

    private function mapped($entity, $sourceId)
    {
        $mapping = new LetsfixTicketsMapping($this->db);

        return $mapping->fetchBySource(self::SYSTEM, $entity, $sourceId) > 0 ? $mapping->target_id : 0;
    }

    private function map($entity, $sourceId, $targetType, $targetId)
    {
        $mapping = new LetsfixTicketsMapping($this->db);
        $mapping->source_system = self::SYSTEM;
        $mapping->source_entity = $entity;
        $mapping->source_id = $sourceId;
        $mapping->target_type = $targetType;
        $mapping->target_id = $targetId;
        if ($mapping->create($this->user) < 0) {
            throw new Exception('mapping_failed: '.$this->db->lasterror());
        }
    }

    private function codes($table)
    {
        $codes = array();
        $resql = $this->db->query('SELECT code FROM '.MAIN_DB_PREFIX.$table.' WHERE active = 1');
        while ($resql && ($obj = $this->db->fetch_object($resql))) {
            $codes[] = $obj->code;
        }

        return $codes;
    }

    private function time($value)
    {
        return (int) strtotime($value.' UTC');
    }
}
