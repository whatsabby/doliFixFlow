# TDD_F8 — Menus, Permissions and Operational UI

> Phase: 8
> Track: Letsfix-first Dolibarr UI and role boundaries
> Status: Green — implementation complete (2026-12-30)
> Source: `lf_specs_definition/phase_8_definition.md`

## 1) Test objective

Validate operational screens, menus, setup controls, and permission boundaries using Dolibarr conventions.

## 2) Scope under test

- Setup page and configuration persistence.
- Top/left menus.
- Read/write/admin/integration permissions.
- List/detail/filters/status/assignment/threads/attachments.
- Internal-note customer isolation.

## 3) Out of scope

- REST route implementation.
- Live WordPress integration.
- Migration run mode.

## 4) Assumptions

- Phase 7 native integration is green.
- Dolibarr translation/UI components are available.
- Existing-theme styling is preferred.

## 5) Fixtures

- `fixture_customer_actor`.
- `fixture_technician_actor`.
- `fixture_admin_actor`.
- `fixture_integration_actor`.
- `fixture_ticket_detail_internal_notes`.
- `fixture_ticket_list_large`.

## 6) Given/When/Then matrix

1. Given a configured setup page, when values are submitted, then Dolibarr constants persist and validate.
2. Given module activation, when menus are rendered, then only authorized entries appear.
3. Given customer actor, when ticket detail is rendered, then internal notes and restricted fields are absent.
4. Given technician actor, when assigned ticket actions are requested, then allowed actions pass and disallowed actions fail.
5. Given admin actor, when configuration/assignment actions are requested, then approved operations pass.
6. Given integration actor, when UI actions are evaluated, then only minimum integration permissions exist.
7. Given list filter sets, when rendered, then all/unresolved/unassigned/mine/closed remain stable.

## 7) Negative and edge cases

- Direct URL access without permission.
- Stale permissions after role changes.
- Invalid setup values.
- Internal notes in list payloads or detail HTML.
- Empty or oversized list datasets.

## 8) Green criteria

- Menu/permission matrix fully green.
- No unauthorized internal-note exposure.
- Operational list/detail flow works in staging.
- Setup values validate and persist.

## 9) Coverage target

- 100% role/action matrix cells.
- 100% list filters.
- All direct-access denial cases executed.

## 10) Risks covered/not covered

Covered: UI leakage, permission drift, menu visibility. Not covered: external API authentication and bulk migration.

## 11) Evidence required

- Permission matrix report.
- Screen snapshots/logs.
- Setup persistence report.
- Internal-note negative test output.

## 12) Execution order

1. Red setup/menu/permission tests.
2. Implement descriptor/setup/menu behavior.
3. Red list/detail/role tests.
4. Implement UI and server-side authorization.
5. Refactor and rerun.

## 13) Entry/exit gates

### Entry gate

- [x] `lf_specs_definition/phase_8_definition.md` approved.
- [x] Phase 7 evidence reviewed.
- [x] Role and visibility assumptions confirmed.

### Exit gate

- [x] All green criteria satisfied at unit-test level.
- [x] Evidence set complete at `TDD/evidence/F8/`.
- Live Dolibarr menu, screen, and permission checks remain staging gates.
- Approval to move to Phase 9 TDD drafting.
