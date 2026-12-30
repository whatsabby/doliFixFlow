# 01 — Verified Field and Identity Mapping Contracts

> Status: Green — local implementation complete (2026-12-30)
> Scope: mapping catalogs, extrafields, source identities
> Phase dependency: 7, 10

## Objective

Implement and test mapping structures without live Dolibarr or SupportCandy access.

## Required implementation

- Letsfix extrafield catalog for device, repair, source, and migration metadata.
- Status, priority, and category mapping registries.
- Source-system/source-entity/source-ID identity keys.
- Public/internal thread classification enum.
- Explicit unmapped-value behavior.
- Mapping validation and duplicate detection.

## TDD contract

- Unknown status or priority is blocked or reported, never silently defaulted.
- Customer or agent matching requires a stable source identity.
- Equal numeric IDs do not collide across entity types.
- Internal thread classification remains internal.
- Invalid or conflicting mapping entries fail explicitly.
- Deterministic lookup returns the same target for the same source identity.

## Evidence

- Mapping catalog fixtures.
- Extrafield catalog fixtures.
- Identity registry snapshots.
- PHPUnit/JUnit evidence: `TDD/evidence/spec_01/phpunit.log`, `TDD/evidence/spec_01/phpunit.xml`.

## Staging dependency

None for catalog parsing and validation. Native Dolibarr field and real source-export verification remains external.
