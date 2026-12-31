# Stage E live validation — 0.6.14 (staging only)

Candidate: `dist/staging/letsfixtickets-0.6.14.zip`, SHA-256 `d7b9e1eae25da9b9a79e77ba84002f881a107dde44ab7a3e493f18b7700f03f7`.
Target: `https://stg.core.letsfix.es/htdocs/api/index.php/letsfixtickets/` (synthetic data only).
API keys were generated temporarily for admin (user 5) and the customer fixture (user 6), used only inside the authenticated browser session, and cleared afterwards. No key is recorded here.

Persistence: native Dolibarr `llx_ticket` (+ actioncomm threads, ticket documents dir); idempotency in `llx_letsfixtickets_idempotency` (24h TTL).

| Check | Result |
|---|---|
| No key / invalid key | 401 |
| GET statuses / priorities / categories (admin) | 200 (8 / 4 / 1 items) |
| limit=0, offset=-1, filter=bogus | 400 |
| POST tickets without idempotency key | 400 |
| POST tickets (key K) | 200, ticket id 2 `TS2612-0002` |
| Replay K, same payload | 200, identical response, no new ticket |
| K with different payload | 409 |
| K on a different route | 409 |
| Thread public / internal | 200 / 200 |
| Status `in_progress`, `closed` | 200 / 200; `bogus` -> 400 |
| Attachment `note.txt` / `bad.exe` | 200 / 400 |
| Admin detail | 2 threads (1 internal), `internal_notes` present, 1 attachment |
| Customer detail | 1 thread (0 internal), no `internal_notes`, internal text absent |
| Customer list | only own thirdparty tickets |
| Customer POST tickets / status | 403 / 403 |
| Filter `closed` after close | total 1 |

Findings fixed during validation: module reset needs `confirm=yes`; native `Ticket::create` needs `ref = getDefaultRef()`.
Not yet covered: import dry-run/run routes (Stage F).
