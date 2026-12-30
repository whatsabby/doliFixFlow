# 8. SupportCandy Migration Strategy

## Migration principles

1. Read-only discovery and dry-run are mandatory.
2. Source identities are preserved separately for each entity type.
3. Native Dolibarr entities are targets, not source copies.
4. Customer and agent mappings precede ticket relationships.
5. Parent tickets precede threads and attachments.
6. Public and internal thread types are explicitly classified.
7. Re-import must deduplicate without overwriting ambiguous target data.
8. Interrupted batches must resume without duplicate writes.
9. Sensitive fields are excluded or privacy-approved.

## Migration sequence

```text
1. Catalogs
2. Customers
3. Agents
4. Tickets
5. Threads
6. Attachments
```

## Identity model

Identity keys use:

- `source_system`
- `source_entity`
- `source_id`

Examples:

- `supportcandy/ticket/101`
- `supportcandy/customer/900`
- `supportcandy/agent/44`
- `supportcandy/thread/700`
- `supportcandy/attachment/1200`

## Target mappings

| SupportCandy entity | Proposed Dolibarr target |
|---|---|
| Ticket | Native Dolibarr Ticket |
| Customer | Third party/contact as applicable |
| Agent | Dolibarr internal user |
| Thread | Native ticket thread capability or approved extension |
| Attachment | Dolibarr document linked to ticket/thread |

## Dedupe behavior

A source identity already mapped to the same target is reused. A source identity mapped to a conflicting target is blocked or reconciled explicitly.

## Dry-run report

The report must distinguish:

- Detected records.
- Create candidates.
- Update candidates.
- Skipped records.
- Failed records.
- Duplicate risks.
- Blocking mappings.

## Resume behavior

Resume is valid only with:

- A valid batch offset or checkpoint.
- Matching source identity registry state.
- Reconciliation of already processed identities.
- Explicit partial-failure evidence.

## Privacy controls

Migration must omit or restrict:

- Authentication codes.
- IP addresses where not explicitly required.
- Browser and OS metadata.
- Unapproved miscellaneous payload fields.
- Private thread content for customer-facing views.
