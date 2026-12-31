<?php

require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';

class LetsfixTicketsMapping extends CommonObject
{
    public $element = 'letsfixticketsmapping';
    public $table_element = 'letsfixtickets_mapping';

    public $source_system;
    public $source_entity;
    public $source_id;
    public $target_type;
    public $target_id;
    public $status = 1;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function create($user, $notrigger = false)
    {
        global $conf;

        $sql = 'INSERT INTO '.MAIN_DB_PREFIX.'letsfixtickets_mapping'
            .' (entity, source_system, source_entity, source_id, target_type, target_id, date_created, status)'
            .' VALUES ('
            .((int) $conf->entity).', '
            .'\''. $this->db->escape($this->source_system).'\', '
            .'\''. $this->db->escape($this->source_entity).'\', '
            .'\''. $this->db->escape((string) $this->source_id).'\', '
            .'\''. $this->db->escape($this->target_type).'\', '
            .((int) $this->target_id).', '
            .'\''.$this->db->idate(dol_now()).'\', 1)';

        $result = $this->db->query($sql);
        if (! $result) {
            return -1;
        }

        $this->id = $this->db->last_insert_id(MAIN_DB_PREFIX.'letsfixtickets_mapping');
        return 1;
    }

    public function fetchBySource($sourceSystem, $sourceEntity, $sourceId)
    {
        global $conf;

        $sql = 'SELECT rowid, target_type, target_id, status'
            .' FROM '.MAIN_DB_PREFIX.'letsfixtickets_mapping'
            .' WHERE entity='.(int) $conf->entity
            ." AND source_system='" . $this->db->escape($sourceSystem) . "'"
            ." AND source_entity='" . $this->db->escape($sourceEntity) . "'"
            ." AND source_id='" . $this->db->escape((string) $sourceId) . "'";

        $resql = $this->db->query($sql);
        if (! $resql) {
            return -1;
        }

        $obj = $this->db->fetch_object($resql);
        if (! $obj) {
            return 0;
        }

        $this->id = (int) $obj->rowid;
        $this->target_type = $obj->target_type;
        $this->target_id = (int) $obj->target_id;
        $this->status = (int) $obj->status;
        return 1;
    }
}
