# TDD_STAGING_C — Native Ticket and Field Integration

> Phase: Staging C
> Branch: `feat/execution_plan_phaseC`
> Status: Stage C validation complete on Dolibarr 20.0.2; current staging module 0.6.6. Source-system mapping approval remains external.
> Source: `lf_specs_definition/staging_stage_c_definition.md`

## Objective

Validate the native Ticket path in Dolibarr 20.0.2 and install only the approved Letsfix repair/source extrafields on native tickets.

## Test fixtures

- Synthetic ticket subject prefix: `PHASEC-STAGING-`
- Native third party: staging customer fixture, no email notification.
- Native assignee: staging internal user fixture.
- Attachment: synthetic text file with no customer data.
- Source IDs: synthetic `PHASEC-*` values only.

## Given/When/Then

1. Given the 0.6.3 staging candidate, when the module is reactivated, then the nine approved fields are registered on native `ticket` extrafields without creating a parallel ticket store. Follow-up permission/list fix is active in 0.6.6.
2. Given a synthetic native ticket, when the Ticket UI creates, assigns, updates, and closes it, then the native record, third-party link, and assigned user remain authoritative.
3. Given supported extrafield values, when the ticket is saved and reopened, then values round-trip unchanged.
4. Given the staging native catalogs, when type/category/severity values are selected, then stored codes match the catalog; unknown source mappings are rejected rather than defaulted.
5. Given a synthetic attachment, when attached to a ticket, then it is stored and shown through Dolibarr's native ticket document mechanism.
6. Given repeated module activation, when extrafields already exist, then definitions are not duplicated and existing values remain intact.

## Local implementation checks

- [x] Correct native Ticket status constants in the unit adapter contract.
- [x] Add idempotent native Ticket extrafield installer and package it with the module.
- [x] Full local PHPUnit suite passes: 144 tests, 342 assertions.
- [x] 0.6.3 staging candidate built and checksummed.

## Staging checks

- [x] Install and reactivate 0.6.3; verify extrafield definitions and repeat activation.
- [x] Native ticket create/read/update/assign/in-progress/resolve round-trip.
- [x] Customer and agent relationships verified with staging objects.
- [x] Extrafield values round-trip on the native ticket and survive reactivation.
- [x] Synthetic attachment stored and visible through native ticket documents.
- [x] Capture catalog/compatibility evidence; 24.x source reviewed, runtime untested.

Evidence: `TDD/evidence/staging/native_ticket/phase_c_live_validation.md`.

## Safety boundaries

- No production access or writes.
- Do not enable real notifications or send mail.
- Do not use real SupportCandy identifiers or exports.
- Keep synthetic staging fixture IDs and ticket references in redacted evidence only.
- Do not start Stage D or migration execution.