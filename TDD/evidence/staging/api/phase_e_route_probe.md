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

## Remaining live gate

Upload and activate 0.6.9 in staging, disable/re-enable it if Dolibarr requires API module refresh, then re-probe the route with the approved API actor.
