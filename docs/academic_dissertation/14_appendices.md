# 14. Appendices and Evidence Catalogue

## Appendix A — Phase evidence

| Phase | Local evidence |
|---|---|
| 0 | `TDD/evidence/F0/` |
| 1 | `TDD/evidence/F1/` |
| 2 | `TDD/evidence/F2/` |
| 3 | `TDD/evidence/F3/` |
| 4 | `TDD/evidence/F4/` |
| 5 | `TDD/evidence/F5/` |
| 6 | `TDD/evidence/F6/` |
| 7 | `TDD/evidence/F7/` |
| 8 | `TDD/evidence/F8/` |
| 9 | `TDD/evidence/F9/` |
| 10 | `TDD/evidence/F10/` |

## Appendix B — Local prerequisite evidence

| Spec | Local evidence |
|---|---|
| 01 Mapping contracts | `TDD/evidence/spec_01/` |
| 02 Database contracts | `TDD/evidence/spec_02/` |
| 03 Export/migration core | `TDD/evidence/spec_03/` |
| 04 Permissions/filtering | `TDD/evidence/spec_04/` |
| 05 Package/checksum | `TDD/evidence/spec_05/` |
| 06 API/idempotency | `TDD/evidence/spec_06/` |
| 07 TDD evidence governance | `TDD/evidence/spec_07/` |

## Appendix C — Live staging evidence placeholders

The following evidence directories are reserved by the staging plan:

- `TDD/evidence/staging/environment/`
- `TDD/evidence/staging/roles/`
- `TDD/evidence/staging/lifecycle/`
- `TDD/evidence/staging/native_ticket/`
- `TDD/evidence/staging/ui/`
- `TDD/evidence/staging/api/`
- `TDD/evidence/staging/migration/dry-run/`
- `TDD/evidence/staging/migration/reconciliation/`
- `TDD/evidence/staging/migration/dedupe/`
- `TDD/evidence/staging/migration/resume/`
- `TDD/evidence/staging/security/`
- `TDD/evidence/staging/package/`

## Appendix D — Key repository paths

```text
src/
  Configuration/
  Database/
  Dependency/
  Domain/
  Environment/
  Evidence/
  Integration/
  Mapping/
  Migration/
  MigrationCore/
  Rest/
  Security/
  Staging/
  Ui/

htdocs/custom/letsfixtickets/
  core/modules/modLetsfixTickets.class.php
  admin/
  class/
  sql/
  langs/
  lib/
  scripts/
  docs/
  ticket_list.php
  ticket_card.php

TDD/
dolibarr_prerequisites_specs/
docs/academic_dissertation/
research/supportcandy/
```

## Appendix E — Documentation status

The academic documentation distinguishes local implementation evidence from external staging gates. It must not describe unit evidence as proof of live Dolibarr activation, real migration success, or package installability.
