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

$id = (int) GETPOST('id', 'int');
llxHeader('', 'Letsfix Ticket');
print '<div class="fichecenter">';
print '<h2>Letsfix Ticket #'.dol_escape_htmltag((string) $id).'</h2>';
print '<p>Native Dolibarr Ticket detail integration is pending.</p>';
print '</div>';
llxFooter();
