# Phase 9 Definition — Dolibarr REST/API Integration

> Scope line: Letsfix-first Dolibarr module integration.
> Status: Approved for TDD drafting (2026-12-30).

## Objective

Expose the approved Letsfix operations through Dolibarr-compatible REST/API mechanisms with stable authorization and idempotency behavior.

## In scope

- Dolibarr REST API route registration or integration strategy.
- `letsfixtickets` route catalog.
- Authentication and permission enforcement.
- Ticket list/detail/create/update/thread/attachment/status operations.
- Idempotency key replay and `409` conflict behavior.
- Stable JSON/error/pagination contracts.

## Out of scope

- Migration bulk execution UI/API.
- WordPress production portal integration.
- Production cutover.
- Final release packaging.

## Inputs

- Phase 3 API contract foundation.
- Native Dolibarr Ticket API/permission behavior.
- Phase 8 operational UI boundaries.

## Deliverables

- Approved phase definition.
- `TDD/TDD_F9.md`.
- Route and permission catalog.
- Request/response snapshots.
- API replay/conflict/authorization evidence.

## Definition of done

1. Every write route requires or validates the approved idempotency contract.
2. Unauthorized and forbidden actors receive deterministic errors.
3. Customer responses exclude internal notes.
4. Pagination and filtering use a stable response shape.
5. Route behavior is compatible with the staging Dolibarr version baseline.

## Exit gate

- [x] Route catalog approved.
- [x] Authentication and permission model approved.
- [x] Idempotency contract approved.
- [x] Error contract approved.
- [x] Authorization granted to draft `TDD_F9.md`.
