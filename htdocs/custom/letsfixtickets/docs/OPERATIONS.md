# Letsfix Tickets Operations

## Deployment

1. Freeze the source commit and confirm the module version.
2. Build the staging ZIP with the owner-authorized package script.
3. Verify the manifest and SHA-256.
4. Install or upgrade only in staging.
5. Enable the native Ticket dependency before enabling Letsfix Tickets.
6. Verify setup, list, detail, migration, and REST route discovery.

## Staging host guard

The setup page stores `LETSFIXTICKETS_STAGING_HOSTS` as a comma-separated Dolibarr constant.

Examples:

- `stg.core.letsfix.es`
- `staging.example.test,stg.example.test`

Exact configured hostnames take precedence. If no allowlist is configured, the legacy `stg.` hostname prefix fallback remains for backward compatibility.

## Upgrade

Before upgrading:

- Back up the Dolibarr database.
- Preserve the module mapping and idempotency tables.
- Confirm native Ticket extrafields are installed.
- Disable and re-enable only in staging.
- Record mapping and idempotency row counts.

After upgrading:

- Verify module activation.
- Verify setup and migration pages return 200.
- Verify native Ticket list/detail behavior.
- Verify customer masking and staff rights.
- Verify API replay behavior.

## Rollback

Package rollback:

1. Disable the module.
2. Do not remove custom SQL tables until migration rollback and data retention are approved.
3. Restore the previous package only after database compatibility is confirmed.

Migration rollback:

1. Confirm that rollback is intended and staging-only.
2. Call the rollback route with `confirm_staging_rollback=true`.
3. Review ticket, third-party, contact, user, category, and mapping deletion counts.
4. Investigate any category `category_in_use` or object deletion failures.

## Security checks

Before Go/No-Go:

- Re-check customer internal-note masking.
- Verify cross-customer detail denial.
- Verify direct page denial for missing read rights.
- Confirm temporary API keys are cleared.
- Scan evidence and export files for personal data.
- Run dependency, vulnerability, and static-analysis checks.
- Test CSRF, XSS, SQL injection, concurrency, and invalid API-key behavior.

## Residual owner decisions

The current owner policy is:

- Attachment binaries: metadata-only.
- Agents: synthetic staging accounts.
- Categories: native staging and production category creation.
- Customers: third parties, contacts, and synthetic external users.
- Staging data: retain migrated and fixture data.
- Residual risks: remediation required before approval.
- Staff restricted fields: current field set may remain visible to staff.
- Production cutover: separate approval.

## Go/No-Go

Do not sign Go/No-Go while live remediation evidence, clean-instance installation, security checks, or owner confirmations remain incomplete.
