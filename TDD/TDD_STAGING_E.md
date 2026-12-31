# TDD_STAGING_E - Live REST/API Validation

> Phase: Staging E
> Branch: `feat/execution_plan_phaseE`
> Status: In progress
> Source: `lf_specs_definition/staging_stage_e_definition.md`

## Objective

Validate the live Letsfix REST/API surface against the Phase 9 unit contract without relaxing authentication or persistence controls.

## Given/When/Then

1. Given the enabled staging module, when Dolibarr API discovery runs, then `letsfixtickets` routes are registered.
2. Given an authenticated actor with read rights, when `/letsfixtickets/tickets` is requested, then stable pagination JSON is returned.
3. Given an actor without read rights, when a protected read route is requested, then `403` is returned.
4. Given a write payload and idempotency key, when replayed unchanged, then the same logical result is returned.
5. Given the same key with changed payload or route, when replayed, then `409` is returned.
6. Given an invalid or missing idempotency key, when a write is attempted, then `400` is returned.
7. Given a customer actor, when ticket payloads are returned, then internal notes and restricted fields are absent.

## Current evidence

- [x] Live route discovery — `/htdocs/api/index.php/letsfixtickets/tickets` registered with 0.6.12.
- [x] Live authentication — unauthenticated call returns 401.
- [x] Live read authorization — admin 200; customer scoped to own tickets; customer writes 403.
- [x] Live write replay — same key + payload returns identical stored response, no duplicate ticket.
- [x] Live conflict behavior — same key with different payload or route returns 409.
- [x] Live pagination/error contracts — 400 for limit=0, offset<0, bad filter, missing key, bad status, disallowed attachment.
- [x] Live customer payload masking — internal thread and internal_notes absent for customer.

## Staging candidate

- Candidate: `dist/staging/letsfixtickets-0.6.14.zip`
- Candidate SHA-256: `ccf0f3085002df225838100792e7118b132403e5f7adfbe7f8845e7910e55614`
- Change: API class renamed to `Letsfixtickets` and protected; package builder emits forward-slash ZIP entries.
- Blocker: the API class is still a stub without native Ticket persistence, idempotency storage or masking.

## Stop conditions

- Route discovery fails or requires undocumented deployment changes.
- Staging is not isolated.
- API credentials or tokens are exposed.
- Persistence is not native Ticket-backed.
- Customer/internal-note data is exposed.
