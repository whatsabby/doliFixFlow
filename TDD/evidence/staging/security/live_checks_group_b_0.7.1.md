# Group B live checks on 0.7.1 (2027-01-02)

Staging `stg.core.letsfix.es`, Dolibarr 20.0.2. Requests were sent from the browser with the keys of user 5 (admin) and user 6 (external customer, third party 11). No key value was recorded.

## Data created (nothing deleted or disabled)

- Fixture ticket 73: one private idempotency probe thread, one private XSS probe thread, one attachment `groupb-roundtrip-1798892842475.txt`.
- New synthetic ticket 74 with no customer and one attachment `groupb-foreign.txt`. Staging now holds 39 tickets.

## Finding: customer can download another ticket's attachment (open)

| Request as user 6 | Result |
|---|---|
| Module API `GET tickets/74` | 404 |
| Native API `GET tickets/74` | 403 |
| Native API `GET tickets?limit=100` | 200, 3 tickets, none foreign |
| Native API `GET documents/download?modulepart=ticket&original_file=<ref>/<file>` | **200 with file content** |

- Cause, from the Dolibarr 20.0.2 source: `dol_check_secure_access_document()` handles `ticket` in its generic branch, which grants access on the ticket read right and sets no third-party restriction.
- The attacker needs the ticket ref and the file name.
- It is core behaviour and also applies to attachments added through the native screens. The module stores its attachments in the same directory.
- From the source, web `document.php` uses the same check, so a signed-in external user is expected to be able to download the same way. **Not tested live.**
- Native `GET documents?modulepart=ticket&id=74` returned 500 for user 6. Not investigated.

## Passed

| Check | Result |
|---|---|
| Customer list, module API | 3 of 38 tickets, none foreign |
| Customer detail, own ticket | No restricted fields, no private threads returned |
| Customer detail, other customer's ticket and no-customer ticket | 404 |
| Customer create, thread, status, attachment, import dry-run | All 403 |
| `limit=0`, `limit=1001`, `offset=-1`, `filter=bogus` | 400 |
| Offset beyond the total | 200, no items |
| 8 simultaneous thread posts with one idempotency key | All 200, exactly 1 thread created |
| Later replay of that key / same key with another payload | 200 with no new thread / 409 |
| Attachment upload and admin download | Size and bytes matched |
| Attachments `.exe`, `.php`, `../a.txt` | 400 |
| XSS probe on ticket 73: module card, native card, native messaging | Pages returned 200, script did not run |

## Role matrix (module API)

Synthetic users created for this run, with random passwords and API keys that were not recorded: 7 `lft_test_cust2` (external, third party 86, contact 9), 8 `lft_test_ro`, 9 `lft_test_tech`, 10 `lft_test_none`. Ticket 75 was created for third party 86. Staging now holds 40 tickets.

| User (rights) | List | Ticket 73 / 74 / 75 | Create | Thread, status, attachment on 75 | Import dry-run |
|---|---|---|---|---|---|
| 6, external customer (read) | 3 | 200 / 404 / 404 | 403 (earlier run) | 403 (earlier run, on 73) | 403 |
| 7, external customer (read) | 1 | 404 / 404 / 200 | 403 | 403 | 403 |
| 8, internal read-only | 0 | 404 / **200** / 404 | 403 | 403 | 403 |
| 9, internal read and write | 40 | 200 / 200 / 200 | not run | 200 | 403 |
| 10, no ticket or module rights | 403 | 403 | 403 | 403 | 403 |

The technician run added a private thread and `role-tech.txt` to ticket 75 and set its status to in progress. User 9 also covers an integration that uses an API key. The module has no separate migrate right; import needs the admin right.

## Finding: list and detail disagree for internal read-only users (open, low)

User 8 gets an empty list but can open ticket 74, which has no customer, by id. The list filters on `t.fk_soc = 0`, which misses an empty (NULL) customer, while the detail check casts it to 0. External customers are not affected. The owner needs to decide whether internal read-only users should see all tickets or none.

## Observed, not closed

- 30 invalid API keys all returned 401 in about 138 seconds. No 429 or lockout was seen. The cause of the slowness was not determined, so rate limiting is not verified.

## Not run

- The same role checks through the UI, which need a sign-in as each test user.
- Activation with the native Ticket module disabled.
- Live migration run and rollback.
