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

if (empty($user->admin) && ! $user->hasRight('letsfixtickets', 'migrate')) {
    accessforbidden();
}

llxHeader('', 'Letsfix Migration');
print '<div class="fichecenter">';
print '<p>SupportCandy migration is available only in approved staging mode.</p>';
print '<p>Use scripts/migrate_supportcandy.php with --mode=dry-run for read-only preview.</p>';
print '</div>';
llxFooter();
