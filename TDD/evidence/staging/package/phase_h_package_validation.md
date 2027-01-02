# Stage H — Package eligibility

## Candidate 0.7.1 (current, 2027-01-02)

- Source commit frozen: `679c53a`, tag `0.7.1`.
- ZIP: `dist/staging/letsfixtickets-0.7.1.zip` (45365 bytes); manifest: `letsfixtickets-0.7.1.zip.manifest.json`.
- SHA-256: `56b8f24f1ea8782319b33d64f2383ee60056e497a1c20a01b23c3c2fe00c5877` (recomputed, matches the manifest).
- Local tests: 173 tests, 482 assertions, OK. Module PHP lint clean.
- Owner authorization to commit, tag and build: given on 2027-01-02.
- Blank or second instance: **not available**.
- Go/No-Go: **PENDING** owner signature.

| Step on staging (upgrade from 0.7.0, recorded by the owner) | Result |
|------|--------|
| Deploy ZIP through *Deploy external module* | pass |
| Disable, then enable | pass (menu removed, then restored; listed as 0.7.1) |
| Module ticket list (38 rows) and native ticket card | pass |
| Setup page, Save | pass ("Staging host allowlist saved.", empty value) |
| Migration page as `stgadmin` | pass |
| Ticket count before / after | 38 / 38 |
| Separate remove step | not run; the ZIP upload was used as the reinstall |

## Candidate 0.7.0 (rejected)

- Source commit frozen: `0a33d34`, tag `0.7.0`.
- ZIP: `dist/staging/letsfixtickets-0.7.0.zip` (45347 bytes, 33 files); manifest: `letsfixtickets-0.7.0.zip.manifest.json`.
- SHA-256: `7e1851541449c5a3fe20c2d61c940e34411be9f635c88d39c5ade3b1d6c0f02e` (recomputed, matches the manifest).
- Layout: single `letsfixtickets/` root. The owner chose to include all of `docs/`, including internal notes.
- Local tests: 171 tests, 473 assertions, OK.
- Owner authorization to commit, tag and build: given on 2027-01-02.
- Staging run of 0.7.0 (recorded by the owner, 2027-01-02): see below.
- Blank or second instance: **not available**; only an in-place cycle on staging is possible.
- Go/No-Go: **NO-GO for 0.7.0** (setup save fails); replaced by 0.7.1.

| Step (upgrade from 0.6.17) | Result |
|------|--------|
| Deploy ZIP through *Deploy external module* | installed, module listed as 0.7.0 |
| Disable, then enable | pass (menu removed, then restored) |
| Module ticket list and native ticket card | pass |
| Setup page, Save | **FAIL**: blank page, `dol_set_const()` does not exist (fixed in source, not yet packaged) |
| Migration page as `stgadmin` | **FAIL**: "Access denied" |
| Ticket count before / after | 38 / 38 |
| Separate remove step | not run; the ZIP upload was used as the reinstall |

## Candidate 0.6.17 (superseded)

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
