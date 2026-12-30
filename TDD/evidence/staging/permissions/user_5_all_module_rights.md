# Staging User 5 All-Module Permissions

> Captured: 2026-12-30
> Environment: Dolibarr 20.0.2 staging
> User: rowid 5 (`administrador.administrador`)
> Scope: staging only

## Change

- Used Dolibarr's native user-permissions page and the `Todo` action for all modules (`module=allmodules`, entity 1).
- This granted the selected user all currently available module permissions, including Ticket and Letsfix Tickets rights.
- No production user or permission records were changed.

## Verification

- Native Ticket card for synthetic ticket `TS2612-0001` loads without access denial.
- Letsfix Tickets list loads and shows `TS2612-0001`.
- Third-party list and customer invoice list load without access denial.
- The navigation no longer labels the checked modules “No autorizado.”

## Scope note

This is a broad staging-only grant requested for administrator testing. It is not a recommended least-privilege profile for routine users. Normal-user role permissions remain a separate validation task.