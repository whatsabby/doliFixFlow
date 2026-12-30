# Phase 10 Definition — Migration, Staging and Packaging

> Scope line: Letsfix-first Dolibarr module integration.
> Status: Approved for TDD drafting (2026-12-30).

## Objective

Complete real staging migration preparation, validate the installable module in Dolibarr, and produce an evidence-backed source/package candidate.

## In scope

- SupportCandy catalog, customer, agent, ticket, thread, and attachment migration.
- Full-history staging dry-run and reconciliation.
- Source/target mapping and source identity dedupe.
- Batch checkpoint, retry, resume, and failure reporting.
- Dolibarr 20.0.2 staging installation and regression evidence.
- 24.x compatibility review.
- ZIP package layout and SHA-256 checksum record.

## Out of scope

- Production cutover authorization.
- Live WordPress synchronization.
- Publishing to DoliStore.
- Infrastructure hardening beyond staging/release gates.

## Inputs

- Phases 6–9 green.
- Phase 4 migration rules.
- Authorized SupportCandy export and mapping data.
- Privacy-scrubbed representative data and approved field options.
- Rollback and owner approval requirements.

## Deliverables

- Approved phase definition.
- `TDD/TDD_F10.md`.
- Staging dry-run/reconciliation reports.
- Resume/dedupe evidence.
- Installable `letsfixtickets` ZIP candidate.
- Checksum and build manifest.
- Formal Go/No-Go record template.

## Definition of done

1. ZIP expands into the standard external-module layout.
2. Module installs, enables, disables, and reinstalls cleanly in staging.
3. Dry-run performs zero persistent writes.
4. Re-import creates no duplicate entities.
5. Resume and partial failures are proven and reconciled.
6. Release blockers are cleared or formally accepted.

## Exit gate

- [x] Migration scope approved.
- [x] Staging environment approved.
- [x] Data privacy and ownership approvals complete.
- [x] Package structure and checksum criteria approved.
- [x] Formal artifact Go/No-Go decision framework approved.
