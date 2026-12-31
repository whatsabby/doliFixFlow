# TDD_STAGING_D — Operational UI and Permission Validation

> Phase: Staging D
> Branch: `feat/execution_plan_phaseD`
> Status: Administrator UI verified on 0.6.7; 0.6.8 uploaded and re-enabled; customer native timeline privacy passes. Technician/integration role matrix remains open.
> Source: `lf_specs_definition/staging_stage_d_definition.md`

## Objective

Verify the custom ticket list and detail entry point while preserving native Ticket authorization and server-side privacy boundaries.

## Given/When/Then

1. Given the staging administrator, when the custom list is opened, then native Ticket rows are visible.
2. Given the resolved synthetic fixture, when each list filter is selected, then all/closed include it and unresolved/unassigned/mine exclude it.
3. Given a valid ticket ID, when the custom detail URL is opened, then the request authorizes the object and delegates to the native Dolibarr Ticket card.
4. Given a non-admin actor, when either module read right or native Ticket read right is missing, then direct access is denied.
5. Given a customer actor, when ticket detail is opened, then internal notes and restricted fields are absent.
6. Given a technician or integration actor, when menus/actions are opened, then only the approved role scope is available.

## Current evidence

- [x] Administrator opens the custom list without access denial.
- [x] Ticket `TS2612-0001` appears in the list.
- [x] `all`, `unresolved`, `unassigned`, `mine`, and `closed` filters match expected results for the resolved fixture.
- [x] Custom detail URL redirects to the native Ticket card for the administrator.
- [x] Setup and Letsfix menu entries are visible to the administrator.
- [x] Custom list response excludes ticket message/internal-note content.
- [x] Synthetic external customer fixture created and linked to Cliente 11 with only Letsfix-read and native Ticket-read rights.
- [x] Synthetic customer user 6 authenticated through the existing shared browser session.
- [x] Native customer ticket list is scoped to Cliente 11 and shows only `TS2612-0001`.
- [x] Matching native ticket card opens for the customer; the card itself omits the private-note body.
- [x] Customer internal-note masking: PASS after 0.6.8 disable/re-enable. `/ticket/messaging.php?id=1` and `/ticket/agenda.php?id=1` redirected user 6 to `/ticket/card.php?id=1`; neither route retained or displayed the private marker.
- [x] Customer effective read rights reviewed in Dolibarr: external user 6 has `ticket.read` and `letsfixtickets.read` enabled.
- [ ] Custom module list access: re-authenticate user 6 and verify it now opens as expected; an administrator session alone is insufficient.
- [ ] Cross-customer direct access: no second known ticket fixture was available; ID 2 did not render a ticket, so this is not counted as a pass.
- [ ] Non-admin direct-access denial verified with a user missing each required read right.
- [ ] Technician and integration role matrix verified with explicitly approved role fixtures.

The 0.6.8 code adds hooks for Dolibarr 20's `ticketmessaging` and `ticketagenda` contexts, redirecting external users back to the authorized native card. It passes local tests and was uploaded, explicitly disabled, re-enabled, and live-tested in staging. Evidence: `TDD/evidence/staging/ui/phase_d_customer_fixture_setup.md` and `TDD/evidence/staging/ui/phase_d_admin_ui_validation.md`.

## Role fixture limitation

User 5 is the approved administrator fixture with broad staging permissions. User 6 is the authenticated synthetic external customer linked to Cliente 11 and has both `ticket.read` and `letsfixtickets.read` enabled. Users 2–4 are internal accounts without approved technician/integration mapping. Do not infer roles from login names, repurpose internal accounts, or record passwords. The customer privacy gate is complete; technician/integration role fixtures and customer re-authentication for custom-list access remain open.