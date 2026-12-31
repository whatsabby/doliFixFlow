<?php

/**
 * Database-backed idempotency store (24h TTL) for the Letsfix REST API.
 */
class LetsfixTicketsIdempotencyStore
{
    const TTL_SECONDS = 86400;

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function find($key)
    {
        global $conf;

        $sql = 'SELECT operation, payload_hash, response FROM '.MAIN_DB_PREFIX.'letsfixtickets_idempotency'
            .' WHERE entity = '.((int) $conf->entity)
            ." AND idem_key = '".$this->db->escape($key)."'"
            ." AND date_created >= '".$this->db->idate(dol_now() - self::TTL_SECONDS)."'";
        $resql = $this->db->query($sql);
        if (! $resql) {
            throw new LetsfixTicketsApiException('Idempotency store unavailable', 500);
        }
        $obj = $this->db->fetch_object($resql);
        if (! $obj) {
            return null;
        }

        return array(
            'operation' => $obj->operation,
            'payload_hash' => $obj->payload_hash,
            'response' => json_decode($obj->response, true),
        );
    }

    public function save($key, array $entry)
    {
        global $conf;

        // Expired rows with the same key must not block the unique index.
        $this->db->query('DELETE FROM '.MAIN_DB_PREFIX.'letsfixtickets_idempotency WHERE entity = '.((int) $conf->entity)
            ." AND idem_key = '".$this->db->escape($key)."'");

        $sql = 'INSERT INTO '.MAIN_DB_PREFIX.'letsfixtickets_idempotency (entity, idem_key, operation, payload_hash, response, date_created) VALUES ('
            .((int) $conf->entity).", '".$this->db->escape($key)."', '".$this->db->escape($entry['operation'])."', '"
            .$this->db->escape($entry['payload_hash'])."', '".$this->db->escape(json_encode($entry['response']))."', '"
            .$this->db->idate(dol_now())."')";
        if (! $this->db->query($sql)) {
            throw new LetsfixTicketsApiException('Idempotency store unavailable', 500);
        }
    }
}
