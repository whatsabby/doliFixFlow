# Stage G — Regression evidence

## Local suite
`php vendor\bin\phpunit` → OK (160 tests, 425 assertions).

## Staging smoke (admin, 0.6.17)
- `GET statuses`, `priorities`, `categories`, `tickets` → 200.
- Ticket totals: all 38, closed 33, unresolved 5, unassigned 4.
- UI pages return 200 with no PHP fatal/parse/warning text: `ticket_list.php`, `admin/migration.php`, `admin/setup.php`, native `ticket/index.php`.

## Cleanup
Temporary API keys on users 5 and 6 cleared (correction 2027-01-02: they were not, see `../staging/security/live_checks_0.7.1.md`); browser session storage emptied. Test ticket id 73 (and its thread/attachment) remains on staging as fixture data.

# Residual risks (for owner assessment)

1. Attachment binaries from SupportCandy were not imported (metadata mappings only).
2. SupportCandy agents are not mapped to Dolibarr users.
3. All categories collapse to native `OTHER` (only category on staging).
4. Rollback report `mappings_deleted` over-reports (cosmetic).
5. Staging guard relies on `HTTP_HOST` starting with `stg.`.
6. Migration attachment allowlist (adds mp4/mov) differs from the API allowlist.
7. 35 imported tickets and fixture tickets remain on staging.
8. Staff (admin) responses include restricted fields such as `ip_address` by design.
