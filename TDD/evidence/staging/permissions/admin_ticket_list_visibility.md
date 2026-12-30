# Staging Admin Ticket List Visibility

> Captured: 2026-12-30
> Environment: Dolibarr 20.0.2 staging
> Module: Letsfix Tickets 0.6.6
> Candidate SHA-256: `10e7e9d48fd790fbf92b1b9b04c8aed67cab21d81d01600dafb56abc714427ed`

## Finding

- The signed-in `administrador.administrador` account is marked as a global Dolibarr administrator on its user card.
- Before the fix, the custom ticket page stopped at `restrictedArea()` with “Acceso denegado.”
- The module list was also a placeholder and did not query native Dolibarr Ticket records.

## Fix verified

- Global administrators bypass both read-right guards at the list entry point; this bypass is limited to users whose Dolibarr `admin` flag is set.
- Regular users still require both the Letsfix `read` permission and native Ticket read permission.
- The custom list reads native Ticket records within the current entity and applies the existing filters.
- After uploading 0.6.6, the same administrator opened the list without an access-denied response.
- The list showed `TS2612-0001`, subject `PHASEC-STAGING-20261230-01`, third-party ID `11`, assigned-user ID `2`, status `Resuelto`.

## Remaining verification

- A non-admin user with both read permissions and one without them has not yet been tested in the browser.
- The list currently displays numeric third-party and assigned-user IDs; role-specific display and filtering remain Stage D work.
- User 5 later received all available staging module permissions; details are in `user_5_all_module_rights.md`.
- Full local PHPUnit suite: 144 tests, 342 assertions, passing.