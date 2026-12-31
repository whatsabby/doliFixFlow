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
        $this->version = '0.6.12';
        $this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
        $this->picto = 'ticket';

        $this->module_parts = array(
            'hooks' => array('ticketmessaging', 'ticketagenda'),
            'api' => 1,
        );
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
        $r = 0;

        $this->rights[$r][0] = 10101;
        $this->rights[$r][1] = 'Read Letsfix tickets';
        $this->rights[$r][2] = 'r';
        $this->rights[$r][3] = 1;
        $this->rights[$r][4] = 'read';
        $r++;

        $this->rights[$r][0] = 10102;
        $this->rights[$r][1] = 'Write Letsfix tickets';
        $this->rights[$r][2] = 'w';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'write';
        $r++;

        $this->rights[$r][0] = 10103;
        $this->rights[$r][1] = 'Administer Letsfix tickets';
        $this->rights[$r][2] = 'd';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'admin';
        $r++;

        $this->rights[$r][0] = 10104;
        $this->rights[$r][1] = 'Run Letsfix migration';
        $this->rights[$r][2] = 'w';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'migrate';

        $this->menu = array();
        $m = 0;

        $this->menu[$m] = array(
            'fk_menu' => 0,
            'type' => 'top',
            'titre' => 'Letsfix Tickets',
            'mainmenu' => 'letsfixtickets',
            'leftmenu' => 'letsfixtickets',
            'url' => '/letsfixtickets/ticket_list.php',
            'langs' => 'letsfixtickets@letsfixtickets',
            'position' => 100,
            'enabled' => '$conf->letsfixtickets->enabled',
            'perms' => '$user->rights->letsfixtickets->read',
            'target' => '',
            'user' => 2,
        );
        $m++;

        $this->menu[$m] = array(
            'fk_menu' => 'fk_mainmenu=letsfixtickets',
            'type' => 'left',
            'titre' => 'Tickets',
            'mainmenu' => 'letsfixtickets',
            'leftmenu' => 'tickets',
            'url' => '/letsfixtickets/ticket_list.php',
            'langs' => 'letsfixtickets@letsfixtickets',
            'position' => 100,
            'enabled' => '$conf->letsfixtickets->enabled',
            'perms' => '$user->rights->letsfixtickets->read',
            'target' => '',
            'user' => 2,
        );
        $m++;

        $this->menu[$m] = array(
            'fk_menu' => 'fk_mainmenu=letsfixtickets',
            'type' => 'left',
            'titre' => 'Migration',
            'mainmenu' => 'letsfixtickets',
            'leftmenu' => 'migrate',
            'url' => '/letsfixtickets/admin/migration.php',
            'langs' => 'letsfixtickets@letsfixtickets',
            'position' => 200,
            'enabled' => '$conf->letsfixtickets->enabled',
            'perms' => '$user->rights->letsfixtickets->migrate',
            'target' => '',
            'user' => 2,
        );

        $this->depends = array('modTicket');
        $this->required_by = array();
        $this->conflict_with = array();

        $this->hidden = 0;
    }

    public function init($options = '')
    {
        global $langs, $conf;

        $sql = array();
        $sql[] = 'DELETE FROM '.MAIN_DB_PREFIX."const WHERE name='MAIN_MODULE_LETSFIXTICKETS'";
        $sql[] = "INSERT INTO ".MAIN_DB_PREFIX."const(name,value,type,note,visible,entity) VALUES ('MAIN_MODULE_LETSFIXTICKETS','1','chaine','Letsfix Tickets module configuration',0,1)";
        $result = $this->_init($sql, $options);

        if ($result > 0) {
            if ($this->_load_tables('/letsfixtickets/sql/') <= 0) {
                $this->error = 'Unable to load Letsfix Tickets SQL files.';
                return 0;
            }

            require_once DOL_DOCUMENT_ROOT.'/custom/letsfixtickets/class/letsfixticketsextrafields.class.php';
            $extraFieldResult = LetsfixTicketsExtrafields::install($this->db);
            if ($extraFieldResult['result'] <= 0) {
                $this->error = 'Unable to install native Ticket extrafield '.$extraFieldResult['field'].': '.$extraFieldResult['error'];
                return 0;
            }
        }

        return $result;
    }

    public function remove($options = '')
    {
        $sql = array();
        return $this->_remove($sql, $options);
    }
}
