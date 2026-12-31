<?php

use Luracast\Restler\RestException;

require_once DOL_DOCUMENT_ROOT.'/api/class/api.class.php';

// Dolibarr resolves /api/index.php/letsfixtickets/* to ucwords('letsfixtickets'), so the class name must match exactly.
/**
 * Letsfix Tickets REST API.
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

    public function getTickets($limit = 100, $offset = 0, $filter = '')
    {
        $this->checkPermissions('read');

        return array(
            'items' => array(),
            'limit' => (int) $limit,
            'offset' => (int) $offset,
            'total' => 0,
            'filter' => (string) $filter,
        );
    }

    public function postTicket($request)
    {
        $this->checkPermissions('write');

        if (! isset($request['idempotency_key']) || trim((string) $request['idempotency_key']) === '') {
            throw new RestException(400, 'idempotency_key is required');
        }

        return array('accepted' => false, 'reason' => 'Dolibarr native ticket persistence is not connected yet');
    }

    private function checkPermissions($permission)
    {
        global $user;

        $allowed = false;
        if ($permission === 'read') {
            $allowed = ! empty($user->rights->letsfixtickets->read);
        } elseif ($permission === 'write') {
            $allowed = ! empty($user->rights->letsfixtickets->write);
        }

        if (! $allowed) {
            throw new RestException(403, 'Forbidden');
        }
    }
}
