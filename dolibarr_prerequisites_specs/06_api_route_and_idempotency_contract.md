# 06 — API Route and Idempotency Contract

> Status: Green — local implementation complete (2026-12-30)
> Scope: framework-neutral REST contract and replay logic
> Staging required: no

## Objective

Implement and test the route catalog, authorization hooks, response shapes, validation, and idempotency contract independently of a live Dolibarr HTTP server.

## In scope

- Parameterized module slug.
- Ticket list/detail/write/thread/status/attachment routes.
- Import dry-run/run route contracts.
- `400`, `403`, `409` policy errors.
- Stable pagination and JSON shape.
- Durable-persistence interface, with an in-memory test adapter.
- Same-key/same-payload replay and conflict detection.

## TDD contract

- Missing idempotency key is rejected on write routes.
- Same key and payload returns the recorded response.
- Same key and different payload returns `409` without side effects.
- Key reuse across routes or operations is rejected.
- Customer payload excludes internal notes.
- Pagination values validate before processing.

## Evidence

- Route catalog snapshot.
- Request/response fixtures.
- Replay/conflict test report.
- JUnit/XML and console logs: `TDD/evidence/spec_06/phpunit.log`, `TDD/evidence/spec_06/phpunit.xml`.

## External dependency

No live HTTP route is required. Dolibarr authentication and database-backed persistence remain staging gates.
