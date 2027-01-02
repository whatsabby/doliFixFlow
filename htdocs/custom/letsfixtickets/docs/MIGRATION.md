# SupportCandy Migration

## Input

The migration planner accepts a SupportCandy export JSON object containing:

- `schema_version`
- `tickets`
- `threads`
- `attachments`
- `customers`
- `agents`
- Optional `test_fixtures`

The planner is database-independent and deterministic. It validates identities, rejects unknown statuses and orphan records, skips duplicate source identities and change-log events, and assigns no persistence before the run mode is confirmed.

## Supported mappings

| Source | Dolibarr target |
|---|---|
| Ticket | Native Ticket |
| Thread | Ticket action/thread record |
| Customer | Third party plus optional contact and external user |
| Agent | Dolibarr internal user |
| Category | Native ticket category |
| Priority | Native ticket severity |
| Attachment metadata | Mapping traceability |

## Synthetic staging identities

For staging, synthetic accounts are generated:

- Agents: `Agent 001` through `Agent 005`, with logins `sc_agent_<source_id>`
- Customers: source-based third parties and external users with logins `sc_customer_<source_id>`

Synthetic exports should use `example.invalid` addresses and anonymized names.

## Categories

The approved export categories are created as native Dolibarr ticket categories:

- `Consulta general`
- `Reparación`
- `Diagnóstico`

Category codes are prefixed with `SUPPORTCANDY_CATEGORY_`.

## Attachments

The migration import accepts attachment metadata and the same allowed extensions as the API. Binary export/import is not part of the approved metadata-only migration. It will not invent attachment content or write binary files.

## Dry-run

Use the REST route or CLI preview:

`POST /api/index.php/letsfixtickets/import/supportcandy/dry-run`

Dry-run performs no writes. It returns detected/planned/rejected counts and reconciliation information.

## Run

Run mode is restricted to an approved staging hostname and requires:

- Migration right
- `confirm_staging_run=true`
- A valid staged export

Run mode is idempotent through source identity mappings. Re-import skips existing source records.

## Rollback

Rollback requires `confirm_staging_rollback=true` and removes migration-created:

- Tickets and threads
- Third parties
- Customer contacts
- Customer external users
- Synthetic agent users
- Category rows that are no longer in use
- Migration mapping rows

Rollback refuses to delete category rows that are still referenced by native tickets.

## Limitations

- Binary attachment content is metadata-only.
- Real agent and customer mappings require an authorized production identity catalog.
- Category, agent, and customer live creation must be revalidated against the target instance.
- Production cutover requires separate approval.

