# Stage A Baseline Evidence

> Captured: 2026-12-30
> Staging URL: https://stg.core.letsfix.es
> Status: Read-only baseline captured; role mapping remains pending

## Environment

- Dolibarr version: 20.0.2
- Dolibarr initial/database version: 20.0.2
- Production mode setting: not production (`dolibarr_main_prod` reported 0)
- Dolibarr entity: 1
- Platform: Linux 5.10.0-45-cloud-amd64, Debian
- Architecture: x86_64
- Web server: Apache/2.4.69 (Debian), OpenSSL/1.1.1w
- Virtual host: stg.core.letsfix.es
- PHP: 8.2.35, PHP-FPM active
- Required PHP API: 20220829
- PHP display_errors: Off
- PHP memory_limit: 128M
- mbstring: loaded/enabled
- mysqli and PDO MySQL: loaded

## Database

- Engine: MariaDB 10.6.28-MariaDB-deb11
- Host: localhost
- Database name: Letsfix_dolibarr_stg
- Database user: Letsfix_dolibarr_stg
- Port: default
- Driver: mysqli
- Storage charset: utf8mb4
- Database collation: utf8mb4_general_ci
- Connection collation: utf8mb3_unicode_ci
- Socket: /run/mysqld/mysqld.sock

The database password and connection configuration are not reproduced here.

## Isolation and paths

- Web/document root: `/home/Letsfix/web/stg.core.letsfix.es/public_html/htdocs`
- Alternative document root: `/home/Letsfix/web/stg.core.letsfix.es/public_html/htdocs/custom`
- Data/document root: `/home/Letsfix/web/stg.core.letsfix.es/private/dolibarr-documents`
- Root URL: `https://stg.core.letsfix.es/htdocs`
- Database: `Letsfix_dolibarr_stg`

These values are separate from the production roots recorded in project memory. Full production-coupling proof remains pending a final configuration review.

## Native Ticket

- Module name: TICKETS
- Description: Sistema de tickets para administrar incidencias o solicitudes
- Module ID: 56000
- Module state: enabled
- Card CSS state: `info-box-module-enabled`
- Setup page: `/htdocs/admin/ticket.php`
- Module configuration includes ticket numbering, document templates, category dictionary links, and operational settings.

## Baseline gate status

- [x] Staging URL reachable and authenticated.
- [x] Dolibarr 20.0.2 confirmed.
- [x] Native Ticket module confirmed enabled.
- [x] Staging database/document roots identified.
- [ ] Full production-coupling exclusion independently reviewed.
- [ ] Test-role mapping approved.
