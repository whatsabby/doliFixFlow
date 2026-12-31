# Phase E API Route Probe

> Captured: 2026-12-31
> Environment: Dolibarr 20.0.2 staging
> Previous module: Letsfix Tickets 0.6.8
> Candidate prepared: Letsfix Tickets 0.6.9

## Probe

- URL: `https://stg.core.letsfix.es/api/index.php/letsfixtickets/tickets`
- Result before 0.6.9 deployment: HTTP 404 "Not Found".
- `/api/index.php/explorer` also returned HTTP 404 in this staging deployment.

## Source finding

The 0.6.8 descriptor declared hooks but did not declare custom API support in `module_parts`.
The 0.6.9 source descriptor now declares `'api' => 1`.

## Candidate

- ZIP: `dist/staging/letsfixtickets-0.6.9.zip`
- SHA-256: `de15e41b5b1b231ee1ff810e7d655e8f12f7be51b45ff3ce0d8866622976bd53`

## Live re-probe (2026-12-31)

- Real API root is `https://stg.core.letsfix.es/htdocs/api/index.php` (the `/api/index.php` path is intercepted by an nginx 401 gate).
- 0.6.9 ZIP was rejected by the installer: it was built with Windows PowerShell 5.1 `Compress-Archive`, which writes backslash entry names. `build_package.ps1` now writes forward-slash entries and fails on backslashes.
- Route returned 404 on 0.6.9: Dolibarr resolves `/letsfixtickets/*` to class `ucwords('letsfixtickets')` = `Letsfixtickets`; the class was `LetsfixTicketsApi`. Renamed; constructor now uses `global $db`.
- Without `@access protected` the route was reachable unauthenticated (it only returned 403 from the rights check). Class now carries `@access protected` and `@class DolibarrApiAccess {@requires user,external}`.
- Deployed candidate: `letsfixtickets-0.6.12.zip`, SHA-256 `ccf0f3085002df225838100792e7118b132403e5f7adfbe7f8845e7910e55614`.
- Result: `GET /htdocs/api/index.php/letsfixtickets/tickets` without key returns HTTP 401 (route registered, authentication enforced).

## Remaining live gate

Role API keys are required for read/403/400 checks. The current API class is a stub (empty `items`, `postTicket` returns `accepted: false`, no idempotency persistence, no payload masking), so replay, `409` and customer-masking gates cannot pass until the endpoints are implemented over native Tickets.
