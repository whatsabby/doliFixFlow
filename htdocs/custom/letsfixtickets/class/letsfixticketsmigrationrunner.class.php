<?php

require_once DOL_DOCUMENT_ROOT.'/ticket/class/ticket.class.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
require_once DOL_DOCUMENT_ROOT.'/contact/class/contact.class.php';
require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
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
    const CATEGORY_CODE_PREFIX = 'SUPPORTCANDY_CATEGORY_';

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
        foreach (isset($plan['category_definitions']) ? $plan['category_definitions'] : array() as $category) {
            $code = (string) $category['code'];
            if (! in_array($code, $dictionaries['category_code'], true)) {
                $dictionaries['category_code'][] = $code;
            }
        }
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

    private function rollbackEntityMappings($sourceEntity, $targetType, $counter, $deleteCallback, array &$report)
    {
        $sql = 'SELECT target_id FROM '.MAIN_DB_PREFIX."letsfixtickets_mapping"
            ." WHERE source_system = '".self::SYSTEM."'"
            ." AND source_entity = '".$this->db->escape($sourceEntity)."'"
            ." AND target_type = '".$this->db->escape($targetType)."'"
            .' AND entity = '.((int) $GLOBALS['conf']->entity);
        $resql = $this->db->query($sql);
        $rows = array();
        while ($resql && ($obj = $this->db->fetch_object($resql))) {
            $rows[] = (int) $obj->target_id;
        }
        foreach (array_unique($rows) as $targetId) {
            if (! call_user_func($deleteCallback, $targetId)) {
                $report['failures'][] = array('entity' => $sourceEntity, 'target_id' => $targetId, 'error' => 'delete_failed');
                continue;
            }
            $report[$counter]++;
        }
    }

    private function rollbackCategoryMappings(array &$report)
    {
        $sql = 'SELECT target_id FROM '.MAIN_DB_PREFIX."letsfixtickets_mapping"
            ." WHERE source_system = '".self::SYSTEM."'"
            ." AND source_entity = 'dolibarr_category'"
            .' AND entity = '.((int) $GLOBALS['conf']->entity);
        $resql = $this->db->query($sql);
        $rows = array();
        while ($resql && ($obj = $this->db->fetch_object($resql))) {
            $rows[] = (int) $obj->target_id;
        }
        foreach (array_unique($rows) as $categoryId) {
            $category = $this->db->query('SELECT code FROM '.MAIN_DB_PREFIX.'c_ticket_category WHERE rowid = '.((int) $categoryId));
            $categoryRow = $category ? $this->db->fetch_object($category) : null;
            if (! $categoryRow) {
                continue;
            }
            $code = $this->db->escape($categoryRow->code);
            $inUse = $this->db->query('SELECT rowid FROM '.MAIN_DB_PREFIX."ticket WHERE category_code = '".$code."' LIMIT 1");
            if ($inUse && $this->db->fetch_object($inUse)) {
                $report['failures'][] = array('entity' => 'dolibarr_category', 'target_id' => $categoryId, 'error' => 'category_in_use');
                continue;
            }
            if (! $this->db->query('DELETE FROM '.MAIN_DB_PREFIX.'c_ticket_category WHERE rowid = '.((int) $categoryId))) {
                $report['failures'][] = array('entity' => 'dolibarr_category', 'target_id' => $categoryId, 'error' => $this->db->lasterror());
                continue;
            }
            $report['categories_deleted']++;
        }
    }

    public function run(array $plan, $offset, $limit)
    {
        $window = LetsfixTicketsMigrationPlanner::window($plan, $offset, $limit);
        $report = array(
            'created' => 0, 'skipped_existing' => 0, 'failed' => 0, 'threads_created' => 0, 'customers_created' => 0,
            'attachments_mapped' => 0, 'agents_created' => 0, 'categories_created' => 0,
            'customer_contacts_created' => 0, 'customer_users_created' => 0, 'failures' => array(),
            'window' => array('offset' => (int) $offset, 'limit' => (int) $limit, 'tickets' => count($window)),
        );
        $report['agents_created'] = $this->ensureAgentAccounts($plan);
        $report['categories_created'] = $this->ensureCategoryDefinitions($plan);
        $customerCreated = $this->ensureCustomerAccounts($plan);
        $report['customer_contacts_created'] = $customerCreated['contacts'];
        $report['customer_users_created'] = $customerCreated['users'];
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
        $report = array(
            'tickets_deleted' => 0, 'customers_deleted' => 0, 'customer_contacts_deleted' => 0,
            'customer_users_deleted' => 0, 'agent_users_deleted' => 0, 'categories_deleted' => 0,
            'mappings_deleted' => 0, 'failures' => array(),
        );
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
        $this->rollbackEntityMappings('agent', 'dolibarr_user', 'agent_users_deleted', function ($targetId) {
            $object = new User($this->db);
            if ($object->fetch($targetId) <= 0) {
                return true;
            }
            return $object->delete($this->user) > 0;
        }, $report);
        $this->rollbackEntityMappings('customer_user', 'dolibarr_user', 'customer_users_deleted', function ($targetId) {
            $object = new User($this->db);
            if ($object->fetch($targetId) <= 0) {
                return true;
            }
            return $object->delete($this->user) > 0;
        }, $report);
        $this->rollbackEntityMappings('customer_contact', 'contact', 'customer_contacts_deleted', function ($targetId) {
            $object = new Contact($this->db);
            if ($object->fetch($targetId) <= 0) {
                return true;
            }
            return $object->delete($this->user) > 0;
        }, $report);
        $this->rollbackCategoryMappings($report);
        if (empty($report['failures'])) {
            $countSql = 'SELECT COUNT(*) as nb FROM '.MAIN_DB_PREFIX."letsfixtickets_mapping WHERE source_system = '".self::SYSTEM."' AND entity = ".((int) $GLOBALS['conf']->entity);
            $countResult = $this->db->query($countSql);
            $countRow = $countResult ? $this->db->fetch_object($countResult) : null;
            $mappingCount = $countRow ? (int) $countRow->nb : 0;
            $deleteResult = $this->db->query('DELETE FROM '.MAIN_DB_PREFIX."letsfixtickets_mapping WHERE source_system = '".self::SYSTEM."' AND entity = ".((int) $GLOBALS['conf']->entity));
            if (! $deleteResult) {
                $report['failures'][] = array('entity' => 'mapping', 'target_id' => 0, 'error' => $this->db->lasterror());
            } else {
                $report['mappings_deleted'] = $mappingCount;
            }
        }

        return $report;
    }

    private function lastMessageId($ticketId)
    {
        $resql = $this->db->query('SELECT MAX(id) as mid FROM '.MAIN_DB_PREFIX."actioncomm WHERE elementtype = 'ticket' AND fk_element = ".((int) $ticketId));
        $obj = $resql ? $this->db->fetch_object($resql) : null;

        return $obj ? (int) $obj->mid : 0;
    }

    private function ensureAgentAccounts(array $plan)
    {
        $created = 0;
        foreach (isset($plan['agents']) ? $plan['agents'] : array() as $agent) {
            $sourceId = (string) $agent['source_id'];
            $existing = $this->mapped('agent', $sourceId);
            if ($existing > 0) {
                continue;
            }

            $login = isset($agent['login']) ? (string) $agent['login'] : 'sc_agent_'.$sourceId;
            $resql = $this->db->query('SELECT rowid FROM '.MAIN_DB_PREFIX."user WHERE login = '".$this->db->escape($login)."'");
            $obj = $resql ? $this->db->fetch_object($resql) : null;
            if ($obj) {
                $targetId = (int) $obj->rowid;
            } else {
                $user = new User($this->db);
                $user->login = $login;
                $user->lastname = isset($agent['name']) ? (string) $agent['name'] : 'Agent '.$sourceId;
                $user->firstname = 'Synthetic';
                $user->email = isset($agent['email']) ? (string) $agent['email'] : '';
                $user->admin = 0;
                $user->statut = 1;
                $user->entity = (int) $GLOBALS['conf']->entity;
                $password = 'SC-'.$sourceId.'-'.bin2hex(random_bytes(12)).'!';
                if (method_exists($user, 'setPassword')) {
                    $user->setPassword($this->user, $password);
                } else {
                    $user->pass = $password;
                    $user->pass_encoding = 'clear';
                }
                $targetId = $user->create($this->user);
                if ($targetId <= 0) {
                    throw new Exception('agent_user_create_failed: '.$user->error);
                }
                $created++;
            }

            $this->map('agent', $sourceId, 'dolibarr_user', $targetId);
        }

        return $created;
    }

    private function ensureCategoryDefinitions(array $plan)
    {
        $created = 0;
        foreach (isset($plan['category_definitions']) ? $plan['category_definitions'] : array() as $category) {
            $code = (string) $category['code'];
            $label = (string) $category['label'];
            $resql = $this->db->query('SELECT rowid FROM '.MAIN_DB_PREFIX."c_ticket_category WHERE code = '".$this->db->escape($code)."'");
            $obj = $resql ? $this->db->fetch_object($resql) : null;
            if ($obj) {
                continue;
            }
            $sql = 'INSERT INTO '.MAIN_DB_PREFIX."c_ticket_category (code, label, active) VALUES ('"
                .$this->db->escape($code)."', '".$this->db->escape($label)."', 1)";
            if (! $this->db->query($sql)) {
                throw new Exception('category_create_failed: '.$this->db->lasterror());
            }
            $categoryId = (int) $this->db->last_insert_id(MAIN_DB_PREFIX.'c_ticket_category');
            if ($categoryId > 0) {
                $this->map('dolibarr_category', $code, 'dolibarr_category', $categoryId);
            }
            $created++;
        }

        return $created;
    }

    private function ensureCustomerAccounts(array $plan)
    {
        $created = array('thirdparties' => 0, 'contacts' => 0, 'users' => 0);
        foreach (isset($plan['customers']) ? $plan['customers'] : array() as $customer) {
            $sourceId = (string) $customer['source_id'];
            $thirdpartyId = $this->mapped('customer', $sourceId);
            if ($thirdpartyId <= 0) {
                $thirdpartyId = $this->createThirdparty($customer);
                if ($thirdpartyId > 0) {
                    $created['thirdparties']++;
                }
            }
            if ($thirdpartyId <= 0) {
                continue;
            }

            $contactId = $this->mapped('customer_contact', $sourceId);
            if ($contactId <= 0) {
                $contactId = $this->createCustomerContact($customer, $thirdpartyId);
                if ($contactId > 0) {
                    $this->map('customer_contact', $sourceId, 'contact', $contactId);
                    $created['contacts']++;
                }
            }

            $userId = $this->mapped('customer_user', $sourceId);
            if ($userId <= 0) {
                $userId = $this->createCustomerUser($customer, $thirdpartyId);
                if ($userId > 0) {
                    $this->map('customer_user', $sourceId, 'dolibarr_user', $userId);
                    $created['users']++;
                }
            }
        }

        return array('thirdparties' => $created['thirdparties'], 'contacts' => $created['contacts'], 'users' => $created['users']);
    }

    private function createThirdparty(array $customer)
    {
        $sourceId = (string) $customer['source_id'];
        $soc = new Societe($this->db);
        $soc->name = isset($customer['name']) ? (string) $customer['name'] : 'SupportCandy customer '.$sourceId;
        $soc->email = isset($customer['email']) ? (string) $customer['email'] : '';
        $soc->client = 1;
        $soc->code_client = -1;
        $soc->entity = (int) $GLOBALS['conf']->entity;
        $id = $soc->create($this->user);
        if ($id <= 0) {
            throw new Exception('thirdparty_create_failed: '.$soc->error);
        }
        $this->map('customer', $sourceId, 'thirdparty', $id);

        return (int) $id;
    }

    private function createCustomerContact(array $customer, $thirdpartyId)
    {
        $sourceId = (string) $customer['source_id'];
        $contact = new Contact($this->db);
        $contact->lastname = isset($customer['lastname']) ? (string) $customer['lastname'] : 'Customer';
        $contact->firstname = isset($customer['firstname']) ? (string) $customer['firstname'] : (string) $customer['name'];
        $contact->email = isset($customer['email']) ? (string) $customer['email'] : '';
        $contact->socid = (int) $thirdpartyId;
        $contact->statut = 1;
        $contact->entity = (int) $GLOBALS['conf']->entity;
        $id = $contact->create($this->user);
        if ($id <= 0) {
            throw new Exception('customer_contact_create_failed: '.$contact->error);
        }

        return (int) $id;
    }

    private function createCustomerUser(array $customer, $thirdpartyId)
    {
        $sourceId = (string) $customer['source_id'];
        $login = isset($customer['login']) ? (string) $customer['login'] : 'sc_customer_'.$sourceId;
        $resql = $this->db->query('SELECT rowid FROM '.MAIN_DB_PREFIX."user WHERE login = '".$this->db->escape($login)."'");
        $obj = $resql ? $this->db->fetch_object($resql) : null;
        if ($obj) {
            return (int) $obj->rowid;
        }

        $user = new User($this->db);
        $user->login = $login;
        $user->lastname = isset($customer['lastname']) ? (string) $customer['lastname'] : 'Customer';
        $user->firstname = isset($customer['firstname']) ? (string) $customer['firstname'] : 'Synthetic';
        $user->email = isset($customer['email']) ? (string) $customer['email'] : '';
        $user->socid = (int) $thirdpartyId;
        $user->admin = 0;
        $user->statut = 1;
        $user->entity = (int) $GLOBALS['conf']->entity;
        $password = 'SC-'.$sourceId.'-'.bin2hex(random_bytes(12)).'!';
        if (method_exists($user, 'setPassword')) {
            $user->setPassword($this->user, $password);
        } else {
            $user->pass = $password;
            $user->pass_encoding = 'clear';
        }
        $id = $user->create($this->user);
        if ($id <= 0) {
            throw new Exception('customer_user_create_failed: '.$user->error);
        }

        return (int) $id;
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
        if (! empty($plan['agent_source_ids'])) {
            $assigneeId = $this->mapped('agent', (string) $plan['agent_source_ids'][0]);
            if ($assigneeId > 0) {
                $ticket->fk_user_assign = $assigneeId;
            }
        }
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
