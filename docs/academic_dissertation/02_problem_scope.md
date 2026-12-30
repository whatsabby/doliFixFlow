# 2. Problem Statement and Scope

## Problem statement

SupportCandy is currently the production ticketing system, while Dolibarr provides a native Ticket module that has historically remained unused. The Letsfix operating context requires repair workflows, statuses, customer relationships, technician assignment, internal notes, attachments, and migration history. A direct migration risks duplicate records, ambiguous identities, unsafe retries, privacy leakage, and loss of operational semantics.

The project therefore requires a controlled integration rather than a standalone clone of SupportCandy.

## Existing situation

| Area | Current state |
|---|---|
| Production ticket system | SupportCandy in WordPress |
| Dolibarr Ticket module | Installed but historically unused |
| Target Dolibarr baseline | 20.0.2 |
| Compatibility target | Dolibarr 24.x where feasible |
| Migration scope | Full historical data |
| Deployment strategy | Staging first; production cutover excluded from implementation plan |

## In scope

- Letsfix-first configuration and profile resolution.
- Stable ticket status and transition semantics.
- Role-based permissions and internal-note isolation.
- Idempotent API and migration contracts.
- Source-to-target identity mapping.
- Dry-run, resume, reconciliation, and dedupe behavior.
- Dolibarr module descriptor and standard external-module layout.
- Native Ticket reuse, extrafields, DAO, UI, API, and migration scaffolding.
- TDD evidence and release-governance documentation.

## Out of scope

- Live production cutover.
- Autonomous AI-generated replies.
- Real-time WordPress synchronization.
- Publishing to DoliStore.
- Performance/load production certification.
- Final live SupportCandy export and attachment transfer.
- A completed live Dolibarr staging activation.

## Boundaries

The repository distinguishes source implementations from live environment evidence:

- Local PHPUnit evidence proves framework-neutral contracts.
- Dolibarr 20.0.2/24.x staging evidence is not claimed until executed in a real environment.
- Migration artifacts are safe read-only or simulated until source authorization and target staging approvals exist.
- No ZIP is distributable until lifecycle, migration, security, checksum, and owner gates are complete.

## Deliverables

The project delivers:

1. Specifications and TDD artifacts for phases 0–10 and local specs 01–07.
2. Source code for configuration, domain rules, API contracts, migration core, UI policy, module skeleton, and evidence governance.
3. Dolibarr SQL/DAO/UI/API scaffolding.
4. PHPUnit and JUnit evidence.
5. A staging execution plan.
6. A functional prerequisite checklist.
7. An academic dissertation and supporting evidence catalogue.
