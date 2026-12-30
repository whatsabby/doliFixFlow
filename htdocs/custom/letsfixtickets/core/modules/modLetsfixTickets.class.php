<?php

require_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

class modLetsfixTickets extends DolibarrModules
{
    public function __construct($db)
    {
        global $langs;

        parent::__construct($db);

        $this->db = $db;
        $this->numero = 100500;
        $this->rights_class = 'letsfixtickets';
        $this->family = 'crm';
        $this->module_position = '90';
        $this->name = preg_replace('/^mod/i', '', get_class($this));
        $this->description = 'Letsfix ticket operations extension for native Dolibarr Ticket.';
        $this->descriptionlong = 'Letsfix-first Dolibarr module with native Ticket integration and SupportCandy migration preparation.';
        $this->editor_name = 'Letsfix';
        $this->editor_url = '';
        $this->version = '0.6.0';
        $this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
        $this->picto = 'ticket';

        $this->module_parts = array();
        $this->dirs = array('/letsfixtickets/temp');
        $this->config_page_url = array('setup.php@letsfixtickets');

        $this->language_files = array('letsfixtickets@letsfixtickets');

        $this->phpmin = array(7, 1);
        $this->need_dolibarr_version = array(20, 0);

        $this->tabs = array();
        $this->dictionaries = array();
        $this->boxes = array();
        $this->cronjobs = array();

        $this->rights = array();

        $this->menu = array();

        $this->depends = array('ticket');
        $this->required_by = array();
        $this->conflict_with = array();

        $this->hidden = 0;
    }

    public function init($options = '')
    {
        global $langs, $conf;

        $sql = array();
        $result = $this->_init($sql, $options);

        return $result;
    }

    public function remove($options = '')
    {
        $sql = array();
        return $this->_remove($sql, $options);
    }
}
