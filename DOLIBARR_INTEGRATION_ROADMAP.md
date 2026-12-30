# Dolibarr Integration Roadmap

> Scope: Letsfix-first Dolibarr module integration
> Status: Draft for review
> Base roadmap: Phases 0–5
> Official implementation reference: https://wiki.dolibarr.org/index.php/Module_development

## Objective

Convert the verified configuration, ticket-domain, API, migration, and release foundations into an installable Dolibarr 20.0.2-compatible external module, with compatibility intent for Dolibarr 24.x.

Live staging execution is governed by [STAGING_EXECUTION_PLAN.md](STAGING_EXECUTION_PLAN.md).

The implementation must reuse native Dolibarr Ticket behavior and avoid core patches.

## Branch and artifact conventions

- One implementation branch per phase: `feat/TDD_phaseN`
- Phase definitions: `lf_specs_definition/phase_N_definition.md`
- TDD contracts: `TDD/TDD_FN.md`
- Evidence: `TDD/evidence/FN/`
- Evidence files: `phpunit.log` and `phpunit.xml`
- No installable artifact is created until a package-capable phase reaches green and the release gate is approved.

## Integration phases

| Phase | Name | Primary outcome | Candidate evidence milestone |
|---|---|---|---|
| 6 | Dolibarr Module Skeleton | Installable descriptor and lifecycle baseline | Module descriptor and lifecycle tests |
| 7 | Native Ticket and Data Integration | Native Ticket reuse, extrafields, mappings, and custom data | Dolibarr staging CRUD/data tests |
| 8 | Menus, Permissions and Operational UI | Setup, menus, lists, detail views, role boundaries | Screen and permission regression evidence |
| 9 | Dolibarr REST/API Integration | Stable REST routes, authentication, validation, idempotency | API contract and replay evidence |
| 10 | Migration, Staging and Packaging | SupportCandy migration execution, staging validation, distributable package | `letsfixtickets` ZIP candidate evidence |

## Mandatory Dolibarr layout

The external module package will use the standard `htdocs/custom/letsfixtickets/` structure:

- `core/modules/modLetsfixTickets.class.php`
- `admin/`
- `class/`
- `sql/`
- `langs/`
- `lib/`
- `scripts/`
- `css/`
- `js/`
- `img/`
- `docs/`
- `build/` only if packaging scripts are required

The package ZIP must preserve this layout and must not modify Dolibarr core files.

## Dolibarr development rules

- Start with a valid module descriptor and test activation in Dolibarr.
- Place SQL DDL under `sql/` and load it through the descriptor lifecycle.
- Reuse native Dolibarr Ticket, third-party/contact, user, document, and permission objects.
- Use extrafields before custom tables.
- Add custom tables only for data not represented by native Dolibarr objects.
- Add menus and permissions from the module descriptor.
- Load Dolibarr environment correctly from module pages.
- Use Dolibarr translation, permission, database, form, and UI conventions.
- Package the completed external module using the Dolibarr module layout.

## Compatibility strategy

- Runtime baseline: Dolibarr 20.0.2.
- Compatibility target: Dolibarr 24.x where feasible.
- No source dependency on Laragon-specific paths.
- Laragon remains only a local Windows test/staging environment.
- Final code and SQL must run in the target Linux/Apache/PHP/MariaDB environment.

## Phase gates

Every phase must follow:

1. Approve phase definition.
2. Approve TDD_F*.md.
3. Write and execute failing tests.
4. Implement the minimum behavior.
5. Run red-to-green validation.
6. Refactor without regressions.
7. Produce evidence under `TDD/evidence/F*/`.
8. Commit and merge only after phase closure.

## Artifact policy

- No artifact may be created during source-only implementation or TDD drafting.
- Phases 6–9 may produce staging evidence, not distributable release artifacts.
- Phase 10 is the first package-capable phase.
- A ZIP candidate is only eligible after:
  - install/enable/disable/reinstall evidence passes,
  - Dolibarr 20.0.2 staging validation passes,
  - migration dry-run and reconciliation evidence passes,
  - security and release blockers are cleared,
  - a SHA-256 checksum and reproducible build record are available.

## Stop conditions

Implementation stops and returns to the TDD gate if:

- native Ticket behavior cannot satisfy an approved requirement,
- the approved schema would duplicate native objects,
- the module requires Dolibarr core patches,
- staging evidence is incomplete,
- dry-run or dedupe behavior is not proven,
- production cutover remains out of scope or lacks owner approval.
