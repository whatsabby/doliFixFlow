# TDD_STAGING_A — Environment and Baseline

> Phase: Staging A
> Track: Letsfix-first live staging validation
> Status: Partial live evidence — role and isolation confirmation pending (2026-12-30)
> Source: `lf_specs_definition/staging_stage_a_definition.md`

## 1) Test objective

Verify that the live staging environment is identifiable, isolated, and capable of supporting a native Ticket baseline before module deployment.

## 2) Scope under test

- Staging URL and HTTP reachability.
- Dolibarr/PHP/database/document-root inventory.
- Native Ticket module state.
- Staging/production isolation.
- Customer, technician, admin, and integration test roles.
- Baseline evidence completeness.

## 3) Out of scope

- Module activation or SQL changes.
- SupportCandy export or migration.
- UI/API behavior testing.
- Production operations or package creation.

## 4) Assumptions

- User credentials are supplied directly to the protected environment and not stored in source or evidence files.
- Staging database and document roots are separate from production.
- Native Dolibarr Ticket module is enabled or can be enabled safely.

## 5) Fixtures

- `fixture_staging_reachable`.
- `fixture_dolibarr_20_0_2`.
- `fixture_native_ticket_enabled`.
- `fixture_staging_database_isolated`.
- `fixture_customer_role`.
- `fixture_technician_role`.
- `fixture_admin_role`.
- `fixture_integration_role`.

## 6) Given/When/Then matrix

1. Given the staging URL, when an authenticated inventory request runs, then Dolibarr version and environment metadata are recorded.
2. Given native Ticket module state, when the module list is inspected, then Ticket is enabled.
3. Given staging database and document-root values, when isolation is checked, then production values are not referenced.
4. Given test-role creation approval, when actors are created, then customer/technician/admin/integration fixtures exist.
5. Given the baseline snapshot, when evidence is reviewed, then no credential secret appears in logs or files.

## 7) Negative and edge cases

- HTTP authentication failure.
- Production URL or database detected.
- Native Ticket module disabled.
- Missing test-role creation authorization.
- Credential or secret accidentally written to evidence.

## 8) Green criteria

- Staging reachability and identity evidence complete.
- Native Ticket enabled.
- Staging isolation verified.
- Test-role baseline complete.
- No credential secret appears in evidence.

## 9) Evidence required

- Environment inventory report.
- Native Ticket module state report.
- Isolation confirmation.
- Test-role inventory.
- Redacted logs/screenshots.

## 10) Entry and exit gates

### Entry gate

- [ ] Staging URL and approved access available.
- [ ] Isolation authorization confirmed.
- [ ] Secret-handling rule acknowledged.

### Exit gate

- [x] Baseline inventory captured.
- [x] Native Ticket enabled and identified.
- [ ] Staging/production isolation independently reviewed.
- [ ] Customer, technician, admin, and integration fixtures mapped and credentialed through an approved reset mechanism.
- [ ] Approval granted for Stage B.
