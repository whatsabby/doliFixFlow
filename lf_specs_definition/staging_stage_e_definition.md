# Staging Stage E Definition - Live REST/API

> Status: In progress on `feat/execution_plan_phaseE`.
> Runtime baseline: Dolibarr 20.0.2 staging.

## Objective

Discover and validate the Letsfix REST/API routes, authentication, permissions, idempotency behavior, pagination, error contracts, and internal-note masking in staging.

## In scope

- Dolibarr API route registration and discovery.
- Authentication and role/permission enforcement.
- Ticket list/detail/thread/status/attachment operations.
- Idempotency replay and `409` conflict behavior.
- `400`, `403`, `404`, and `409` response contracts.
- Customer payload isolation.

## Safety and fixtures

- Staging only; do not use production credentials or data.
- No passwords or API tokens may be stored in source or evidence.
- Synthetic fixtures only.
- A write is permitted only after the approved staging API actor and idempotency contract are confirmed.

## Exit gate

- [ ] Live routes authenticate and authorize.
- [ ] Route discovery succeeds.
- [ ] Write replay is durable and duplicate-safe.
- [ ] `400`, `403`, and `409` behavior is deterministic.
- [ ] Customer payloads remain isolated.
