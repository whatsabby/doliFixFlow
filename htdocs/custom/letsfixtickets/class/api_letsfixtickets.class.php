<?php

use Luracast\Restler\RestException;

require_once DOL_DOCUMENT_ROOT.'/api/class/api.class.php';
require_once DOL_DOCUMENT_ROOT.'/ticket/class/ticket.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once __DIR__.'/letsfixticketsapicore.class.php';
require_once __DIR__.'/letsfixticketsidempotencystore.class.php';
require_once __DIR__.'/letsfixticketsmigrationrunner.class.php';

// Dolibarr resolves /api/index.php/letsfixtickets/* to ucwords('letsfixtickets'), so the class name must match exactly.
/**
 * Letsfix Tickets REST API (native Dolibarr Ticket backed).
 *
 * @access protected
 * @class DolibarrApiAccess {@requires user,external}
 */
class Letsfixtickets extends DolibarrApi
{
    public function __construct()
    {
        global $db;

        $this->db = $db;
    }

    /**
     * List tickets.
     *
     * @url GET tickets
     *
     * @param int    $limit  Page size (1-1000)
     * @param int    $offset Offset (>=0)
     * @param string $filter all|unresolved|unassigned|mine|closed
     * @return array
     */
    public function listTickets($limit = 100, $offset = 0, $filter = 'all')
    {
        return $this->guard(function () use ($limit, $offset, $filter) {
            $role = $this->requireRead();
            $page = LetsfixTicketsApiCore::pagination($limit, $offset);
            $filter = $filter === '' ? 'all' : (string) $filter;
            if (! in_array($filter, LetsfixTicketsApiCore::FILTERS, true)) {
                throw new LetsfixTicketsApiException('Unknown filter', 400);
            }

            $where = ' WHERE t.entity IN ('.getEntity('ticket').')'.$this->scopeSql($role);
            if ($filter === 'unresolved') {
                $where .= ' AND t.fk_statut NOT IN (8, 9)';
            } elseif ($filter === 'closed') {
                $where .= ' AND t.fk_statut IN (8, 9)';
            } elseif ($filter === 'unassigned') {
                $where .= ' AND t.fk_statut NOT IN (8, 9) AND (t.fk_user_assign IS NULL OR t.fk_user_assign = 0)';
            } elseif ($filter === 'mine') {
                $where .= ' AND t.fk_user_assign = '.((int) $this->actor()->id);
            }

            $total = 0;
            $resql = $this->db->query('SELECT COUNT(*) as nb FROM '.MAIN_DB_PREFIX.'ticket as t'.$where);
            if ($resql && ($obj = $this->db->fetch_object($resql))) {
                $total = (int) $obj->nb;
            }

            $items = array();
            $sql = 'SELECT t.rowid FROM '.MAIN_DB_PREFIX.'ticket as t'.$where.' ORDER BY t.rowid ASC'
                .$this->db->plimit($page['limit'], $page['offset']);
            $resql = $this->db->query($sql);
            if (! $resql) {
                throw new LetsfixTicketsApiException('Database error', 500);
            }
            while ($obj = $this->db->fetch_object($resql)) {
                $ticket = new Ticket($this->db);
                if ($ticket->fetch((int) $obj->rowid) > 0) {
                    $items[] = LetsfixTicketsApiCore::mask($role, $this->serialize($ticket, false));
                }
            }

            return array('items' => $items, 'limit' => $page['limit'], 'offset' => $page['offset'], 'total' => $total, 'filter' => $filter);
        });
    }

    /**
     * Ticket detail with threads and attachments.
     *
     * @url GET tickets/{id}
     *
     * @param int $id Ticket id
     * @return array
     */
    public function getTicketDetail($id)
    {
        return $this->guard(function () use ($id) {
            $role = $this->requireRead();
            $ticket = $this->loadTicket((int) $id, $role);

            return LetsfixTicketsApiCore::mask($role, $this->serialize($ticket, true));
        });
    }

    /**
     * Create a ticket (idempotent).
     *
     * @url POST tickets
     *
     * @param array $request_data Ticket data (idempotency_key, subject, message, ...)
     * @return array
     */
    public function createTicket($request_data = null)
    {
        return $this->guard(function () use ($request_data) {
            $role = $this->requireRead();
            list($key, $payload) = $this->splitKey($request_data);

            return LetsfixTicketsApiCore::executeWrite($this->store(), 'POST', 'tickets', $role, $key, $payload, function () use ($payload) {
                LetsfixTicketsApiCore::validateTicketPayload($payload);

                $user = $this->actor();
                $ticket = new Ticket($this->db);
                $ticket->subject = (string) $payload['subject'];
                $ticket->message = (string) $payload['message'];
                $ticket->type_code = isset($payload['type_code']) ? (string) $payload['type_code'] : 'OTHER';
                $ticket->category_code = isset($payload['category_code']) ? (string) $payload['category_code'] : 'OTHER';
                $ticket->severity_code = isset($payload['severity_code']) ? (string) $payload['severity_code'] : 'NORMAL';
                $ticket->fk_soc = isset($payload['fk_soc']) ? (int) $payload['fk_soc'] : 0;
                $ticket->origin_email = isset($payload['origin_email']) ? (string) $payload['origin_email'] : '';
                $ticket->fk_user_create = $user->id;
                $ticket->fk_statut = Ticket::STATUS_NOT_READ;
                $ticket->ref = $ticket->getDefaultRef();

                $id = $ticket->create($user);
                if ($id <= 0) {
                    throw new LetsfixTicketsApiException('Ticket creation failed: '.$ticket->error, 400);
                }
                if (isset($payload['status']) && $payload['status'] !== 'new') {
                    $this->applyStatus($ticket, (string) $payload['status']);
                }

                return array('id' => (int) $id, 'ref' => $ticket->ref, 'status' => isset($payload['status']) ? (string) $payload['status'] : 'new');
            });
        });
    }

    /**
     * Add a thread message (idempotent).
     *
     * @url POST tickets/{id}/threads
     *
     * @param int   $id           Ticket id
     * @param array $request_data message, is_internal, idempotency_key
     * @return array
     */
    public function addThread($id, $request_data = null)
    {
        return $this->guard(function () use ($id, $request_data) {
            $role = $this->requireRead();
            list($key, $payload) = $this->splitKey($request_data);

            return LetsfixTicketsApiCore::executeWrite($this->store(), 'POST', 'tickets/'.((int) $id).'/threads', $role, $key, $payload, function () use ($id, $payload) {
                if (! isset($payload['message']) || trim((string) $payload['message']) === '') {
                    throw new LetsfixTicketsApiException('message is required', 400);
                }
                $ticket = $this->loadTicket((int) $id, 'admin');
                $ticket->message = (string) $payload['message'];
                $ticket->private = ! empty($payload['is_internal']) ? 1 : 0;
                if ($ticket->createTicketMessage($this->actor()) <= 0) {
                    throw new LetsfixTicketsApiException('Thread creation failed: '.$ticket->error, 400);
                }

                return array('ticket_id' => (int) $ticket->id, 'is_internal' => (bool) $ticket->private, 'accepted' => true);
            });
        });
    }

    /**
     * Change ticket status (idempotent).
     *
     * @url POST tickets/{id}/status
     *
     * @param int   $id           Ticket id
     * @param array $request_data status, idempotency_key
     * @return array
     */
    public function changeStatus($id, $request_data = null)
    {
        return $this->guard(function () use ($id, $request_data) {
            $role = $this->requireRead();
            list($key, $payload) = $this->splitKey($request_data);

            return LetsfixTicketsApiCore::executeWrite($this->store(), 'POST', 'tickets/'.((int) $id).'/status', $role, $key, $payload, function () use ($id, $payload) {
                if (! isset($payload['status'])) {
                    throw new LetsfixTicketsApiException('status is required', 400);
                }
                LetsfixTicketsApiCore::nativeStatus((string) $payload['status']);
                $ticket = $this->loadTicket((int) $id, 'admin');
                $this->applyStatus($ticket, (string) $payload['status']);

                return array('ticket_id' => (int) $ticket->id, 'status' => (string) $payload['status']);
            });
        });
    }

    /**
     * Attach a file to a ticket (idempotent). Content is base64 encoded.
     *
     * @url POST tickets/{id}/attachments
     *
     * @param int   $id           Ticket id
     * @param array $request_data filename, content_base64, idempotency_key
     * @return array
     */
    public function addAttachment($id, $request_data = null)
    {
        return $this->guard(function () use ($id, $request_data) {
            $role = $this->requireRead();
            list($key, $payload) = $this->splitKey($request_data);

            return LetsfixTicketsApiCore::executeWrite($this->store(), 'POST', 'tickets/'.((int) $id).'/attachments', $role, $key, $payload, function () use ($id, $payload) {
                global $conf;

                $name = isset($payload['filename']) ? (string) $payload['filename'] : '';
                $content = isset($payload['content_base64']) ? base64_decode((string) $payload['content_base64'], true) : false;
                if ($content === false) {
                    throw new LetsfixTicketsApiException('content_base64 is invalid', 400);
                }
                LetsfixTicketsApiCore::validateAttachment($name, strlen($content));

                $ticket = $this->loadTicket((int) $id, 'admin');
                $dir = $conf->ticket->dir_output.'/'.dol_sanitizeFileName($ticket->ref);
                if (dol_mkdir($dir) < 0) {
                    throw new LetsfixTicketsApiException('Cannot create attachment directory', 500);
                }
                $safe = dol_sanitizeFileName($name);
                if (file_put_contents($dir.'/'.$safe, $content) === false) {
                    throw new LetsfixTicketsApiException('Cannot store attachment', 500);
                }

                return array('ticket_id' => (int) $ticket->id, 'filename' => $safe, 'size' => strlen($content));
            });
        });
    }

    /**
     * Ticket statuses.
     *
     * @url GET statuses
     *
     * @return array
     */
    public function listStatuses()
    {
        return $this->guard(function () {
            $this->requireRead();
            $items = array();
            foreach (LetsfixTicketsApiCore::STATUSES as $code => $native) {
                $items[] = array('code' => $code, 'native' => $native);
            }

            return array('items' => $items);
        });
    }

    /**
     * Ticket priorities (native severities).
     *
     * @url GET priorities
     *
     * @return array
     */
    public function listPriorities()
    {
        return $this->guard(function () {
            $this->requireRead();

            return array('items' => $this->dictionary('c_ticket_severity'));
        });
    }

    /**
     * Ticket categories.
     *
     * @url GET categories
     *
     * @return array
     */
    public function listCategories()
    {
        return $this->guard(function () {
            $this->requireRead();

            return array('items' => $this->dictionary('c_ticket_category'));
        });
    }

    /**
     * SupportCandy import dry-run (no writes). Body: export, offset, limit.
     *
     * @url POST import/supportcandy/dry-run
     *
     * @param array $request_data export (SupportCandy JSON), offset, limit
     * @return array
     */
    public function importDryRun($request_data = null)
    {
        return $this->guard(function () use ($request_data) {
            $this->requireMigrator(false);
            list($plan, $offset, $limit) = $this->importPlan($request_data);
            $runner = new LetsfixTicketsMigrationRunner($this->db, $this->actor());

            return array('mode' => 'dry-run', 'counts' => $plan['counts'], 'rejected' => $plan['rejected'], 'warnings' => $plan['warnings'], 'reconciliation' => $runner->dryRun($plan, $offset, $limit));
        });
    }

    /**
     * SupportCandy import run (staging only, requires confirm_staging_run=true). Idempotent through the mapping table.
     *
     * @url POST import/supportcandy/run
     *
     * @param array $request_data export, offset, limit, confirm_staging_run
     * @return array
     */
    public function importRun($request_data = null)
    {
        return $this->guard(function () use ($request_data) {
            $this->requireMigrator(true);
            if (empty($request_data['confirm_staging_run']) || $request_data['confirm_staging_run'] !== true) {
                throw new LetsfixTicketsApiException('confirm_staging_run=true is required', 400);
            }
            list($plan, $offset, $limit) = $this->importPlan($request_data);
            $runner = new LetsfixTicketsMigrationRunner($this->db, $this->actor());

            return array('mode' => 'run', 'counts' => $plan['counts'], 'rejected' => $plan['rejected'], 'result' => $runner->run($plan, $offset, $limit));
        });
    }

    /**
     * Roll back everything created by the SupportCandy import (staging only, requires confirm_staging_rollback=true).
     *
     * @url POST import/supportcandy/rollback
     *
     * @param array $request_data confirm_staging_rollback
     * @return array
     */
    public function importRollback($request_data = null)
    {
        return $this->guard(function () use ($request_data) {
            $this->requireMigrator(true);
            if (empty($request_data['confirm_staging_rollback']) || $request_data['confirm_staging_rollback'] !== true) {
                throw new LetsfixTicketsApiException('confirm_staging_rollback=true is required', 400);
            }
            $runner = new LetsfixTicketsMigrationRunner($this->db, $this->actor());

            return array('mode' => 'rollback', 'result' => $runner->rollback());
        });
    }

    private function requireMigrator($write)
    {
        global $conf;

        $user = $this->actor();
        if ((int) $user->socid > 0 || ! $user->hasRight('letsfixtickets', 'migrate')) {
            throw new LetsfixTicketsApiException('Forbidden', 403);
        }
        $configuredHosts = isset($conf->global->LETSFIXTICKETS_STAGING_HOSTS) ? $conf->global->LETSFIXTICKETS_STAGING_HOSTS : '';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
        if ($write && ! LetsfixTicketsApiCore::isStagingHost($host, $configuredHosts)) {
            throw new LetsfixTicketsApiException('Run mode is restricted to staging hosts', 403);
        }
    }

    private function importPlan($data)
    {
        if (! is_array($data) || ! isset($data['export']) || ! is_array($data['export'])) {
            throw new LetsfixTicketsApiException('export is required', 400);
        }
        $page = LetsfixTicketsApiCore::pagination(isset($data['limit']) ? $data['limit'] : 50, isset($data['offset']) ? $data['offset'] : 0);
        try {
            $plan = LetsfixTicketsMigrationPlanner::plan($data['export']);
        } catch (InvalidArgumentException $e) {
            throw new LetsfixTicketsApiException($e->getMessage(), 400);
        }

        return array($plan, $page['offset'], $page['limit']);
    }

    private function guard($callback)
    {
        try {
            return call_user_func($callback);
        } catch (LetsfixTicketsApiException $e) {
            throw new RestException($e->getHttpCode(), $e->getMessage());
        }
    }

    private function actor()
    {
        global $user;

        return (isset(DolibarrApiAccess::$user) && DolibarrApiAccess::$user) ? DolibarrApiAccess::$user : $user;
    }

    private function requireRead()
    {
        $user = $this->actor();
        $role = LetsfixTicketsApiCore::resolveRole(array(
            'read' => $user->hasRight('letsfixtickets', 'read'),
            'write' => $user->hasRight('letsfixtickets', 'write'),
            'admin' => $user->hasRight('letsfixtickets', 'admin'),
            'socid' => (int) $user->socid,
        ));
        if ($role === 'none') {
            throw new LetsfixTicketsApiException('Forbidden', 403);
        }

        return $role;
    }

    private function scopeSql($role)
    {
        if (LetsfixTicketsApiCore::isStaff($role)) {
            return '';
        }

        return ' AND t.fk_soc = '.((int) $this->actor()->socid);
    }

    private function store()
    {
        return new LetsfixTicketsIdempotencyStore($this->db);
    }

    private function splitKey($data)
    {
        $payload = is_array($data) ? $data : array();
        $key = isset($payload['idempotency_key']) ? (string) $payload['idempotency_key'] : '';
        unset($payload['idempotency_key']);
        if ($key === '' && ! empty($_SERVER['HTTP_IDEMPOTENCY_KEY'])) {
            $key = (string) $_SERVER['HTTP_IDEMPOTENCY_KEY'];
        }

        return array($key, $payload);
    }

    private function loadTicket($id, $role)
    {
        $ticket = new Ticket($this->db);
        if ($id < 1 || $ticket->fetch($id) <= 0) {
            throw new LetsfixTicketsApiException('Ticket not found', 404);
        }
        if (! LetsfixTicketsApiCore::isStaff($role) && (int) $ticket->fk_soc !== (int) $this->actor()->socid) {
            throw new LetsfixTicketsApiException('Ticket not found', 404);
        }

        return $ticket;
    }

    private function applyStatus($ticket, $code)
    {
        $native = LetsfixTicketsApiCore::nativeStatus($code);
        if ($native === Ticket::STATUS_CLOSED || $native === Ticket::STATUS_CANCELED) {
            if ((int) $ticket->status === $native) {
                return;
            }
            if ($ticket->close($this->actor(), $native === Ticket::STATUS_CANCELED ? 1 : 0) < 0) {
                throw new LetsfixTicketsApiException('Status change failed', 400);
            }

            return;
        }
        $sql = 'UPDATE '.MAIN_DB_PREFIX.'ticket SET fk_statut = '.((int) $native).', date_close = NULL WHERE rowid = '.((int) $ticket->id);
        if (! $this->db->query($sql)) {
            throw new LetsfixTicketsApiException('Status change failed', 500);
        }
    }

    private function serialize($ticket, $detail)
    {
        $data = array(
            'id' => (int) $ticket->id,
            'ref' => $ticket->ref,
            'subject' => $ticket->subject,
            'status' => LetsfixTicketsApiCore::statusCode($ticket->status),
            'priority' => $ticket->severity_code,
            'category' => $ticket->category_code,
            'type' => $ticket->type_code,
            'customer_id' => (int) $ticket->fk_soc,
            'assignee_id' => (int) $ticket->fk_user_assign,
            'date_created' => $ticket->datec ? dol_print_date($ticket->datec, 'dayhourrfc') : null,
            'date_closed' => $ticket->date_close ? dol_print_date($ticket->date_close, 'dayhourrfc') : null,
        );
        if (! $detail) {
            return $data;
        }

        $data['message'] = $ticket->message;
        $data['internal_notes'] = (string) $ticket->note_private;
        $data['threads'] = $this->threads((int) $ticket->id);
        $data['attachments'] = $this->attachments($ticket);

        return $data;
    }

    private function threads($ticketId)
    {
        $threads = array();
        $sql = 'SELECT id, code, note, datep, fk_user_author FROM '.MAIN_DB_PREFIX."actioncomm WHERE elementtype = 'ticket' AND fk_element = ".((int) $ticketId)
            ." AND code LIKE 'TICKET_MSG%' ORDER BY id ASC";
        $resql = $this->db->query($sql);
        while ($resql && ($obj = $this->db->fetch_object($resql))) {
            $date = $this->db->jdate($obj->datep);
            $threads[] = array(
                'id' => (int) $obj->id,
                'message' => $obj->note,
                'is_internal' => strpos($obj->code, 'TICKET_MSG_PRIVATE') === 0,
                'author_id' => (int) $obj->fk_user_author,
                'date_created' => $date ? dol_print_date($date, 'dayhourrfc') : null,
            );
        }

        return $threads;
    }

    private function attachments($ticket)
    {
        global $conf;

        $out = array();
        $dir = $conf->ticket->dir_output.'/'.dol_sanitizeFileName($ticket->ref);
        foreach (dol_dir_list($dir, 'files', 0, '', '', 'name', SORT_ASC, 1) as $file) {
            $out[] = array('filename' => $file['name'], 'size' => (int) $file['size']);
        }

        return $out;
    }

    private function dictionary($table)
    {
        $items = array();
        $resql = $this->db->query('SELECT code, label FROM '.MAIN_DB_PREFIX.$table.' WHERE active = 1 ORDER BY pos ASC');
        while ($resql && ($obj = $this->db->fetch_object($resql))) {
            $items[] = array('code' => $obj->code, 'label' => $obj->label);
        }

        return $items;
    }
}
