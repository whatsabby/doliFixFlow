# Runtime options

## Dolibarr constants

| Name | Type | Default | Description |
|---|---|---|---|
| `LETSFIXTICKETS_STAGING_HOSTS` | comma-separated text | empty | Exact hostnames where migration run and rollback are allowed |

## API pagination

| Parameter | Type | Default | Limits |
|---|---|---:|---|
| `limit` | integer | `100` | `1`-`1000` |
| `offset` | integer | `0` | Zero or greater |

## API filters

| Filter | Meaning |
|---|---|
| `all` | Permitted tickets |
| `unresolved` | Tickets not closed or canceled |
| `unassigned` | Unresolved tickets without an assignee |
| `mine` | Tickets assigned to the actor |
| `closed` | Closed or canceled tickets |

## Module rights

| Right | Maximum scope |
|---|---|
| `read` | Read permitted tickets |
| `write` | Add or update permitted tickets |
| `admin` | Administrative ticket operations |
| `migrate` | Run and roll back migrations |

## Attachment limits

| Setting | Value |
|---|---|
| Maximum size | 10 MB |
| Allowed extensions | `pdf`, `png`, `jpg`, `jpeg`, `gif`, `txt`, `csv`, `doc`, `docx`, `xls`, `xlsx`, `zip`, `mp4`, `mov` |

## Idempotency

| Setting | Value |
|---|---|
| Key source | JSON `idempotency_key` or `Idempotency-Key` header |
| Maximum key length | 128 characters |
| TTL | 24 hours |

