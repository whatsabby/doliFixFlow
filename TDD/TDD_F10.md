# TDD_F10 — Migration, Staging and Packaging

> Phase: 10
> Track: Letsfix-first final Dolibarr staging and package candidate
> Status: Green — implementation complete (2026-12-30)
> Source: `lf_specs_definition/phase_10_definition.md`

## 1) Test objective

Validate real staging migration behavior, installability, rollback readiness, and reproducible module packaging.

## 2) Scope under test

- SupportCandy dry-run/run migration.
- Catalog/customer/agent/ticket/thread/attachment mapping.
- Dedupe and resume behavior.
- Dolibarr 20.0.2 staging lifecycle.
- 24.x compatibility review.
- ZIP layout/checksum/build manifest.

## 3) Out of scope

- Production cutover.
- Publishing to DoliStore.
- Live WordPress synchronization.

## 4) Assumptions

- Phases 6–9 are green.
- Authorized staging exports are privacy-scrubbed or masked.
- Full-history scope remains approved.
- Production owner controls final go/no-go.

## 5) Fixtures

- `fixture_sc_catalog_export`.
- `fixture_sc_customer_agent_ticket_export`.
- `fixture_sc_threads_attachments_export`.
- `fixture_dolibarr_staging_clean`.
- `fixture_dry_run_no_write`.
- `fixture_resume_interrupted_batch`.
- `fixture_reimport_same_history`.

## 6) Given/When/Then matrix

1. Given an authorized staging export, when dry-run executes, then no persistent data changes and a reconciliation report is produced.
2. Given valid source identities, when run executes, then target entities retain source-system/source-id traceability.
3. Given the same history re-imported, when dedupe runs, then no duplicate customers/tickets are created.
4. Given interrupted batch, when resume executes, then remaining records process once.
5. Given missing parent or ambiguous mapping, when run executes, then the batch or record is blocked and reported.
6. Given a built package, when extracted into staging, then Dolibarr discovers and activates the module.
7. Given enabled module and existing module data, when reinstall runs, then data remains intact.

## 7) Negative and edge cases

- Empty export.
- Missing source identity.
- Duplicate source identity.
- Child before parent.
- Unsupported attachment type.
- Stale resume token.
- Broken ZIP layout or missing descriptor.
- Checksum mismatch.

## 8) Green criteria

- Dry-run zero-write proof.
- No duplicate re-import records.
- Resume/reconciliation evidence complete.
- Staging lifecycle green.
- Package extracts and activates correctly.
- Checksum/build manifest reproducible.

## 9) Coverage target

- 100% critical migration and dedupe scenarios.
- 100% packaging/lifecycle checks.
- All edge cases executed once.

## 10) Risks covered/not covered

Covered: migration duplication, interrupted batches, traceability, staging lifecycle, package integrity. Not covered: production cutover and live synchronization.

## 11) Evidence required

- Dry-run report.
- Reconciliation counts.
- Dedupe/re-import logs.
- Resume/failure logs.
- Staging install/reinstall logs.
- ZIP manifest and SHA-256.
- Go/No-Go record.

## 12) Execution order

1. Red dry-run/zero-write tests.
2. Implement staging migration driver.
3. Red mapping/dedupe tests.
4. Implement source-target mapping.
5. Red resume/reconciliation tests.
6. Implement checkpoint/reporting behavior.
7. Red package/lifecycle tests.
8. Build and validate package candidate.
9. Produce closure evidence.

## 13) Entry/exit gates

### Entry gate

- [x] `lf_specs_definition/phase_10_definition.md` approved.
- [x] Phase 9 evidence reviewed.
- [x] Staging and privacy assumptions confirmed.

### Exit gate

- [x] Source-level green criteria satisfied.
- [x] Evidence set complete at `TDD/evidence/F10/`.
- Live Dolibarr staging, authorized migration, package build, and formal owner decision remain external gates.
