# 03 — Export and Migration Core

> Status: Green — local implementation complete (2026-12-30)
> Scope: offline parsing, normalization, batch, reconciliation, resume
> Staging required: no

## Objective

Implement the local source/migration core that consumes privacy-approved normalized exports without executing Dolibarr writes.

## In scope

- SupportCandy export JSON/CSV normalization.
- Catalog parsing: status, priority, category, custom fields.
- Entity parsing: customer, agent, ticket, thread, attachment.
- Stable source identity registry.
- Missing/invalid field reporting.
- Batch boundaries and resume offset handling.
- Dry-run reconciliation report.
- Dedupe and conflict detection.
- Attachment metadata validation without file transfer.

## TDD contract

- Reject missing source-system/source-entity/source-ID identity.
- Reject duplicate source identities with conflicting values.
- Normalize public/internal thread types deterministically.
- Preserve source IDs and audit fields.
- Produce create/update/skip/fail counts.
- Return no writes in dry-run mode.
- Resume from an approved offset without duplicate dedupe decisions.

## Evidence

- PHPUnit test report.
- JSON fixture snapshots.
- Reconciliation report fixture.
- Evidence: `TDD/evidence/spec_03/phpunit.log`, `TDD/evidence/spec_03/phpunit.xml`.

## External dependency

None for core parsing and simulation. Real source export, file transfer, and Dolibarr persistence remain external gates.
