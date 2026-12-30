# TDD_F7 — Native Ticket and Data Integration

> Phase: 7
> Track: Letsfix-first native Dolibarr Ticket integration
> Status: Green — implementation complete (2026-12-30)
> Source: `lf_specs_definition/phase_7_definition.md`

## 1) Test objective

Validate reuse of native Dolibarr Ticket and a minimal, reversible Letsfix data extension.

## 2) Scope under test

- Native Ticket CRUD and relationships.
- Status/extrafield mapping.
- Third-party/contact, user, document, and ticket relationships.
- SQL/DAO lifecycle.
- Custom versus native storage decisions.

## 3) Out of scope

- Full SupportCandy import execution.
- API endpoints.
- Operational UI completeness.

## 4) Assumptions

- Phase 6 skeleton is installed in staging.
- Native Ticket is enabled.
- Extrafields are preferred over custom tables.
- Source mappings remain unapproved until representative evidence is available.

## 5) Fixtures

- `fixture_native_ticket_create`.
- `fixture_status_mapping_catalog`.
- `fixture_extrafield_repair_data`.
- `fixture_customer_thirdparty`.
- `fixture_agent_user`.
- `fixture_attachment_document`.

## 6) Given/When/Then matrix

1. Given a valid native Ticket, when Letsfix creates or updates it, then native fields remain intact.
2. Given an approved status code, when mapped to Dolibarr, then semantic flags remain stable.
3. Given a repair extrafield set, when the ticket is saved and fetched, then values survive unchanged.
4. Given a SupportCandy customer identity, when mapped once, then it resolves to one third-party/contact relationship.
5. Given an agent identity, when mapped, then it resolves to one Dolibarr user and never assumes identity equality.
6. Given an attachment, when linked to the ticket, then it uses the native document mechanism where supported.

## 7) Negative and edge cases

- Missing status mapping.
- Conflicting extrafield definitions.
- Orphan customer/agent relationship.
- Unsupported native field replacement.
- SQL/DAO partial migration state.

## 8) Green criteria

- Native Ticket behavior is proven in staging.
- Extrafields and custom tables are uniquely justified.
- Relationships remain traceable.
- Reinstall leaves existing data intact.

## 9) Coverage target

- 100% of approved extrafields.
- 100% status mapping cases.
- All major native relationships exercised.

## 10) Risks covered/not covered

Covered: native divergence, duplicate storage, orphan relationships. Not covered: bulk migration execution and public API routes.

## 11) Evidence required

- Native CRUD snapshots.
- SQL/DAO DDL reports.
- Extrafield and relationship logs.
- 20.0.2 compatibility and 24.x review notes.

## 12) Execution order

1. Red native Ticket and extrafield tests.
2. Implement minimum Dolibarr adapters and SQL/DAO.
3. Red relationship and status mapping tests.
4. Implement mappings.
5. Refactor and rerun.

## 13) Entry/exit gates

### Entry gate

- [x] `lf_specs_definition/phase_7_definition.md` approved.
- [x] Phase 6 evidence reviewed.
- [x] Native reuse assumptions confirmed.

### Exit gate

- [x] All green criteria satisfied at unit-test level.
- [x] Evidence set complete at `TDD/evidence/F7/`.
- Live Dolibarr staging CRUD, extrafield, document, and relationship checks remain manual gates.
- Approval to move to Phase 8 TDD drafting.
