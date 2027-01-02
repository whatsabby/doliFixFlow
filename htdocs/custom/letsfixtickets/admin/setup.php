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

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

if (empty($user->admin) && ! $user->hasRight('letsfixtickets', 'admin')) {
    accessforbidden();
}

llxHeader('', 'Letsfix Tickets Setup');

$action = isset($_POST['action']) ? $_POST['action'] : '';
if ($action === 'save_staging_hosts' && method_exists($db, 'escape')) {
    // The CSRF token of this POST is already checked by main.inc.php.
    $hosts = isset($_POST['LETSFIXTICKETS_STAGING_HOSTS']) ? trim((string) $_POST['LETSFIXTICKETS_STAGING_HOSTS']) : '';
    if (dolibarr_set_const($db, 'LETSFIXTICKETS_STAGING_HOSTS', $hosts, 'chaine', 0, '', $conf->entity) > 0) {
        setEventMessages('Staging host allowlist saved.', null, 'mesgs');
    } else {
        $errors = 'Unable to save the staging host allowlist.';
    }
}

$configuredHosts = isset($conf->global->LETSFIXTICKETS_STAGING_HOSTS) ? $conf->global->LETSFIXTICKETS_STAGING_HOSTS : '';
print '<div class="fichecenter">';
if (! empty($errors)) {
    print '<div class="error">'.$errors.'</div>';
}
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="save_staging_hosts">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td colspan="2">Migration staging guard</td></tr>';
print '<tr><td class="titlefield">Approved staging hostnames</td><td>';
print '<input type="text" name="LETSFIXTICKETS_STAGING_HOSTS" class="minwidth500" value="'.dol_escape_htmltag((string) $configuredHosts).'">';
print '<div class="opacitymedium">Comma-separated hostnames, for example: stg.core.example.test, staging.example.test</div>';
print '</td></tr>';
print '</table>';
print '<div class="center"><input type="submit" class="button" value="'.dol_escape_htmltag('Save').'"></div>';
print '</form>';
print '</div>';
llxFooter();
