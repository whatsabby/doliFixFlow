# 04 — Permission and Data Filter Contract

> Status: Green — local implementation complete (2026-12-30)
> Scope: role matrix and payload filtering
> Staging required: no

## Objective

Implement framework-neutral authorization and payload filtering rules that can later be connected to Dolibarr users and API/UI endpoints.

## In scope

- Customer, technician, admin, and integration roles.
- Read, create, update, assign, internal-note, migration, and admin permissions.
- Internal-note exclusion from customer payloads.
- Restricted fields and thread filtering.
- Stable list/filter names.
- Direct-access denial contract.

## TDD contract

- Customer cannot read internal notes or restricted fields.
- Technician can use only approved operational actions.
- Admin can use approved configuration and assignment actions.
- Integration role receives minimum API/import permissions.
- Unknown role defaults to deny.
- Permission checks return explicit `403`-style policy failures.

## Evidence

- PHPUnit permission matrix report.
- Payload masking fixtures.
- Direct-access denial fixtures.
- JUnit/XML and console logs: `TDD/evidence/spec_04/phpunit.log`, `TDD/evidence/spec_04/phpunit.xml`.

## External dependency

No live Dolibarr users are required. Connecting checks to `$user->rights` remains a staging integration task.
