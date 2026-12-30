# 02 — Database Contract and DAO

> Status: Green — local implementation complete (2026-12-30)
> Scope: SQL shape, DAO contracts, transactions, persistence adapters
> Phase dependency: 6, 7, 10

## Objective

Implement and test database-neutral contracts that can later be backed by Dolibarr `$db` objects.

## Required implementation

- Mapping table SQL DDL.
- Unique source identity constraints.
- DAO interface and in-memory test adapter.
- Begin/commit/rollback contract.
- Extrafield round-trip model.
- Mapping create/fetch/update behavior.
- Attachment metadata model without copying files.

## TDD contract

- Failed persistence rolls back through the adapter contract.
- Duplicate source identity resolves or rejects deterministically.
- Extrafield values survive create/fetch/update.
- Invalid SQL/DAO input is rejected.
- Target identity and source identity are never confused.
- Custom-table usage is limited to mapping metadata covered by this contract.

## Evidence

- SQL schema fixtures.
- DAO unit tests.
- Transaction contract tests.
- Extrafield round-trip fixtures.
- JUnit/XML and console logs: `TDD/evidence/spec_02/phpunit.log`, `TDD/evidence/spec_02/phpunit.xml`.

## Staging dependency

None for contracts and in-memory adapters. Real `$db`, native Ticket, extrafields, and document storage remain external gates.
