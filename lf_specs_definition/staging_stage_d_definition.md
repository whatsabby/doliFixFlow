# Staging Stage D Definition — Operational UI and Permissions

> Status: In progress on `feat/execution_plan_phaseD`.
> Runtime baseline: Dolibarr 20.0.2 staging.

## Objective

Validate the operational ticket list/detail workflow, menu visibility, role-based access, direct-URL protection, and internal-note isolation in staging.

## In scope

- Letsfix Tickets list, all/unresolved/unassigned/mine/closed filters, and native detail navigation.
- Setup and module menu access for the staging administrator.
- Letsfix and native Ticket permission checks for non-admin users.
- Customer/technician/admin/integration role matrix where authenticated fixtures are available.
- Internal-note/restricted-field visibility in customer-facing views.

## Safety and fixtures

- Current admin fixture: user rowid 5, `administrador.administrador`, with all staging module permissions.
- Synthetic ticket fixture: `TS2612-0001`; no real customer data.
- Existing users 2, 3, and 4 are internal accounts; their role assignments are not approved.
- Do not infer customer or integration role from login names.
- No passwords or session credentials may be stored in evidence.

## Exit gate

- [ ] Administrator list/filter/detail workflow passes.
- [ ] Technician can access approved assigned-ticket actions only.
- [ ] Customer access is scoped to its own ticket and hides private notes/restricted fields.
- [ ] Integration account has the approved minimum UI scope.
- [ ] Unauthorized direct URL access is denied for non-admin users.
- [ ] Setup and module menu behavior matches the role matrix.

Evidence is recorded in `TDD/evidence/staging/ui/`.