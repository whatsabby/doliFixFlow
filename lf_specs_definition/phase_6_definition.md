# Phase 6 Definition — Dolibarr Module Skeleton and Lifecycle

> Scope line: Letsfix-first Dolibarr module integration.
> Status: Approved for TDD drafting (2026-12-30).

## Objective

Create the minimum external Dolibarr module skeleton, descriptor, lifecycle behavior, and package layout for `letsfixtickets` without implementing ticket business screens.

## In scope

- `modLetsfixTickets.class.php` descriptor.
- `htdocs/custom/letsfixtickets/` directory layout.
- Module activation/deactivation, setup link, version metadata, and menu/rights placeholders.
- `init()` and lifecycle idempotency contract.
- SQL loading declaration and baseline table strategy.
- Dolibarr 20.0.2 compatibility baseline.
- 24.x compatibility review where no core conflict exists.

## Out of scope

- Ticket API routes.
- Migration execution.
- Operational UI beyond descriptor/setup linkage.
- Release ZIP creation.

## Inputs

- Official Dolibarr module-development guidance.
- Phase 0–5 TDD outputs approved.
- Native Dolibarr Ticket module remains enabled in staging.
- External module location is `htdocs/custom/letsfixtickets/`.

## Deliverables

- Approved phase definition.
- `TDD/TDD_F6.md`.
- Descriptor skeleton plan.
- Lifecycle and directory-layout validation tests.
- Phase evidence in `TDD/evidence/F6/`.

## Definition of done

1. Descriptor activates and deactivates in a Dolibarr staging instance.
2. Re-enable/reinstall does not duplicate module-owned state.
3. Missing native Ticket module blocks activation clearly.
4. Setup page is reachable when configured.
5. Directory and SQL layout follow Dolibarr conventions.

## Exit gate

- [x] Objective approved.
- [x] Scope approved.
- [x] Dolibarr layout approved.
- [x] Lifecycle and compatibility assumptions approved.
- [x] Authorization granted to draft `TDD_F6.md`.
