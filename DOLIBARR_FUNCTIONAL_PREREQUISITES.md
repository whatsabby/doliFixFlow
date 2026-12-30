# Local Dolibarr Implementation Prerequisites

> Scope: work executable without a live Dolibarr staging area
> Status: Ready for local TDD implementation

Detailed specifications are in [dolibarr_prerequisites_specs/README.md](dolibarr_prerequisites_specs/README.md).

## 1. Field and identity mapping contracts

- [ ] Letsfix extrafield catalog is defined.
- [ ] Status, priority, and category registries are deterministic.
- [ ] Source-system/source-entity/source-ID identity keys are validated.
- [ ] Public/internal thread classification is represented as an enum.
- [ ] Unknown mappings fail explicitly instead of silently defaulting.
- [ ] Duplicate and conflicting mapping entries are rejected.

## 2. Database contract and DAO

- [ ] Mapping table SQL DDL is complete.
- [ ] Source identity uniqueness is enforced in SQL and tests.
- [ ] Database-neutral DAO interface exists.
- [ ] In-memory DAO adapter exists for unit tests.
- [ ] Begin/commit/rollback contract is testable.
- [ ] Extrafield create/fetch/update round-trip is covered.
- [ ] Attachment metadata is validated without copying files.

## 3. Export and migration core

- [ ] JSON/CSV normalization parser exists.
- [ ] Catalog parsers exist for statuses, priorities, categories, and custom fields.
- [ ] Entity parsers exist for customer, agent, ticket, thread, and attachment.
- [ ] Missing source identities are blocked.
- [ ] Batch and resume offsets are validated.
- [ ] Dry-run returns preview counts and zero write operations.
- [ ] Dedupe and reconciliation report structures exist.
- [ ] Partial failures remain attributable in reports.

## 4. Permission and data-filter contract

- [ ] Customer, technician, admin, and integration roles are defined.
- [ ] Read/create/update/assign/internal-note/migration/admin permissions are modeled.
- [ ] Unknown roles default to deny.
- [ ] Customer payload filtering excludes internal notes and restricted fields.
- [ ] Fixed list filters remain stable.
- [ ] Forbidden policy outcomes are deterministic.

## 5. Package manifest and checksum

- [ ] Required package paths and files are defined.
- [ ] Absolute and Dolibarr-core override paths are rejected.
- [ ] SHA-256 file metadata format is implemented.
- [ ] Manifest JSON structure is validated.
- [ ] Checksum mismatch behavior is tested.
- [ ] ZIP creation remains blocked until explicit authorization.

## 6. API route and idempotency contract

- [ ] Parameterized module slug is implemented.
- [ ] Route catalog is complete.
- [ ] Write routes require idempotency keys.
- [ ] Same-key/same-payload replay is deterministic.
- [ ] Same-key/different-payload returns conflict logic.
- [ ] Key reuse across routes is rejected.
- [ ] HTTP-like `400`, `403`, `409`, pagination, and JSON shapes are tested.

## 7. TDD evidence and documentation

- [ ] One phase definition and TDD file per implementation slice.
- [ ] Red tests run before implementation.
- [ ] Green tests run after implementation.
- [ ] Full suite runs after the focused slice is green.
- [ ] `phpunit.log` and `phpunit.xml` evidence is stored under `TDD/evidence/F*/`.
- [ ] Unit evidence is never described as live Dolibarr evidence.

## Staging-only exclusions

The following remain external and are intentionally excluded from this local-only checklist:

- Live Dolibarr 20.0.2 or 24.x installation.
- Native Dolibarr Ticket and database behavior verification.
- Authorized SupportCandy data export.
- Live module activation and lifecycle.
- Live REST authentication and HTTP routes.
- Real UI/permission screens in Dolibarr.
- Real database migration and document transfer.
- Live ZIP installation and checksum verification.
- Production or staging owner Go/No-Go approval.

## Package eligibility

No ZIP or release artifact may be created until all local work is green and staging-only exclusions are independently completed and approved.
