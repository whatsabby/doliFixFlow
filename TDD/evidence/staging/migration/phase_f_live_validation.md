# Stage F - SupportCandy migration live validation

Date: 2026-12-31. Environment: `stg.core.letsfix.es` (staging only). Module candidate: 0.6.17
(SHA-256 `7925b6383a44dd066cc4e9d16dca227f4c321140331f0bd4155f445704be9115`).

## Source

`research/staging/supportcandy_tickets_export_2026-12-31.json` (schema 1.0, `anonymized: true`; customers and
agents use `*.example.invalid` identities). It holds 34 real (scrubbed) tickets plus `test_fixtures`
(3 exact duplicates of ticket 37, a pending ticket with null dates, an unknown-status ticket, an orphan reply,
a disallowed and an oversized attachment).

## Inventory / dry-run (`POST /letsfixtickets/import/supportcandy/dry-run`)

| Item | Detected | Planned | Notes |
| --- | --- | --- | --- |
| Tickets | 39 | 35 | 3 duplicates skipped, 1 unknown status rejected |
| Threads | 425 | 84 (64 internal) | 306 change-log events skipped, 34 used as ticket descriptions, 1 orphan rejected |
| Attachments | 29 | 27 | `.exe` and 15 MB file rejected |
| Customers | 40 | 27 used | |
| Agents | 5 | not imported | no Dolibarr user mapping (kept in `sc_agent_id`) |

Rejected: `synthetic-ticket-unknown-status-001` (unknown_status), `synthetic-thread-orphan-001` (orphan_parent),
`synthetic-attachment-disallowed` (disallowed_type), `synthetic-attachment-oversized` (oversized).
Warnings: pending synthetic ticket has no resolvable customer and no description (subject used).

Dry-run wrote nothing: ticket total 2 before and 2 after; reconciliation `would_create=35`, `blockers=0`.
(The first dry-run flagged category `ISSUE` as absent from the staging dictionary, so categories were mapped to
the existing native `OTHER` code in 0.6.16.)

## Run, resume, dedupe

| Step | Result |
| --- | --- |
| Run without `confirm_staging_run` | HTTP 400 (fail-closed) |
| Run offset 0 / limit 10 | created 10, failed 0 |
| "Resume" offset 5 / limit 10 (overlap) | created 5, skipped_existing 5 |
| Offset 15 / limit 100 | created 20 |
| Full re-run | created 0, skipped_existing 35 |

Totals after the first pass: tickets 35, threads 84, customers (thirdparties) 27, attachment metadata mappings 27;
ticket total 37 (35 + 2 pre-existing test tickets); re-run left it at 37.

A spot check found message timestamps were not applied (the id returned by `createTicketMessage` is not the
actioncomm id). Fixed in 0.6.17 (id looked up after insert), then `POST import/supportcandy/rollback`
(tickets 35, customers 27 removed) and the full import were repeated: created 35, threads 84, customers 27,
failed 0, re-run skipped 35 / created 0, ticket total stable at 37. Sample ticket `TS2612-0003`: status `closed`,
priority `HIGH`, created `2025-02-07T07:15:06Z`, thread dates preserved, internal flag preserved (3 internal + 1 reply).

## Relationships

Every planned thread/attachment has a planned parent ticket (orphans rejected); every imported ticket, thread,
customer and attachment has a row in `llx_letsfixtickets_mapping` (source `supportcandy`).

## Limits and decisions for the owner

- Export carries attachment metadata only, so no binary files were written; attachments are traceability mappings.
  `.mp4`/`.mov` were added to the migration allowlist (3 videos, under 10 MB).
- Agents are not mapped to Dolibarr users (no assignee set); ids are stored in the `sc_agent_id` extrafield.
- All categories collapse to `OTHER` until category dictionary entries are approved.
- Priorities: Bajo/Medio/Alto -> LOW/NORMAL/HIGH. Statuses mapped to module codes (see `LetsfixTicketsMigrationPlanner::STATUS_MAP`).
- `rollback` reports `mappings_deleted` inaccurately (counts 1); data removal itself was verified by totals.
- Temporary admin API key was created for the run and cleared afterwards; no credentials are stored in git.

## Final outcome summary (Stage F: PASSED)

Commit: `97ee649` on `feat/execution_plan_phaseF`. Local suite: 160 tests, 425 assertions, OK.

### Deliverables
- `class/letsfixticketsmigrationplanner.class.php`: pure-PHP validation/classification of the export (no DB access).
- `class/letsfixticketsmigrationrunner.class.php`: idempotent writer (per-ticket transaction, `llx_letsfixtickets_mapping`), dry-run reconciliation, rollback.
- REST routes in `api_letsfixtickets.class.php`: `POST import/supportcandy/dry-run`, `/run` (needs `confirm_staging_run=true`, staging host, `migrate` right), `/rollback` (needs `confirm_staging_rollback=true`).
- `LetsfixTicketsMapping::create` quoting fix for `date_created`.
- Tests: `tests/SupportCandyMigrationPlannerTest.php`, additions in `tests/DolibarrCompletionTest.php`.
- Package candidates 0.6.15 -> 0.6.17 (deployed: 0.6.17, SHA-256 `7925b6383a44dd066cc4e9d16dca227f4c321140331f0bd4155f445704be9115`).

### Exit gate
- [x] Dry-run performs zero writes (ticket total 2 -> 2).
- [x] Re-import creates no duplicates (35 skipped, total stable at 37).
- [x] Resume is deterministic (overlapping window: 5 created, 5 skipped; counts reconcile to 35).
- [x] Parent/child relationships complete (orphans rejected; all imported records mapped).
- [x] Attachment security and mapping: disallowed type and oversized rejected; allowed types mapped (metadata only).
- [x] Run mode fail-closed without confirmation (HTTP 400).

### Reconciliation totals (final import)
Tickets created 35 / failed 0; threads 84 (64 internal); thirdparties 27; attachment mappings 27;
re-run created 0 / skipped 35.

### Timeline notes
1. First dry-run flagged category `ISSUE` as missing from the staging dictionary -> categories mapped to `OTHER` (0.6.16).
2. First import wrote thread dates as import time; fixed in 0.6.17 by looking up the actioncomm id after insert.
3. Rollback route removed 35 tickets and 27 thirdparties, then the full import was repeated successfully.

### Open decisions for the owner
- Attachment binaries are not in the export (metadata mappings only); `.mp4`/`.mov` added to the migration allowlist.
- Agents not mapped to Dolibarr users (ids kept in `sc_agent_id`).
- Categories collapse to `OTHER` until dictionary entries are approved.
- `rollback` `mappings_deleted` count is inaccurate (cosmetic).
- The 35 imported tickets remain on staging.

### Next
Stage G (security and regression): internal-note leakage and customer masking on the imported data.
