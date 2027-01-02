# How to configure staging and run a SupportCandy migration

Use this guide to run an authorized, anonymized SupportCandy export into Dolibarr staging.

## Assumptions

- The export is authorized for staging use.
- The data is privacy-scrubbed or synthetic.
- The module is enabled and the migrator right is granted.
- The staging hostname is configured.

## 1. Configure the staging host allowlist

Open the module setup page and save exact staging hostname values in `LETSFIXTICKETS_STAGING_HOSTS`.

Example:

```text
stg.core.letsfix.es,staging.example.test
```

**Expected result:** Migration run and rollback are accepted only on configured staging hosts.

## 2. Run a dry-run

Send the export with the dry-run route:

```http
POST /api/index.php/letsfixtickets/import/supportcandy/dry-run
Content-Type: application/json
```

Include `export`, `offset`, and `limit` in the JSON body.

**Expected result:** The response reports planned, rejected, and reconciliation counts without database writes.

## 3. Confirm the migration plan

Review:

- Unknown statuses
- Orphan threads or attachments
- Disallowed or oversized attachments
- Unresolved customers
- Category definitions
- Agent mappings

Resolve any blocking result before running.

## 4. Run the migration

Send the same export with:

```json
{
  "confirm_staging_run": true
}
```

**Expected result:** The run creates native Tickets, threads, mappings, and approved synthetic identities once. Re-runs skip existing source identities.

## 5. Verify and, if needed, roll back

Verify ticket totals and source relationships. If rollback is required, call:

```json
{
  "confirm_staging_rollback": true
}
```

**Expected result:** Migration-created tickets, accounts, contacts, categories no longer in use, and mappings are removed or reported explicitly.

