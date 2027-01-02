# Letsfix Tickets Module

Letsfix Tickets is a staging candidate module that keeps native Dolibarr Ticket objects as the system of record. It adds Letsfix role guards, source-identity mappings, a REST API, and controlled SupportCandy migration.

## Documentation types

- [Tutorial](./tutorials/deploy-in-staging.md): deploy and verify staging for the first time.
- [How-to guide](./how-to/run-supportcandy-migration.md): complete a migration task.
- [Reference](./API.md): look up API endpoints and runtime facts.
- [Explanation](./explanation/native-ticket-model.md): understand the native Ticket and mapping model.

## Package requirements

- Dolibarr 20.0.2 or compatible
- Native Dolibarr Ticket module enabled
- PHP 7.1 or newer
- MariaDB/MySQL
- An administrator with module deployment rights

## Install

1. Upload `letsfixtickets-<version>.zip` through Dolibarr module deployment.
2. Verify that the archive extracts beneath `htdocs/custom/letsfixtickets/`.
3. Enable the Letsfix Tickets module.
4. Confirm that the setup page and migration page are reachable.
5. Grant approved module rights to each role.

The module declares a dependency on the native Ticket module and will not be the source of truth for ticket records.

## Module pages

- `ticket_list.php`: authorized ticket list.
- `ticket_card.php`: detail entry point that delegates to the native Ticket card.
- `admin/setup.php`: staging-host allowlist configuration.
- `admin/migration.php`: migration rights entry point.

## Rights

| Right | Purpose |
|---|---|
| `read` | Read permitted tickets |
| `write` | Create and update permitted tickets |
| `admin` | Administrative ticket operations |
| `migrate` | Run or roll back approved migrations |

External customers should receive only approved read/write scope for their own third party.

## Staging-only migration

The migration run and rollback routes require an approved staging hostname. Configure comma-separated hostnames in setup or use the legacy `stg.` hostname fallback only while no allowlist is configured.

Production cutover is a separate authorization and is not enabled by package staging approval.

