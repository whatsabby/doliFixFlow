# Dolibarr Staging Execution Plan

> Scope: Letsfix-first Dolibarr staging, migration, validation, and package eligibility
> Status: Stage F validation passed on 0.6.17; Stages A–E and G have partial/deferred gates. Stage H candidate 0.7.1 passed an in-place upgrade and disable/enable run; clean install and owner Go/No-Go remain open.
> Branch: `feat/execution_plan_phaseH`
> Production cutover: explicitly excluded

## Objective

Provide an ordered, evidence-driven plan for converting the green local implementation into a validated Dolibarr module and, only after formal approval, a distributable package.

Execution is authorized in staging only. Production access/cutover, SupportCandy export access, release publication, and distributable ZIP creation remain excluded until their later gates.

Operator documentation:

- [Module overview](htdocs/custom/letsfixtickets/docs/README.md)
- [REST API](htdocs/custom/letsfixtickets/docs/API.md)
- [SupportCandy migration](htdocs/custom/letsfixtickets/docs/MIGRATION.md)
- [Staging operations](htdocs/custom/letsfixtickets/docs/OPERATIONS.md)

## Preconditions

Before execution begins, the following must be true:

Status: `[x]` complete; `[~]` partial or deferred (not a pass); `[ ]` not assessed or not started.

- [x] Dolibarr 20.0.2 staging instance is available.
- [x] Native Dolibarr Ticket module is enabled in staging.
- [~] Staging database and document roots are isolated from production (independent review and owner confirmation remain).
- [x] Administrative access and test user accounts are available.
- [x] Authorized, privacy-scrubbed SupportCandy exports are available.
- [~] External export and staging evidence are retained under `research/staging/` (some evidence exists; completeness/location review remains).
- [~] The final source branch is clean and all local specs 01–07 are green (clean worktree and test evidence exist; final branch/CI review remains).
- [~] The release owner has granted staging and migration approval (formal phase approvals remain to be recorded).

## Execution phases

### Stage A — Environment and baseline

1. Record Dolibarr version, PHP, database, document root, and module state.
2. Enable and inspect native Dolibarr Ticket behavior.
3. Verify staging database/document isolation.
4. Create test users for customer, technician, admin, and integration roles.
5. Capture baseline evidence.

Exit gate:

- [~] Baseline inventory exists; independent isolation review remains.
- [x] Native Ticket enabled.
- [~] No production database/document coupling detected (not independently verified).

Evidence:

- `TDD/evidence/staging/environment/`
- `TDD/evidence/staging/roles/`

### Stage B — Module deployment and lifecycle

1. Copy `htdocs/custom/letsfixtickets/` into the staging installation.
2. Verify descriptor discovery.
3. Activate with native Ticket enabled.
4. Run setup-page validation.
5. Disable, re-enable, and reinstall the module.
6. Verify SQL mapping table creation and data preservation.

Exit gate:

- [x] Descriptor activates and deactivates cleanly.
- [~] Missing native Ticket dependency blocking activation is not yet tested.
- [~] Reinstall idempotency is not yet tested on a blank or second database.
- [x] Setup page and admin permissions are reachable.

Stage B has verified activation/deactivation/reactivation and setup reachability with candidate 0.6.3. The missing-Ticket negative case and full remove/reinstall remain open.

Evidence:

- `TDD/evidence/staging/lifecycle/`
- Activation/deactivation/reinstall logs.
- Schema snapshots.

### Stage C — Native Ticket and field integration

1. Validate native Ticket CRUD and assignment behavior.
2. Create and verify approved extrafields.
3. Map status, priority, and category values.
4. Verify customer/third-party mappings.
5. Verify agent/user mappings.
6. Verify document/attachment storage.
7. Document Dolibarr 20.0.2 and optional 24.x differences.

Exit gate:

- [x] Native objects remain source of truth.
- [x] Extrafields round-trip successfully.
- [x] Source identities remain traceable through synthetic ticket metadata; source-catalog mapping remains provisional.
- [x] No custom table duplicates native data.

Evidence:

- `TDD/evidence/staging/native_ticket/`
- CRUD snapshots.
- Extrafield catalog.
- Mapping and relationship logs.

### Stage D — Operational UI and permission validation

1. Verify menus and setup page.
2. Verify list filters and detail pages.
3. Verify customer, technician, admin, and integration permissions.
4. Verify direct URL access denial.
5. Verify internal-note and restricted-field masking.
6. Capture screenshots and HTML where necessary.

Exit gate:

- [~] API role checks passed; UI checks for the authorized roles remain deferred.
- [~] API denials passed for tested unauthorized roles; direct UI denial checks remain deferred.
- [~] Customer API responses do not expose internal notes; UI verification remains deferred.
- [~] API behavior is evidenced; full UI behavior against the phase contract remains unverified.

Evidence:

- `TDD/evidence/staging/ui/`
- Permission matrix report.
- Screenshots and direct-access logs.

### Stage E — REST/API live validation

1. Register and discover the `letsfixtickets` routes.
2. Verify authentication and role permissions.
3. Exercise ticket and thread/status/attachment operations.
4. Verify idempotency replay and conflict behavior.
5. Verify pagination and error contracts.
6. Verify internal-note masking in live responses.

Exit gate:

- [x] Live routes authenticate and authorize for tested roles.
- [x] Write replay is duplicate-safe under simultaneous replay.
- [x] Tested `400`, `403`, and `409` behavior is deterministic.
- [~] Ticket API payloads are isolated; Dolibarr's native documents API permits cross-customer ticket-file downloads.

Evidence:

- `TDD/evidence/staging/api/`
- Request/response snapshots.
- Replay and conflict logs.

### Stage F — SupportCandy export and migration validation

> Status: Prepared on `feat/execution_plan_phaseF`; Stage E live validation passed on 0.6.14 (see TDD/evidence/staging/api/phase_e_live_validation.md); Stage F passed on 0.6.17 with the authorized anonymized export (see TDD/evidence/staging/migration/phase_f_live_validation.md).

1. Obtain and inventory authorized staging exports.
2. Validate catalog, customer, agent, ticket, thread, and attachment identities.
3. Run migration dry-run without persistence.
4. Reconcile detected/created/updated/skipped/fail counts.
5. Resolve blocking mappings or reject the batch.
6. Run a controlled staging migration.
7. Re-import the same history and verify dedupe.
8. Interrupt and resume a controlled batch.
9. Verify successful and failed record reconciliation.

Exit gate:

- [x] Dry-run performs zero writes.
- [x] Re-import creates no duplicates.
- [x] Resume is deterministic.
- [x] Parent/child relationships are complete.
- [x] Attachment security and mapping are approved.

Evidence:

- `TDD/evidence/staging/migration/dry-run/`
- `TDD/evidence/staging/migration/reconciliation/`
- `TDD/evidence/staging/migration/dedupe/`
- `TDD/evidence/staging/migration/resume/`

### Stage G — Security and regression

1. Run internal-note leakage checks.
2. Run unauthorized direct-access checks.
3. Run attachment MIME/size/path checks.
4. Run sensitive-field and migration-log scans.
5. Run the complete local PHPUnit suite.
6. Run live staging smoke/regression checks.
7. Record residual risks.

Exit gate:

- [~] Security validation is partial; a cross-customer attachment-download issue remains open.
- [x] Local suite is green.
- [~] Staging smoke/regression evidence exists; UI role checks and follow-up validation remain.
- [~] Residual risks are recorded but not yet owner-assessed (`TDD/evidence/regression/phase_g_regression.md`).

Evidence:

- `TDD/evidence/staging/security/`
- `TDD/evidence/regression/`
- Residual-risk record.

### Stage H — Package eligibility and owner decision

This stage does not start until Stages A–G are green.

1. Freeze the source commit.
2. Validate required package paths and forbidden paths.
3. Build the ZIP only after explicit owner authorization.
4. Generate the build manifest and SHA-256 checksum.
5. Verify the ZIP layout and checksum.
6. Install the ZIP in a clean staging instance.
7. Run install/enable/disable/reinstall validation.
8. Run final Go/No-Go evaluation.

Exit gate:

- [x] Package layout valid.
- [x] SHA-256 matches the built ZIP.
- [ ] Clean staging install succeeds (0.7.1 passed as an in-place upgrade with disable/enable; no blank instance is available).
- [ ] Owner signs the Go/No-Go record.

Evidence:

- `TDD/evidence/staging/package/`
- ZIP manifest.
- SHA-256 checksum.
- Install/reinstall logs.
- Formal Go/No-Go record.

## Branch strategy

- Planning branch: `feat/staging-execution_plan`
- Implementation branches: `feat/staging/<stage>-<name>`
- Package branch: only after owner approval.
- Production cutover: separate branch and explicit authorization.

## Stop conditions

Stop and return to the phase/TDD gate if:

- Staging is not isolated from production.
- Native Ticket behavior does not match the approved contract.
- Authorized export or privacy approval is missing.
- Mapping or migration identity is ambiguous.
- Any dry-run produces persistence.
- Re-import creates duplicates.
- Internal notes or restricted fields leak.
- Package layout or checksum is invalid.
- Release owner has not approved the phase.

## Package eligibility

A ZIP may be created only after:

- Stages A–G are green.
- Stage H package validation is green.
- Formal owner Go/No-Go approval exists.

No production deployment or publication is included in this plan.
