<?php

function letsfixRequireTicketReadAccess()
{
    global $user;

    if (empty($user->admin)) {
        restrictedArea($user, 'letsfixtickets', 0, '', 'read');
        restrictedArea($user, 'ticket');
    }
}