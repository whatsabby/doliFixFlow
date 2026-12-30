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

restrictedArea($user, 'letsfixtickets', 0, '', 'read');

$filter = GETPOST('filter', 'alpha');
$allowedFilters = array('all', 'unresolved', 'unassigned', 'mine', 'closed');
if (! in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

llxHeader('', 'Letsfix Tickets');
print '<div class="fichecenter">';
print '<h2>Letsfix Tickets</h2>';
print '<form method="get"><select name="filter" class="flat">';
foreach ($allowedFilters as $allowedFilter) {
    print '<option value="'.$allowedFilter.'"'.($filter === $allowedFilter ? ' selected="selected"' : '').'>'.$allowedFilter.'</option>';
}
print '</select><input type="submit" class="button" value="Filter"></form>';
print '<p>Native Dolibarr Ticket list integration is pending.</p>';
print '</div>';
llxFooter();
