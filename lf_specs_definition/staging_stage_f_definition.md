# Staging Stage F Definition - SupportCandy Export and Migration

> Status: Blocked on authorized staging export and approved Stage E live API validation.
> Runtime baseline: Dolibarr 20.0.2 staging.

## Objective

Validate authorized privacy-scrubbed SupportCandy exports and controlled migration behavior against the staging Dolibarr instance.

## In scope

- Catalog, customer, agent, ticket, thread, and attachment identities.
- Migration dry-run with zero persistence.
- Detected, created, updated, skipped, and failed reconciliation.
- Re-import dedupe.
- Interrupt/resume behavior.
- Parent/child relationship completeness.
- Attachment security and mapping approval.

## Safety and fixtures

- Staging only.
- No production database or document root.
- Export must be authorized and privacy-scrubbed.
- No source passwords or secrets may be stored.
- Run mode remains blocked until the owner approves a staging mapping and database target.

## Entry gate

- [ ] Stage E live REST/API validation is green.
- [ ] Authorized staging export is available.
- [ ] Staging database/documents are isolated.
- [ ] Mapping catalog is approved.
- [ ] Owner authorizes migration run mode.

## Exit gate

- [ ] Dry-run performs zero writes.
- [ ] Re-import creates no duplicates.
- [ ] Resume is deterministic.
- [ ] Parent/child relationships are complete.
- [ ] Attachment security and mapping are approved.
