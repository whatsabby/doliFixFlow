# How native Tickets and source identities work

## Why native Dolibarr Tickets are the system of record

Letsfix Tickets does not maintain a duplicate ticket table. It extends Dolibarr's native Ticket object and uses native fields and extrafields for Letsfix-specific traceability.

This preserves Dolibarr lifecycle behavior, document storage, permission mechanisms, and native dictionaries while allowing SupportCandy history to be imported with source identities.

## Source identity mappings

The `llx_letsfixtickets_mapping` table connects source records to Dolibarr targets.

Examples:

- SupportCandy ticket `TS2612` maps to a native Ticket row.
- SupportCandy thread maps to a native action/thread row.
- SupportCandy customer maps to a Dolibarr third party, contact, or external user.
- SupportCandy agent maps to a Dolibarr internal user.

Mappings prevent re-imported tickets and identities from creating duplicates.

## Customer and staff scope

A customer is a staff-independent external actor associated with a Dolibarr third party. The API scopes list and detail operations to that third party.

Staff roles may receive broader read/write scope. Internal threads and restricted fields are masked from customer responses.

## Migration planning

The migration planner validates and classifies export records before persistence. Dry-run uses the same planning logic but does not write.

The runner then creates native categories and identities, applies mappings, imports tickets and threads, and records attachment metadata. Binary attachment content is deliberately outside the metadata-only migration decision.

## Rollback

Rollback follows source mappings back to created objects. It removes tickets, third parties, contacts, synthetic users, migration-created categories no longer in use, and mapping rows.

Categories remain protected if native tickets still reference them.

