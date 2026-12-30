# TDD_STAGING_B — Module Deployment and Lifecycle

> Phase: Staging B
> Track: Letsfix-first live staging lifecycle
> Status: Stage B observations used 0.6.2; current staging module is 0.6.6 after follow-up fixes. Residual Stage B fixtures remain.
> Source: `lf_specs_definition/staging_stage_b_definition.md`

## 1) Test objective

Verify external-module discovery and lifecycle behavior in Dolibarr staging without activating or modifying the module before approval.

## 2) Scope under test

- External-module layout.
- Descriptor discovery.
- Native Ticket dependency guard.
- Activation/deactivation/reinstall.
- Setup page.
- Mapping SQL lifecycle.

## 3) Out of scope

- API routes.
- Ticket business workflows.
- SupportCandy migration.
- Package publication.

## 4) Fixtures

- `fixture_module_absent`.
- `fixture_native_ticket_enabled`.
- `fixture_module_source_frozen`.
- `fixture_lifecycle_activation`.
- `fixture_lifecycle_reinstall`.
- `fixture_mapping_table_snapshot`.

## 5) Given/When/Then matrix

1. Given Letsfix absent, when module list is inspected, then no Letsfix module is falsely reported.
2. Given module source frozen, when deployment is approved, then descriptor discovery is verified read-only.
3. Given native Ticket disabled, when activation is attempted, then activation is blocked.
4. Given native Ticket enabled, when activation runs twice, then no duplicate state is created.
5. Given setup page, when opened, then configuration values load under module permissions.
6. Given activate/reinstall, when mapping SQL runs, then no existing mapping data is lost.

## 6) Negative and edge cases

- Missing descriptor.
- Native Ticket disabled.
- Interrupted activation.
- Repeated reinstall.
- Mapping table pre-existing with representative data.

## 7) Green criteria

- Descriptor discovered after approved deployment.
- Dependency guard passes/blocks correctly.
- Lifecycle outcomes deterministic.
- Mapping table lifecycle preserved.
- Setup page reachable.

## 8) Evidence required

- Pre-deployment module inventory.
- Descriptor discovery report.
- Activation/deactivation/reinstall logs.
- SQL snapshots.
- Setup screenshot or redacted log.

## 9) Entry/exit gates

### Entry gate

- [x] Stage A baseline recorded.
- [x] Deployment access approved for the staging candidate.
- [x] 0.6.2 staging candidate hash recorded: `2bc05b83d85bbdd464fb3341cc5cf50f54a083e3dd8b088b64538f8819086659`.

### Exit gate

- [x] Source package `letsfixtickets-0.6.2.zip` uploaded in staging.
- [x] Setup URL resolves and confirms disabled-module state.
- [x] Descriptor discovered in module list as Letsfix Tickets 0.6.2.
- [ ] Lifecycle green (activation/deactivation/reactivation passed; full reinstall and absent-Ticket fixture remain untested).
- [ ] SQL lifecycle green (table created and survived reactivation; preservation of representative mapping data remains untested).
- [ ] Setup page green (route is reachable, but configuration remains a scaffold).

Final staging candidate SHA-256: `2bc05b83d85bbdd464fb3341cc5cf50f54a083e3dd8b088b64538f8819086659`. The final activation completed without the earlier false Ticket dependency warning.
