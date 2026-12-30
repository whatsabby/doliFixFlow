# TDD_F9 — Dolibarr REST/API Integration

> Phase: 9
> Track: Letsfix-first Dolibarr API integration
> Status: Draft for review
> Source: `lf_specs_definition/phase_9_definition.md`

## 1) Test objective

Validate Dolibarr-integrated REST/API operations, authorization, payload isolation, pagination, and idempotency.

## 2) Scope under test

- Route registration and authentication.
- Ticket CRUD/thread/status/assignment/attachment operations.
- Idempotency replay/conflict behavior.
- `403`/`409`/validation/error contracts.
- Internal-note masking.

## 3) Out of scope

- SupportCandy migration execution.
- WordPress production portal.
- Release ZIP creation.

## 4) Assumptions

- Phase 8 UI permissions are green.
- Dolibarr authentication context is available.
- Route slug remains parameterizable and current value is `letsfixtickets`.

## 5) Fixtures

- `fixture_api_customer`.
- `fixture_api_technician`.
- `fixture_api_admin`.
- `fixture_api_integration`.
- `fixture_api_same_payload_retry`.
- `fixture_api_conflict_payload`.
- `fixture_api_paginated_list`.

## 6) Given/When/Then matrix

1. Given valid authenticated write payload and key, when retried identically, then no duplicate write occurs.
2. Given reused key and different payload, when retried, then `409` is returned.
3. Given unauthorized actor, when protected route is called, then `403` is returned.
4. Given customer request, when response is built, then internal notes are excluded.
5. Given paginated list request, when filters vary, then response shape remains stable.
6. Given invalid input, when validation runs, then error structure is consistent.
7. Given key reuse across operations, when processed, then conflict is deterministic.

## 7) Negative and edge cases

- Missing/expired/malformed idempotency key.
- Key reuse across paths.
- Partial payload drift.
- Concurrent replay.
- Pagination overflow and invalid offsets.

## 8) Green criteria

- All approved routes authenticate and authorize.
- No duplicate writes under replay.
- Payload conflicts use `409`.
- Customer data exposure remains zero.
- Contract snapshots are stable.

## 9) Coverage target

- 100% critical route authorization paths.
- 100% write idempotency rules.
- All edge cases executed once.

## 10) Risks covered/not covered

Covered: API replay, conflicts, authorization, masking, contracts. Not covered: migration execution and load hardening.

## 11) Evidence required

- Request/response snapshots.
- Replay logs and duplicate counts.
- Permission denial report.
- JUnit and HTTP contract evidence.

## 12) Execution order

1. Red route/auth/validation tests.
2. Implement minimum route layer.
3. Red replay/conflict tests.
4. Implement ledger integration.
5. Red masking/list contract tests.
6. Implement payload/filter behavior.
7. Refactor and rerun.

## 13) Entry/exit gates

Entry: Phase 8 green. Exit: route/API evidence complete.
