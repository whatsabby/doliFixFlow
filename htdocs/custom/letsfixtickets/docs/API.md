# Letsfix Tickets REST API

The REST API is registered as `letsfixtickets` and is rooted at:

`/api/index.php/letsfixtickets/`

All write endpoints require a Dolibarr API key and the approved module rights.

## Authentication and roles

Dolibarr API authentication supplies the actor. Module roles are resolved from Letsfix rights plus the actor's third-party relationship.

| Role | Scope |
|---|---|
| Customer | Own third-party tickets only |
| Technician | Permitted staff operations |
| Admin | Full staff operations |
| Migrator | Migration run and rollback operations |

Customer responses omit internal notes and restricted fields.

## Ticket endpoints

| Method | Path | Access | Purpose |
|---|---|---|---|
| GET | `tickets` | read | Paginated ticket list |
| GET | `tickets/{id}` | read | Ticket detail, threads, and attachment metadata |
| POST | `tickets` | technician/admin | Create an idempotent ticket |
| POST | `tickets/{id}/threads` | technician/admin | Add a public or internal thread |
| POST | `tickets/{id}/status` | technician/admin | Change a ticket status |
| POST | `tickets/{id}/attachments` | technician/admin | Store a base64 attachment |
| GET | `statuses` | read | Supported module statuses |
| GET | `priorities` | read | Native severity dictionary |
| GET | `categories` | read | Native category dictionary |

## Pagination and filters

Ticket list parameters:

- `limit`: 1-1000, default 100
- `offset`: zero or greater, default 0
- `filter`: `all`, `unresolved`, `unassigned`, `mine`, or `closed`

## Idempotency

Write endpoints accept `idempotency_key` in the JSON body or `Idempotency-Key` in the HTTP header. Keys are limited to 128 characters.

The server:

1. Atomically claims a new key.
2. Executes the operation once.
3. Stores the response for replay.
4. Returns the same response for the same route and payload.
5. Returns `409` for route or payload conflicts.
6. Releases the claim if the operation fails.

## Attachments

Allowed extensions:

`pdf`, `png`, `jpg`, `jpeg`, `gif`, `txt`, `csv`, `doc`, `docx`, `xls`, `xlsx`, `zip`, `mp4`, `mov`

Maximum size: 10 MB.

The API validates the filename, extension, and size. It stores content beneath the native Ticket document directory.

Downloads go through Dolibarr core, not this module. In Dolibarr 20.0.2, core does not limit ticket file downloads by third party: an external user with the ticket read right can download a file from another ticket if they know its ref and file name.

## Migration endpoints

| Method | Path | Access | Purpose |
|---|---|---|---|
| POST | `import/supportcandy/dry-run` | migrate | Read-only migration preview |
| POST | `import/supportcandy/run` | migrate | Staging-only migration |
| POST | `import/supportcandy/rollback` | migrate | Staging-only rollback |

Run mode requires `confirm_staging_run=true`. Rollback requires `confirm_staging_rollback=true`.

## Error behavior

| Status | Meaning |
|---|---|
| 400 | Invalid payload or pagination |
| 401 | Missing or invalid API key |
| 403 | Missing right or production-host migration guard |
| 404 | Ticket is absent or outside customer scope |
| 409 | Idempotency conflict or operation in progress |
| 500 | Persistence or server error |

<!-- mermaid-checked: every participant uses `participant Id as "Label"`, no \n in aliases/messages/notes, every alt/opt/loop closed by end, no `:` inside any alias -->
~~~mermaid
sequenceDiagram
    participant Client as "API Client"
    participant API as "Letsfix REST API"
    participant Auth as "Dolibarr API Access"
    participant Store as "Idempotency Store"
    participant Ticket as "Native Ticket"

    Client->>API: POST tickets with idempotency key
    API->>Auth: Resolve actor and rights
    Auth-->>API: Role and third party scope
    alt Key Already Claimed
        API->>Store: Find or claim key
        Store-->>API: Existing or in progress
        alt Existing Payload
            API-->>Client: Replay stored response
        else Conflicting Payload
            API-->>Client: 409 conflict
        end
    else Key Available
        API->>Store: Atomically claim key
        API->>Ticket: Create native ticket
        alt Ticket Created
            Ticket-->>API: Ticket reference
            API->>Store: Store completed response
            API-->>Client: 200 ticket result
        else Persistence Failed
            API->>Store: Release claim
            API-->>Client: 400 or 500 error
        end
    end
~~~

