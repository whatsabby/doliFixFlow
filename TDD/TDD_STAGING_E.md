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

- [ ] Live route discovery — pre-deployment probe of `/api/index.php/letsfixtickets/tickets` returned Apache 404.
- [ ] Live authentication.
- [ ] Live read authorization.
- [ ] Live write replay.
- [ ] Live conflict behavior.
- [ ] Live pagination/error contracts.
- [ ] Live customer payload masking.

## Staging candidate

- Candidate: `dist/staging/letsfixtickets-0.6.9.zip`
- Candidate SHA-256: `de15e41b5b1b231ee1ff810e7d655e8f12f7be51b45ff3ce0d8866622976bd53`
- Change: descriptor declares custom REST API support and module version is `0.6.9`.
- Live redeployment and route re-probe remain required.

## Stop conditions

- Route discovery fails or requires undocumented deployment changes.
- Staging is not isolated.
- API credentials or tokens are exposed.
- Persistence is not native Ticket-backed.
- Customer/internal-note data is exposed.
