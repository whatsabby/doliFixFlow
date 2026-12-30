<?php

$res = 0;
if (! $res && ! empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
    $res = @include $_SERVER['CONTEXT_DOCUMENT_ROOT'].'/main.inc.php';
}
if (! $res && file_exists('../../main.inc.php')) {
    $res = @include '../../main.inc.php';
}
if (! $res && file_exists('../../../main.inc.php')) {
    $res = @include '../../../main.inc.php';
}
if (! $res) {
    die('Include of main.inc.php fails');
}

require_once __DIR__.'/lib/letsfixtickets.lib.php';
letsfixRequireTicketReadAccess();
require_once DOL_DOCUMENT_ROOT.'/ticket/class/ticket.class.php';

$id = (int) GETPOST('id', 'int');
if ($id <= 0) {
    accessforbidden();
}

$ticket = new Ticket($db);
if ($ticket->fetch($id) <= 0) {
    accessforbidden();
}

if (empty($user->admin)) {
    restrictedArea($user, 'ticket', $ticket->id);
}

header('Location: '.DOL_URL_ROOT.'/ticket/card.php?id='.(int) $ticket->id);
exit;
