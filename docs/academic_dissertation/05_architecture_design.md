# 5. Architecture and Design Decisions

## Architectural strategy

The project uses a layered, profile-driven architecture:

1. Configuration layer: resolves module/profile/API values.
2. Domain layer: ticket statuses, transitions, and role semantics.
3. Integration layer: maps native Dolibarr entities and extrafields.
4. Persistence contract: database-neutral repository and transaction behavior.
5. API contract: route catalog, idempotency, errors, and pagination.
6. UI policy: setup, permissions, filtering, and payload visibility.
7. Migration core: normalization, dedupe, batch, resume, and reconciliation.
8. Release gate: regression, security, rollback, and owner decision.

## Dolibarr-first decision

Native Dolibarr objects are preferred for:

- Tickets.
- Third parties and contacts.
- Internal users.
- Documents and attachments.
- Permissions.
- Configuration constants.
- Standard UI and translations.

Custom module data is limited to mapping metadata, operational annotations, and capabilities not represented by the native model.

## Dual-profile design

Shared logic receives values through configuration instead of branch-specific brand logic.

| Component | Letsfix profile | Generic profile |
|---|---|---|
| Module slug | letsfixtickets | ticketflow |
| API prefix | `/api/letsfixtickets` | `/api/ticketflow` |
| Brand enabled | true | false |
| Company label | Letsfix | Organization |
| Dataset mode | masked_real | synthetic |

## Idempotency design

Sensitive writes use:

- Idempotency key.
- HTTP method and canonical route.
- Actor/operation scope.
- Payload hash.
- Recorded logical response.

The TDD contract requires the same key plus payload to replay without duplication and the same key plus a changed payload to produce conflict behavior.

## Migration identity design

Source identity is scoped by:

- Source system.
- Logical source entity.
- Original source ID.

Equal numeric IDs from tickets and customers must remain separate.

## Module layout

The external module follows the standard Dolibarr layout:

```text
htdocs/custom/letsfixtickets/
  core/modules/modLetsfixTickets.class.php
  admin/
  class/
  sql/
  langs/
  lib/
  scripts/
  docs/
  build/
```

## Key design trade-offs

| Decision | Benefit | Limitation |
|---|---|---|
| Dolibarr-native reuse | Lower duplication and better platform integration | Depends on native behavior and version differences |
| Extrafields first | Preserves native Ticket architecture | Requires field validation in live staging |
| Custom mapping table | Traceable source identities | Adds module-owned persistence |
| Framework-neutral contracts | Local TDD and portability | Live Dolibarr adapters remain pending |
| Staging-first migration | Prevents unsafe production writes | Requires real staging access and approved exports |
