<?php

class ActionsLetsfixTickets
{
    public function doActions($parameters, &$object, &$action, $hookmanager)
    {
        global $user;

        if (empty($user->socid) || empty($object->id)) {
            return 0;
        }

        header('Location: '.DOL_URL_ROOT.'/ticket/card.php?id='.(int) $object->id);
        exit;
    }
}
