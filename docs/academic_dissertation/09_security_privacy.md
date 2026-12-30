# 9. Security and Privacy

## Security principles

- Production isolation.
- Least privilege.
- Fail-closed configuration.
- Traceable source identities.
- Idempotent writes.
- Restricted visibility.
- Safe file handling.
- Auditability.

## Role model

| Role | Scope |
|---|---|
| Customer | Own tickets, public replies, allowed attachments |
| Technician | Assigned tickets, operational updates, public replies, internal notes |
| Administrator | Full approved module scope, assignments, configuration, migration |
| Integration | Minimum API/import scope |

## Internal-note protection

Internal notes shall be excluded from customer payloads and pages. The TDD contract is backed locally by payload filtering tests. Live HTML/API verification remains a staging gate.

## Source privacy

SupportCandy fields require privacy classification before import:

- `auth_code`: exclude by default.
- `ip_address`: restricted audit or omit.
- `browser` and `os`: optional restricted metadata.
- `misc`: preserve only in a restricted raw archive until structure is understood.
- Thread bodies: privacy and visibility classification required.
- Attachments: validate names, MIME types, size, and source file containment.

## Migration security

- Migration must be read-only in dry-run mode.
- Staging database and document roots must be isolated from production.
- Real migration must require owner authorization.
- Logs must not expose secrets or restricted personal data.
- Attachment paths must not be concatenated directly into destination paths.

## Residual risks

The following remain unresolved until live validation:

- Native Dolibarr field/API behavior in 20.0.2 and 24.x.
- Real role mapping in Dolibarr users.
- Source attachment and custom-field semantics.
- Live REST authentication and durable idempotency storage.
- Final migration volume and performance.
