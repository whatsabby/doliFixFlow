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

restrictedArea($user, 'letsfixtickets', 0, '');

llxHeader('', 'Letsfix Tickets Setup');
print '<div class="fichecenter">';
print '<p>Letsfix Tickets module setup scaffold.</p>';
print '</div>';
llxFooter();
