# Phase D Handoff - 2026-12-30

## Resume state
- Branch: `feat/execution_plan_phaseD`
- Staging: Dolibarr 20.0.2 at `https://stg.core.letsfix.es`
- Letsfix module 0.6.8 uploaded and explicitly disabled/re-enabled successfully.
- Candidate SHA-256: `33e3776e4833d0d1eef4a127b870388cefb02444539d6f644cb3106f77c1d8ce`

## Verified
- Administrator user 5: `administrador.administrador`.
- Customer user 6: `synthetic.phasedcustomer`, external, linked to Cliente 11.
- User 6 has `ticket.read` and `letsfixtickets.read` enabled.
- Native customer ticket list is scoped to Cliente 11.
- `/htdocs/ticket/messaging.php?id=1` redirects user 6 to `/htdocs/ticket/card.php?id=1`.
- `/htdocs/ticket/agenda.php?id=1` redirects user 6 to `/htdocs/ticket/card.php?id=1`.
- The private marker is no longer visible through either native timeline route.
- Local PHPUnit: 146 tests, 355 assertions passing.
- `git diff --check` passes.

## Open Phase D gates
- Re-authenticate user 6 and verify `/custom/letsfixtickets/ticket_list.php` after the read-rights confirmation.
- Verify direct denial with dedicated users missing each required read-right combination.
- Verify cross-customer direct access with an approved second customer and second ticket fixture.
- Create/authenticate an approved technician fixture and assigned-ticket scope.
- Create/authenticate an approved integration fixture and minimum UI/API scope.
- Users 2-4 are internal and have no approved technician/integration mapping; do not infer or repurpose their roles.
- `git push` last failed with exit 128; inspect remote/authentication before pushing.

## Evidence
- `TDD/TDD_STAGING_D.md`
- `TDD/evidence/staging/ui/phase_d_customer_fixture_setup.md`
- `TDD/evidence/staging/ui/phase_d_admin_ui_validation.md`
- `STAGING_EXECUTION_PLAN.md`

## Safety
- Staging only; no production cutover or migration.
- Do not store passwords or session credentials in source, evidence, or chat.
- The ephemeral customer password was used in the browser and removed from sessionStorage.
