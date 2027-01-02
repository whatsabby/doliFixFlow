# Live gap checks, group A (module 0.7.1)

Target: `https://stg.core.letsfix.es/htdocs` (Dolibarr 20.0.2), run 2027-01-02. No tickets were created, changed or deleted.

## Setup page: staging-host allowlist — pass

`stg.core.letsfix.es` was saved through the setup form, showed "Staging host allowlist saved." and was still present after reload.

## CSRF on the setup page — pass

| Request | Result | Stored value |
|---|---|---|
| POST without token | HTTP 403, "Token not provided" | unchanged |
| POST with forged token | HTTP 200, not saved | unchanged |

The migration page has no form or write action.

## SQL injection on list filters — pass

- Module list `filter` is allowlisted: `'` and `closed' OR '1'='1` fell back to `all` (38 rows). A `UNION SELECT` payload was refused with HTTP 403.
- Native list `search_all`, `search_ref`, `search_subject`, `search_track_id`: an `' OR '1'='1` payload returned 0 rows, the same as the non-matching control.
- Native list `sortfield` with a stacked `SELECT SLEEP(5)`: normal 38-row page.
- No SQL error text appeared in any response.

## API keys of users 5 and 6 — failed, then contained

- Both users still had API keys, although the Stage G records said they had been cleared.
- Cause: Dolibarr 20.0.2 keeps the old key when the edit form submits an empty field (`user/card.php`), and the Users API rejects `api_key` changes (HTTP 405).
- Containment: both keys were replaced with new random values, not recorded anywhere. The new values authenticate and a bogus key returns 401, so the previous keys are no longer valid.
- Open: the fields are **not empty**. Only a database update can empty them: `UPDATE llx_user SET api_key = NULL WHERE rowid IN (5,6);` (adjust the table prefix if different).

## Dependency and static analysis — pass with findings

- `composer audit --locked`: no security advisories.
- `php -l`: 67 module and `src/` files, no syntax errors.
- PHPStan (latest phar, level 2, Dolibarr 20.0.2 sources scanned): no security finding. Include-path, global-variable and `llxHeader` messages come from analysing outside a Dolibarr runtime.
- Open, low: `modLetsfixTickets.class.php` sets `language_files`, `required_by` and `conflict_with`; Dolibarr reads `langfiles`, `requiredby` and `conflictwith`, so these three settings are ignored.
- Low: the migration runner sets `User::$pass_encoding`, which Dolibarr 20.0.2 does not define.

## Privacy scan — pass for pattern-detectable identifiers

146 tracked text files (evidence, docs, fixtures, tests, manifests, changelog, plan). No email outside reserved example domains, no phone number, DNI/NIE or IBAN. Token and IP pattern matches were test names and the dummy `1.2.3.4`. Personal names cannot be detected by pattern and were not reviewed.

## Screenshots

In [../package/screenshots/](../package/screenshots/): ticket list and ticket card (ticket content blacked out), setup, migration.

## Note

nginx basic authentication sits in front of the staging site. API checks must send it along with `DOLAPIKEY`.
