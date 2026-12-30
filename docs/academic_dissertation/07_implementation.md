# 7. Implementation

## Implemented local components

### Configuration

The configuration contract resolves `brand` and `generic` profiles and validates required keys and types.

### Ticket domain

The ticket domain provides:

- Stable status codes.
- Semantic flags.
- Transition validation.
- Internal-note visibility by role.

### API contracts

Local REST/API contracts include:

- Parameterized module slug.
- Route catalog.
- Idempotency replay.
- Conflict handling.
- Pagination validation.
- Internal-note payload masking.

### Migration core

The migration core provides:

- Export normalization.
- Catalog parsing.
- Source identity validation.
- Dry-run planning.
- Dedupe and conflict detection.
- Batch resume planning.
- Reconciliation counts.

### Database contracts

The database contract provides:

- Mapping record model.
- In-memory repository adapter.
- Begin/commit/rollback semantics.
- Extrafield update and fetch behavior.
- Attachment metadata validation.

### Security policy

The security layer provides:

- Role/permission matrices.
- Restricted payload filtering.
- Unknown-role deny behavior.
- Forbidden-action policy errors.

### Dolibarr module skeleton

The repository contains:

- `modLetsfixTickets.class.php`.
- Setup, list, and ticket-card pages.
- Mapping SQL and key SQL.
- Mapping and API class skeletons.
- Migration CLI with dry-run guard.
- Package build guard.

## Implemented versus pending status

| Capability | Local implementation | Live staging validation |
|---|---|---|
| Configuration | Implemented | Pending |
| Ticket domain | Implemented | Pending |
| API contract | Implemented | Pending |
| Migration core | Implemented | Pending real export/data |
| Database contract | Implemented as adapter | Pending real `$db` validation |
| UI policy | Implemented | Pending live HTML/roles |
| Module descriptor | Scaffolded | Pending live activation |
| REST routes | Scaffolded | Pending HTTP registration |
| Migration execution | Scaffolded/blocked | Pending authorized staging data |
| Package ZIP | Not built | Pending owner approval |

## Current test evidence

The repository stores console and JUnit evidence for phases and local specifications. The latest Phase 10 and spec 01–07 evidence directories are available under `TDD/evidence/`.
