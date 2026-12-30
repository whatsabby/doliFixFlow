# Staging Stage C Definition — Native Ticket and Field Integration

> Status: Complete for Dolibarr 20.0.2 staging on `feat/execution_plan_phaseC`; 24.x runtime remains untested.
> Runtime baseline: Dolibarr 20.0.2 staging.

## Objective

Prove that Letsfix uses native Dolibarr Ticket records and supported native relationships, with approved ticket extrafields for repair and source metadata.

## In scope

- Native Ticket create, read, update, assign, and close behavior.
- Idempotent installation and round-trip of the approved ticket extrafields.
- Observation of native type, category, severity, and status values.
- Third-party/customer and internal-user assignment relationships.
- Native ticket attachment storage and retrieval.
- Dolibarr 20.0.2 behavior notes and 24.x compatibility review.

## Out of scope

- SupportCandy export access or migration execution.
- Production writes, production cutover, or release publication.
- Customer-role permission acceptance, owned by Stage D.
- Final SupportCandy-to-Dolibarr status/priority/category approval without an authorized source catalog.

## Stage C decisions

- Native `llx_ticket`, `llx_ticket_extrafields`, native user/third-party relationships, and Dolibarr ticket document storage remain the source of truth.
- The mapping table stores only external identity metadata; it does not duplicate native ticket fields.
- Dolibarr 20.0.2 status constants observed from its Ticket class: new 0, assigned 2, in progress 3, need-more-information 5, on-hold 7, closed 8, canceled 9.
- Native severity codes observed in staging: `LOW`, `NORMAL`, `HIGH`, `BLOCKING`.
- Native category catalog currently exposes `OTHER`. Source-system mappings remain provisional until an authorized source catalog is available.

## Exit gate

- [x] Native CRUD and assignment verified with a synthetic staging ticket.
- [x] All approved extrafields are installed on native tickets, permission-scoped, and round-trip.
- [x] Native catalog values and status mapping are evidenced; unsupported status mappings fail explicitly.
- [x] Third-party and agent relationships resolve to native objects without numeric-ID assumptions.
- [x] Ticket attachment uses native storage and is visible in the ticket document view.
- [x] Dolibarr 20.0.2 evidence is complete; 24.x source compatibility was reviewed but not runtime-tested.

Evidence is recorded in `TDD/evidence/staging/native_ticket/`.