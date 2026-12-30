# Phase 7 Definition — Native Ticket and Data Integration

> Scope line: Letsfix-first Dolibarr module integration.
> Status: Approved for TDD drafting (2026-12-30).

## Objective

Integrate the Letsfix vertical layer with native Dolibarr Ticket objects and approved Dolibarr-native storage mechanisms.

## In scope

- Validation of native Ticket fields and lifecycle in Dolibarr 20.0.2 and 24.x-compatible assumptions.
- Letsfix status catalog and native-status mapping contract.
- Extrafields for device, repair, source, and migration metadata.
- Custom SQL/DAO only for capabilities absent from native Dolibarr objects.
- Third-party/customer, internal user/technician, document/attachment, and Ticket relationships.

## Out of scope

- Full migration execution.
- REST API implementation.
- Operational list/detail screen implementation.
- Packaging a release ZIP.

## Inputs

- Phase 6 module skeleton.
- Native Ticket baseline and staging environment.
- Phase 2 status semantics.
- SupportCandy mapping draft remains provisional until field evidence is approved.

## Deliverables

- Approved phase definition.
- `TDD/TDD_F7.md`.
- Native reuse versus custom storage decision matrix.
- Extrafield catalog and SQL/DAO validation tests.
- Mapping and relationship evidence.

## Definition of done

1. Native Ticket creates, updates, assigns, closes, and stores threads/attachments in staging.
2. Extrafields resolve in Dolibarr list/detail context.
3. Custom data is limited to unrepresented capabilities.
4. Source identities and relationships are preserved without duplicate ownership.
5. 20.0.2 behavior is proven and 24.x differences are documented.

## Exit gate

- [x] Native reuse decision approved.
- [x] Field and extrafield catalog approved.
- [x] Mapping scope approved.
- [x] Staging evidence requirements approved.
- [x] Authorization granted to draft `TDD_F7.md`.
