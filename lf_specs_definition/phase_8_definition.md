# Phase 8 Definition — Menus, Permissions and Operational UI

> Scope line: Letsfix-first Dolibarr module integration.
> Status: Approved for TDD drafting (2026-12-30).

## Objective

Provide the operational Dolibarr UI and role boundaries needed to manage Letsfix tickets inside Dolibarr.

## In scope

- Setup page and profile/brand parameter controls.
- Top/left menu entries and setup link.
- Module permissions: read, write, admin, integration scope.
- Ticket list, filters, detail view, status, assignment, threads, and attachments.
- Customer-facing isolation of internal notes.
- Dolibarr translation and existing-theme UI patterns.

## Out of scope

- Public WordPress integration.
- Live REST API implementation.
- Full historical migration execution.
- ZIP packaging.

## Inputs

- Phase 6 module skeleton.
- Phase 7 native data and extrafields.
- Phase 2 role matrix.
- Dolibarr `main.inc.php`, form, list, tab, and translation conventions.

## Deliverables

- Approved phase definition.
- `TDD/TDD_F8.md`.
- Menu and permission matrix.
- Operational screen contracts.
- UI and role-visibility evidence.

## Definition of done

1. Authorized users can reach approved menus and screens.
2. Customer/internal-note visibility is enforced in server-side rendering.
3. Technician and admin actions match the approved permission matrix.
4. List/detail operations reuse native Dolibarr UI components where practical.
5. Setup values are persisted through Dolibarr constants and validate deterministically.

## Exit gate

- [x] Menu and permission matrix approved.
- [x] Screen scope approved.
- [x] Internal-note isolation approved.
- [x] UI compatibility strategy approved.
- [x] Authorization granted to draft `TDD_F8.md`.
