# TDD_STAGING_F - SupportCandy Migration Validation

> Phase: Staging F
> Branch: `feat/execution_plan_phaseF`
> Status: Passed on staging 0.6.17 (see evidence/staging/migration/phase_f_live_validation.md)
> Source: `lf_specs_definition/staging_stage_f_definition.md`

## Objective

Verify migration discovery, dry-run, reconciliation, dedupe, resume, relationships, and attachment handling before any staging write mode is enabled.

## Given/When/Then

1. Given an authorized export, when its identities are inventoried, then catalog/customer/agent/ticket/thread/attachment identities are complete.
2. Given an approved staging export, when dry-run runs, then no database writes occur.
3. Given a synthetic migration batch, when re-imported unchanged, then no duplicate target records are created.
4. Given an interrupted batch, when resumed at its offset, then skipped and created counts reconcile deterministically.
5. Given parent/child records, when migrated, then all relationships resolve.
6. Given attachment metadata, when mapped, then MIME, size, and path checks pass.
7. Given run mode, when staging approval is absent, then execution remains fail-closed.

## Current evidence

- [x] Authorized staging export inventory.
- [x] Dry-run reconciliation.
- [x] Re-import dedupe.
- [x] Interrupt/resume.
- [x] Parent/child relationship reconciliation.
- [x] Attachment security approval.
- [x] Unit migration/dry-run/dedupe/resume behavior is green.

## Stop conditions

- Export authorization or privacy approval is missing.
- Mapping identities are ambiguous or conflicting.
- Dry-run writes persistently.
- Re-import creates duplicates.
- Attachment ownership/path/MIME cannot be approved.
- Run mode lacks explicit owner approval.
