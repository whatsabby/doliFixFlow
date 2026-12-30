# 1. Abstract and Project Objectives

## Abstract

doliFixFlow is a Letsfix-first Dolibarr ticketing integration project. It addresses the replacement or consolidation of ticket operations currently managed by SupportCandy in WordPress. The project adopts a Dolibarr-first strategy: reuse native Dolibarr Ticket objects, third parties, users, documents, permissions, and configuration mechanisms wherever possible, and introduce custom source-specific extensions only where native behavior is insufficient.

The repository follows a phased test-driven development model. Configuration, ticket semantics, API idempotency, migration safety, release gating, Dolibarr module structure, native-data integration, UI policy, REST contracts, and staging/package validation are defined in separate specifications and TDD artifacts.

The delivered local implementation provides verified PHP contracts and PHPUnit evidence. Live activation, real SupportCandy migration, Dolibarr HTTP integration, and installation-package validation remain external staging gates.

## Project objectives

### Primary objective

Design and implement a parameterized, idempotent, Letsfix-first Dolibarr ticket module that can replace production ticket operations without duplicating or overwriting native Dolibarr capabilities.

### Secondary objectives

1. Preserve native Dolibarr Ticket semantics while supporting Letsfix operational statuses.
2. Separate visible brand/configuration values from shared core logic.
3. Prevent duplicate writes during API retries and migration re-imports.
4. Protect internal notes and restricted fields from customer-facing views.
5. Provide a traceable source identity for SupportCandy customers, agents, tickets, threads, and attachments.
6. Establish dry-run, resume, reconciliation, rollback, and evidence criteria.
7. Produce a reproducible academic and technical evidence chain.
8. Prepare a generic, unbranded profile for future TFM and reuse scenarios.

## Research questions

1. Which ticketing capabilities should be reused from native Dolibarr rather than reimplemented?
2. How can source identities and migration relationships remain stable across retries and interrupted batches?
3. How can configuration and branding remain isolated from shared domain logic?
4. Which permission boundaries are required for customer, technician, administrator, and integration actors?
5. How can idempotency, privacy, migration traceability, and release safety be verified before production cutover?

## Success criteria

The project is academically successful if it demonstrates:

- Traceable requirements and phase gates.
- Reusable and parameterized design.
- Reproducible red/green TDD evidence.
- Clear separation of implemented and unverified work.
- A safe migration and staging plan.
- A complete data-privacy and security model.
- A reproducible package eligibility process.
