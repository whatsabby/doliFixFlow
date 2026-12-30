# Local Dolibarr Implementation Specifications

This folder contains only prerequisites that can be implemented and tested without a live Dolibarr staging area.

## Specifications

1. [Verified Field and Identity Mapping Contracts](01_verified_field_and_identity_mappings.md)
2. [Database Contract and DAO](02_database_contract_and_dao.md)
3. [Export and Migration Core](03_export_and_migration_core.md)
4. [Permission and Data Filter Contract](04_permission_and_data_filter_contract.md)
5. [Package Manifest and Checksum](05_package_manifest_and_checksum.md)
6. [API Route and Idempotency Contract](06_api_route_and_idempotency_contract.md)
7. [TDD Evidence and Documentation Refactor](07_tdd_evidence_and_documentation.md)

## Governance

- Each specification defines local red/green tests and evidence.
- No file in this folder requires live Dolibarr, authorized production data, or a staging database.
- Live lifecycle, UI, HTTP, migration, security, and package deployment validation stays outside this local-only set.
- Evidence follows `TDD/evidence/F*/` naming conventions.
- No ZIP or release artifact is created solely by completing these specifications.
