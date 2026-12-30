# Phase D Customer Fixture Setup

> Captured: 2026-12-30
> Environment: Dolibarr 20.0.2 staging
> Deployed module during observations: 0.6.7

## Fixture and observed scope

- Synthetic contact: `Synthetic Phase D Customer`, linked to staging third party Cliente 11.
- External user: rowid 6, login `synthetic.phasedcustomer`.
- An existing authenticated customer browser session was available; no password was requested or recorded.
- Native `/ticket/list.php` resolved to Cliente 11 and showed only `TS2612-0001`.
- `/ticket/card.php?id=1` rendered the matching ticket and its initial message. The private event body was not on this card view.
- The custom `/custom/letsfixtickets/ticket_list.php` returned Dolibarr's access-denied page for this account.
- `/ticket/card.php?id=2` rendered no ticket details. Since no second ticket was identified, this is not evidence of cross-customer denial.

## Confirmed privacy failure

- `/ticket/messaging.php?id=1` rendered the event body `PHASE D PRIVATE NOTE: synthetic internal-only marker; no customer data.` to the external user.
- Dolibarr 20.0's native `ticket/messaging.php` and `ticket/agenda.php` expose event timelines under their respective `ticketmessaging` and `ticketagenda` hook contexts. The observed message was intended as internal-only; the current native timeline did not mask it.
- Module 0.6.8 now registers a hook for both contexts and redirects external users to the already-authorized native ticket card.
- Local regression: 146 PHPUnit tests, 355 assertions, passing; PHP lint passes for the hook, descriptor, and regression test.
- Candidate `dist/staging/letsfixtickets-0.6.8.zip` contains the hook and descriptor; SHA-256: `33e3776e4833d0d1eef4a127b870388cefb02444539d6f644cb3106f77c1d8ce`.
- 0.6.8 was uploaded successfully and shown active after an explicit disable/re-enable cycle.
- `/ticket/messaging.php?id=1` redirected user 6 to `/ticket/card.php?id=1` and did not expose the private marker.
- `/ticket/agenda.php?id=1` redirected user 6 to `/ticket/card.php?id=1` and did not expose the private marker.
- `/custom/letsfixtickets/ticket_list.php` returned `Acceso denegado` to user 6; its Letsfix/native read-right assignment remains to be reviewed as an admin.
- Dolibarr required the explicit module disable/re-enable cycle to store the new hook contexts in `conf->hooks_modules`. The 0.6.8 ZIP upload alone was not sufficient.

## Remaining limits

- Re-test the two timeline routes on staging after installing 0.6.8.
- The customer fixture's effective Letsfix read right needs administrator review because the custom list is denied.
- No second known ticket exists for cross-customer direct-access validation.
- Technician/integration roles and their minimum permissions remain undefined; do not infer them from users 2–4.