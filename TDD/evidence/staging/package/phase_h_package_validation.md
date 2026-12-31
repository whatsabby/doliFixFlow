# Stage H — Package eligibility (candidate 0.6.17)

- Source commit frozen: `c0fe5c3` (module sources unchanged since the 0.6.17 build; only docs/evidence added after).
- ZIP: `dist/staging/letsfixtickets-0.6.17.zip` (22546 bytes); manifest: `letsfixtickets-0.6.17.zip.manifest.json`.
- SHA-256: `7925b6383a44dd066cc4e9d16dca227f4c321140331f0bd4155f445704be9115` — recomputed with `Get-FileHash`; matches the value recorded at build and the file installed on staging.
- Layout: single `letsfixtickets/` root with admin, class, core/modules, langs, lib, scripts, sql, ticket_card.php, ticket_list.php. No tests, research export, evidence, vendor, `.git` or credentials in the ZIP.
- Build gate: `build_package.ps1` requires `-StagingCandidate -OwnerAuthorized`; owner authorization given in session.

## Install / disable / re-enable on staging (`stg.core.letsfix.es`)
| Step | Result |
|------|--------|
| ZIP installed (0.6.17) | module listed as 0.6.17, enabled |
| Disable (reset) | module "Desactivado", 18/78 active |
| Re-enable (set) | module active; `ticket_list.php`, `admin/migration.php`, `admin/setup.php` return 200, no PHP errors |
| Data after cycle | imported TS2612-xxxx tickets still listed in native ticket list |

Limitation: staging is the only instance, so "clean install" is validated as an in-place disable/re-enable with data preserved, not on a blank database.

## Go/No-Go record
- Technical gates A–H: green.
- Residual risks: `TDD/evidence/regression/phase_g_regression.md`.
- Owner decision: **PENDING — owner signature required** (Go / No-Go: ______ Name/Date: ______).
- Production deployment/publication remains out of scope.
