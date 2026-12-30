# 10. Validation and Evidence

## Validation strategy

Validation is divided into:

1. Local unit/contract tests.
2. Live Dolibarr staging tests.
3. Migration dry-run and reconciliation tests.
4. Security and permission tests.
5. Package and checksum tests.
6. Owner Go/No-Go evaluation.

## Local evidence

### Phase evidence

- Phase 0–10 console and JUnit evidence: `TDD/evidence/F0/` through `TDD/evidence/F10/`.
- Latest known suites include implementation for configuration, ticket domain, API, migration, release gate, module skeleton, native integration, UI policy, REST contracts, staging/package contracts.

### Local specification evidence

- `TDD/evidence/spec_01/` to `TDD/evidence/spec_07/`.
- Mapping, database, export/migration, security, package, API, and evidence-governance contracts.

## Test evidence format

Each evidence folder should contain:

- `phpunit.log`: console summary.
- `phpunit.xml`: JUnit test suite counts.
- Optional screenshots or reports for live staging.
- Optional reconciliation or permission matrix reports.

## Validation status

| Area | Status |
|---|---|
| PHP source contracts | Implemented and locally tested |
| Mapping contracts | Implemented and locally tested |
| Database adapter contracts | Implemented and locally tested |
| Export/migration core | Implemented and locally tested |
| Permission filtering | Implemented and locally tested |
| Package manifest/checksum | Implemented and locally tested |
| API route contract | Implemented and locally tested |
| Evidence governance | Implemented and locally tested |
| Dolibarr live activation | Pending staging |
| Real SupportCandy migration | Pending authorized export |
| Live REST authentication | Pending staging |
| Final package build | Pending approval |

## Suggested test commands

```powershell
php .\vendor\bin\phpunit --configuration phpunit.xml.dist
php .\vendor\bin\phpunit --configuration phpunit.xml.dist --filter MappingContractsTest
php .\vendor\bin\phpunit --configuration phpunit.xml.dist --filter DatabaseContractTest
php .\vendor\bin\phpunit --configuration phpunit.xml.dist --filter ExportMigrationCoreTest
php .\vendor\bin\phpunit --configuration phpunit.xml.dist --filter PermissionFilterContractTest
php .\vendor\bin\phpunit --configuration phpunit.xml.dist --filter ApiRouteContractTest
```
