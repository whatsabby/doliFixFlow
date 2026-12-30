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

$filter = GETPOST('filter', 'alpha');
$allowedFilters = array('all', 'unresolved', 'unassigned', 'mine', 'closed');
if (! in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$nativeTickets = new Ticket($db);
if (! empty($user->admin)) {
    $sql = 'SELECT rowid FROM '.MAIN_DB_PREFIX.'ticket';
    $sql .= ' WHERE entity IN ('.getEntity('ticket').')';
    $sql .= ' ORDER BY datec DESC LIMIT 100';
    $resql = $db->query($sql);
    $tickets = array();
    if ($resql) {
        while ($row = $db->fetch_object($resql)) {
            $ticket = new Ticket($db);
            if ($ticket->fetch((int) $row->rowid) > 0) {
                $tickets[] = $ticket;
            }
        }
        $db->free($resql);
        $ticketCount = count($tickets);
    } else {
        $ticketCount = -1;
        $nativeTickets->error = $db->lasterror();
    }
} else {
    $ticketCount = $nativeTickets->fetchAll($user, 'DESC', 't.datec', 100, 0, 0);
    $tickets = ($ticketCount > 0 && is_array($nativeTickets->lines)) ? $nativeTickets->lines : array();
}
$tickets = array_filter($tickets, static function ($ticket) use ($filter, $user) {
    if ($filter === 'unresolved') {
        return ! in_array((int) $ticket->status, array(Ticket::STATUS_CLOSED, Ticket::STATUS_CANCELED), true);
    }
    if ($filter === 'unassigned') {
        return (int) $ticket->fk_user_assign <= 0;
    }
    if ($filter === 'mine') {
        return (int) $ticket->fk_user_assign === (int) $user->id;
    }
    if ($filter === 'closed') {
        return in_array((int) $ticket->status, array(Ticket::STATUS_CLOSED, Ticket::STATUS_CANCELED), true);
    }

    return true;
});

llxHeader('', 'Letsfix Tickets');
print '<div class="fichecenter">';
print '<h2>Letsfix Tickets</h2>';
print '<form method="get"><select name="filter" class="flat">';
foreach ($allowedFilters as $allowedFilter) {
    print '<option value="'.$allowedFilter.'"'.($filter === $allowedFilter ? ' selected="selected"' : '').'>'.$allowedFilter.'</option>';
}
print '</select><input type="submit" class="button" value="Filter"></form>';
if ($ticketCount < 0) {
    print '<div class="error">'.dol_escape_htmltag((string) $nativeTickets->error).'</div>';
} elseif (empty($tickets)) {
    print '<p>No tickets found.</p>';
} else {
    print '<table class="liste centpercent">';
    print '<tr class="liste_titre"><th>Reference</th><th>Subject</th><th>Third party ID</th><th>Assigned user ID</th><th>Status</th></tr>';
    foreach ($tickets as $ticket) {
        print '<tr class="oddeven">';
        print '<td>'.$ticket->getNomUrl(1).'</td>';
        print '<td>'.dol_escape_htmltag((string) $ticket->subject).'</td>';
        print '<td>'.((int) $ticket->fk_soc > 0 ? (int) $ticket->fk_soc : '').'</td>';
        print '<td>'.((int) $ticket->fk_user_assign > 0 ? (int) $ticket->fk_user_assign : '').'</td>';
        print '<td>'.$ticket->getLibStatut(0).'</td>';
        print '</tr>';
    }
    print '</table>';
}
print '</div>';
llxFooter();
