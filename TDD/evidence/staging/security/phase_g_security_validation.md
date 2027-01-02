# Stage G — Security validation (staging, module 0.6.17)

Run against `https://stg.core.letsfix.es/htdocs` with temporary API keys for admin (user 5) and customer fixture (user 6, thirdparty 11). Keys were cleared afterwards and are not recorded here.

> Correction (2027-01-02): the keys had not been cleared. See [live_checks_0.7.1.md](./live_checks_0.7.1.md).

| # | Check | Expected | Result |
|---|-------|----------|--------|
| 1 | Admin creates ticket (thirdparty 11) with internal + public thread | 200 | PASS (create 200, threads 200/200) |
| 1 | Admin sees internal thread | yes | PASS |
| 1 | Customer detail contains internal marker / `internal_notes` / `ip_address` | no | PASS (1 public thread only) |
| 1 | Customer list contains internal marker | no | PASS (3 own tickets) |
| 1 | Customer GET of imported ticket of another thirdparty | 404 | PASS |
| 2 | No key / invalid key / no key on import route | 401 | PASS (401 x3) |
| 2 | Customer POST tickets / threads / status | 403 | PASS (403 x3) |
| 2 | Customer import dry-run / run / rollback | 403 | PASS (403 x3) |
| 2 | Unknown ticket id | 404 | PASS |
| 2 | Direct anonymous GET of module class files | no source | PASS (401, 574-byte error body) |
| 2 | Invalid filter / negative limit | 400 | PASS |
| 3 | `.exe` / `../../evil.pdf` / `..\evil.pdf` / `a.php.pdf.php` | 400 | PASS |
| 3 | Invalid base64 / empty content / >10 MiB | 400 | PASS |
| 3 | Valid `ok.pdf` | 200 | PASS |
| 4 | Imported-ticket detail (admin) contains api key / password | no | PASS |
| 4 | Staff view exposes restricted fields (`ip_address`, etc.) | staff only | As designed; masked for customers |
| 4 | Repo secret scan (`git grep` for API-key patterns) | none | PASS |
| - | Idempotent replay of ticket create returns same id | yes | PASS |

Findings: no critical or high findings. No code changes were required.
