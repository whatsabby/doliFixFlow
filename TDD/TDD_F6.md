# TDD_F6 — Dolibarr Module Skeleton and Lifecycle

> Phase: 6
> Track: Letsfix-first external Dolibarr module
> Status: Green — implementation complete (2026-12-30)
> Source: `lf_specs_definition/phase_6_definition.md`

## 1) Test objective

Validate that `letsfixtickets` has a conforming descriptor and deterministic lifecycle behavior inside Dolibarr.

## 2) Scope under test

- Descriptor discovery and activation.
- Native Ticket dependency guard.
- Directory/layout and setup-link declarations.
- Lifecycle idempotency.
- 20.0.2 compatibility and 24.x assumptions.

## 3) Out of scope

- Ticket operations and REST routes.
- Migration execution.
- Production artifact packaging.

## 4) Assumptions

- Phase 6 definition is approved.
- Module is external under `htdocs/custom/letsfixtickets/`.
- Native Ticket module is enabled in staging.
- Dolibarr 20.0.2 is the baseline runtime.

## 5) Fixtures

- `fixture_dolibarr_20_clean`.
- `fixture_ticket_module_enabled`.
- `fixture_ticket_module_disabled`.
- `fixture_module_install_clean`.
- `fixture_module_reinstall_cycle`.
- `fixture_module_partial_state`.

## 6) Given/When/Then matrix

1. Given a clean staging install and module descriptor, when the module list is loaded, then `letsfixtickets` is discovered.
2. Given native Ticket disabled, when activation is attempted, then activation fails without partial writes.
3. Given native Ticket enabled, when activation runs twice, then module state is equivalent to one activation.
4. Given successful activation, when disable runs twice, then the second disable is a harmless no-op.
5. Given the setup page URL, when the setup action is opened, then the page loads with module permissions.
6. Given interrupted activation, when activation is retried, then partial state is recovered or left unchanged with actionable errors.

## 7) Negative and edge cases

- Missing descriptor class.
- Wrong module number or conflicting descriptor metadata.
- Missing SQL directory declarations.
- Production-like environment during destructive lifecycle action.
- Incomplete module state.

## 8) Green criteria

- Descriptor activates/deactivates deterministically.
- Native Ticket dependency is enforced.
- No duplicate lifecycle state.
- Setup route resolves.
- 20.0.2 evidence is complete.

## 9) Coverage target

- 100% lifecycle entry/exit paths.
- 100% positive/negative dependency checks.
- All negative cases executed once.

## 10) Risks covered/not covered

Covered: module discovery, dependency failure, lifecycle duplication, partial state. Not covered: real screens and migration execution.

## 11) Evidence required

- Module-list screenshots or logs.
- Activation/deactivation/reinstall logs.
- Descriptor validation report.
- 20.0.2 compatibility report.

## 12) Execution order

1. Red tests for descriptor discovery and dependency guard.
2. Implement minimum descriptor/lifecycle behavior.
3. Red tests for repeated activation and setup route.
4. Implement lifecycle/setup behavior.
5. Refactor and rerun full suite.
6. Capture evidence and close gate.

## 13) Entry/exit gates

### Entry gate

- [x] `lf_specs_definition/phase_6_definition.md` approved.
- [x] Scope and assumptions confirmed.

### Exit gate

- [x] All green criteria satisfied at unit-test level.
- [x] Evidence set complete at `TDD/evidence/F6/`.
- Staging activation must be revalidated in a live Dolibarr 20.0.2 instance.
- Approval to move to Phase 7 TDD drafting.
