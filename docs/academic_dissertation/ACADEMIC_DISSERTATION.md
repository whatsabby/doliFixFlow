# Academic Dissertation

# doliFixFlow: Dolibarr-First Ticketing and SupportCandy Migration Framework

> Master-project documentation
> Letsfix-first implementation track
> Baseline: Dolibarr 20.0.2
> Compatibility target: Dolibarr 24.x where feasible
> Documentation date: 2026-12-30

## Document navigation

1. [Abstract and project objectives](01_abstract_objectives.md)
2. [Problem statement and scope](02_problem_scope.md)
3. [Stakeholders and context](03_stakeholders_context.md)
4. [Requirements](04_requirements.md)
5. [Architecture and design decisions](05_architecture_design.md)
6. [Research methodology and TDD](06_methodology_tdd.md)
7. [Implementation](07_implementation.md)
8. [SupportCandy migration strategy](08_migration_strategy.md)
9. [Security and privacy](09_security_privacy.md)
10. [Validation and evidence](10_validation_evidence.md)
11. [Risks and limitations](11_risks_limitations.md)
12. [Conclusions and future work](12_conclusions_future_work.md)
13. [References](13_references.md)
14. [Appendices and evidence catalogue](14_appendices.md)

## Executive summary

doliFixFlow is a Letsfix-first Dolibarr ticketing integration project designed to replace or consolidate SupportCandy operations while preserving the native Dolibarr Ticket model. The implementation uses parameterized configuration, stable ticket semantics, source identities, idempotency, privacy-safe payload filtering, migration dry-runs, evidence governance, and staged release gates.

The repository currently contains verified local source contracts and PHPUnit evidence. Live Dolibarr activation, real SupportCandy migration, live REST authentication, UI/permission validation, and final package installation remain external staging gates.

## Project status

| Work area | Status |
|---|---|
| Local configuration | Implemented locally |
| Ticket domain | Implemented locally |
| API contract | Implemented locally |
| Migration core | Implemented locally |
| Database contract | Implemented locally |
| Permission filtering | Implemented locally |
| Package manifest | Implemented locally |
| TDD governance | Implemented locally |
| Dolibarr module skeleton | Scaffolded; live activation pending |
| Native Ticket data integration | Contracted; live validation pending |
| Live UI and permissions | Contracted; live validation pending |
| Live REST/API | Contracted; live validation pending |
| Real SupportCandy migration | Pending authorized export and staging |
| Final package | Pending staging approval and build |

## Repository evidence

- Phase 0–10 TDD artifacts: [TDD](../../TDD)
- Local prerequisite specifications: [dolibarr_prerequisites_specs](../../dolibarr_prerequisites_specs)
- Phase evidence: [TDD/evidence](../../TDD/evidence)
- Staging execution plan: [STAGING_EXECUTION_PLAN.md](../../STAGING_EXECUTION_PLAN.md)
- Functional prerequisites: [DOLIBARR_FUNCTIONAL_PREREQUISITES.md](../../DOLIBARR_FUNCTIONAL_PREREQUISITES.md)
- Integration roadmap: [DOLIBARR_INTEGRATION_ROADMAP.md](../../DOLIBARR_INTEGRATION_ROADMAP.md)

## Reading guide

- Academic reviewers should start with chapters 1–4.
- Technical reviewers should continue with chapters 5–9.
- Validation and evidence reviewers should read chapters 10–14.
