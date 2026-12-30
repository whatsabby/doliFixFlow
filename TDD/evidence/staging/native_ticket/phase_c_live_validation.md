# Phase C Live Native Ticket Validation

> Captured: 2026-12-30
> Environment: Dolibarr 20.0.2 staging
> Stage C initial candidate: Letsfix Tickets 0.6.3. Current staging module: 0.6.6, active (19/78).
> Candidate SHA-256: `771a9c56a727b521ef29df3491c99bf03f76683cc3462b68caacafd2397baf1e`

## Native Ticket lifecycle

- Created synthetic ticket `TS2612-0001` with subject `PHASEC-STAGING-20261230-01`.
- Selected type `ISSUE`, category `OTHER`, and initial severity `NORMAL`.
- Linked staging third party `Cliente 11` (native rowid 11) and assigned staging user `Usuario 2` (native rowid 2).
- Updated severity to `HIGH` and model extrafield to `Phase C Unit Rev B`; both persisted after save.
- Native status moved from assigned (2) to in progress (3), then resolved/closed (8).
- No customer notification was enabled. Dolibarr showed no related contacts in the close flow.
- The ticket remains as a resolved synthetic staging fixture. Its public track token is intentionally omitted from this evidence.

## Extrafields and storage

- Module activation registered all nine approved fields on native Ticket extrafields:
  `device_type`, `device_brand`, `device_model`, `reception_visual_inspection`, `sc_ticket_id`, `sc_customer_id`, `sc_agent_id`, `sc_attachment_id`, `ticket_origin`.
- Dolibarr's schema view for `llx_ticket_extrafields` showed all nine columns; no custom ticket table was created.
- Synthetic values round-tripped on the native ticket and remained after a second module deactivate/reactivate cycle.
- Source metadata fields use the native ticket-management permission expression. Role-specific acceptance remains Stage D.
- `phase_c_attachment_probe.txt` (70 bytes, synthetic text only) appeared in the native Ticket Documents section after creation and remained after reactivation.
- The mapping table remains reserved for external source identity metadata; it does not duplicate native ticket fields.

## Native catalogs and compatibility

- Staging Ticket types observed: `COM`, `HELP`, `ISSUE`, `REQUEST`, `OTHER`.
- Staging category catalog observed: `OTHER`.
- Staging severity codes observed: `LOW`, `NORMAL`, `HIGH`, `BLOCKING`.
- Dolibarr 20.0.2 status constants verified against the live workflow and source: new 0, assigned 2, in progress 3, need-more-information 5, on-hold 7, closed 8, canceled 9.
- The local adapter rejects unknown status mappings. SupportCandy-to-native priority/category/status mappings remain provisional because no authorized source catalog was available.
- Dolibarr 24.x source review found the same Ticket status constants and compatible leading `ExtraFields::addExtraField()` signature. 24.x runtime was not tested.

## Follow-up validation on 0.6.6

- The global staging administrator opened the native ticket card and custom list without access denial after the all-module permission grant.
- Reopened the synthetic ticket, verified native waiting-for-comments status 5, and resolved it again to status 8.
- Confirmed the synthetic attachment and extrafield values remained present after the status cycle.
- Non-admin least-privilege behavior remains a Stage D browser test.

## Local verification

- Complete PHPUnit suite after follow-up: 144 tests, 342 assertions, passing.
- Corrected staging candidate and manifest are under `dist/staging/`.
- No production writes, source exports, or migration operations were performed.