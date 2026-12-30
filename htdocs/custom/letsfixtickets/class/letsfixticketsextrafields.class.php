<?php

class LetsfixTicketsExtrafields
{
    public static function definitions()
    {
        return array(
            array('device_type', 'Device type', 'varchar', 64, 1000),
            array('device_brand', 'Device brand', 'varchar', 100, 1010),
            array('device_model', 'Device model', 'varchar', 100, 1020),
            array('reception_visual_inspection', 'Reception visual inspection', 'text', 0, 1030),
            array('sc_ticket_id', 'SupportCandy ticket ID', 'varchar', 128, 1040),
            array('sc_customer_id', 'SupportCandy customer ID', 'varchar', 128, 1050),
            array('sc_agent_id', 'SupportCandy agent ID', 'varchar', 128, 1060),
            array('sc_attachment_id', 'SupportCandy attachment ID', 'varchar', 128, 1070),
            array('ticket_origin', 'Ticket origin', 'varchar', 64, 1080),
        );
    }

    public static function install($db)
    {
        require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';

        $extraFields = new ExtraFields($db);
        foreach (self::definitions() as $definition) {
            $result = $extraFields->addExtraField(
                $definition[0],
                $definition[1],
                $definition[2],
                $definition[4],
                $definition[3],
                'ticket',
                0,
                0,
                '',
                '',
                0,
                '$user->rights->ticket->manage',
                '3'
            );

            if ($result <= 0) {
                return array('result' => -1, 'error' => $extraFields->error, 'field' => $definition[0]);
            }
        }

        return array('result' => 1, 'error' => '', 'field' => '');
    }
}