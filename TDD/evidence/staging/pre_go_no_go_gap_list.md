# Pre Go/No-Go gap and closure list (module 0.7.1)

> Review date: 2027-01-02
> Live checks on 0.7.1: [security/live_checks_0.7.1.md](./security/live_checks_0.7.1.md)
> Source commit at original review: `8ea211d`
> This file distinguishes implemented changes, evidenced/closed items, live-manual checks, and owner decisions.

## Status legend

- **[IMPLEMENTED]** — code and focused tests added in the current worktree.
- **[CLOSED]** — already evidenced and no further implementation work is identified.
- **[PARTIAL]** — partly evidenced or deferred; remaining work is still open and this status is not a pass.
- **[PENDING-LIVE]** — not started; requires signed staging access or execution against Dolibarr.
- **[OWNER-DECISION]** — implementation can be completed only after an explicit owner choice.
- **[PENDING-DOC]** — evidence or documentation update remains.
- **[B]** — recommended blocking item.
- **[R]** — residual risk requiring owner assessment or a later implementation.
- **[D]** — documentation/bookkeeping only.

## Implemented in the current worktree

These items changed on 2027-01-02:

- **[IMPLEMENTED] [R]** Migration attachment allowlist is aligned with the API allowlist: `mp4` and `mov` are accepted by both.
- **[IMPLEMENTED] [R]** Migration run guard accepts exact hostnames from the Dolibarr setting `LETSFIXTICKETS_STAGING_HOSTS`; the legacy `stg.` fallback remains only when no allowlist is configured.
- **[IMPLEMENTED] [R]** Setup page now saves and displays the staging-host allowlist through Dolibarr constants and CSRF-token validation. It is no longer a scaffold.
- **[IMPLEMENTED] [R]** Rollback now counts matching mapping rows before deletion and reports `mappings_deleted` accurately.
- **[IMPLEMENTED] [R]** Rollback now removes mapped synthetic agent/user accounts, customer contacts/users, and migration-created category rows; category rows remain protected while in use.
- **[IMPLEMENTED] [R]** API idempotency now claims keys atomically before execution, blocks in-progress replay, persists completion, and releases claims after failed writes.
- **[IMPLEMENTED] [R]** Migration planner now exposes synthetic agent identities and native category definitions; the runner creates synthetic Dolibarr agent users and assigns the first agent as ticket assignee.
- **[IMPLEMENTED] [R]** Dry-run recognizes approved category definitions that run mode creates.
- **[IMPLEMENTED] [D]** [STAGING_EXECUTION_PLAN.md](/f:/repos/doliFixFlow/STAGING_EXECUTION_PLAN.md) status and branch fields were refreshed.
- **[IMPLEMENTED] [D]** [CHANGELOG.md](/f:/repos/doliFixFlow/CHANGELOG.md) records the allowlist and rollback fixes.

Validation:
- Syntax checks passed for all changed PHP entry points.
- Focused remediation tests passed.
- Full PHPUnit suite: 170 tests / 469 assertions passed.

## 1. Plan checkboxes and stale status — [D]

- **[CLOSED]** `STAGING_EXECUTION_PLAN.md` status line now says Stage F/G passed and Stage H is pending owner approval.
- **[CLOSED]** Stage F and G evidence is present and 0.6.17 package evidence is present.
- **[PARTIAL]** Preconditions remain to be ticked in the plan even though staging availability, native Ticket, isolation, export, and evidence are described elsewhere.
- **[PARTIAL]** Stage A exit gate is evidenced but has not been normalized to checked boxes.
- **[PARTIAL]** Stage C/D exit gate is partially evidenced; remaining role checks are listed in section 4.
- **[CLOSED]** Stage E exit gate evidence exists in `TDD/evidence/staging/api/phase_e_live_validation.md`.
- **[PARTIAL]** Stage B exit gate remains open for missing-Ticket and clean-reinstall checks.
- **[PENDING-DOC]** Re-run the PHPUnit suite after ticking plan boxes and retain a fresh evidence log for specs 01-07.

## 2. Stage A environment and role setup — TDD_STAGING_A.md

- **[PARTIAL] [B]** (Deferred) Independently review staging/production isolation across database, document root, SMTP, cron, and webhooks.
- **[PARTIAL] [B]** (Deferred) Record owner confirmation of isolation authorization and secret-handling acknowledgement.
- **[CLOSED] [R]** Synthetic customer, read-only, technician, and no-rights users created and documented in [security/live_checks_group_b_0.7.1.md](./security/live_checks_group_b_0.7.1.md).
- **[PARTIAL] [D]** (Deferred) Record formal approval for Stage B.

## 3. Stage B lifecycle — TDD_STAGING_B.md

- **[PARTIAL] [B]** (Deferred) Disable the native Ticket module and verify activation is blocked with a clear dependency error.
- **[PARTIAL] [B]** (Deferred) Perform install/enable/disable/reinstall against a blank or second staging database.
- **[PARTIAL] [R]** (Deferred) Capture representative mapping and idempotency row counts across disable/re-enable and upgrade cycles.
- **[CLOSED] [R]** `LETSFIXTICKETS_STAGING_HOSTS` saved and persisted live on 0.7.1.
- **[PARTIAL] [R]** (Deferred) Test uninstall/remove behavior and document whether custom mapping tables are retained or removed.

## 4. Stage D UI and roles — TDD_STAGING_D.md

- **[PARTIAL] [B]** (Deferred) Re-authenticate customer user 6 and verify the custom module list.
- **[PARTIAL] [B]** Second customer added; cross-customer access denied in the API. The direct UI check needs a sign-in as that user.
- **[PARTIAL] [B]** Users missing read, write, and admin rights are denied in the API; UI denial not run. There is no separate migrate right.
- **[CLOSED] [R]** Technician and integration (API key) role matrix passed in the API.
- **[CLOSED] [D]** 0.7.1 screenshots captured for list, card, setup, and migration pages.

## 5. Stage C and E API checks

- **[OWNER-DECISION] [B]** Attachment upload/download round trip passed live, but customer isolation failed: an external user can download another ticket's file through Dolibarr core's documents API. See [security/live_checks_group_b_0.7.1.md](./security/live_checks_group_b_0.7.1.md).
- **[CLOSED] [R]** Simultaneous replay with the same idempotency key created one thread only.
- **[PARTIAL] [R]** Invalid API keys are rejected with 401; no rate limiting or lockout was observed in 30 attempts.
- **[CLOSED] [R]** Technician and integration key paths passed live.
- **[CLOSED] [D]** Live pagination/filter edge cases passed.

## 6. Stage F migration

- **[CLOSED]** Dry-run, resume, dedupe, relationships, rejection cases, and staging migration evidence passed.
- **[OWNER-DECISION — ACCEPTED: METADATA ONLY] [B]** Attachment binaries are absent from the export. The owner accepted metadata-only migration on 2027-01-02; binary content is not required for Go/No-Go.
- **[IMPLEMENTED + OWNER-DECISION — ACCEPTED: CREATE AND MAP ACCOUNTS] [B]** Synthetic Dolibarr agent account creation and source-agent mapping are implemented and unit-covered. Synthetic staging accounts `Agent 001`–`Agent 005` will be used; live staging execution remains pending.
- **[IMPLEMENTED + OWNER-DECISION — ACCEPTED: CREATE NATIVE CATEGORIES] [R]** Native Dolibarr category creation is implemented from SupportCandy values for staging and production. Export inventory: `Consulta general`, `Reparación`, and `Diagnóstico`. Live creation is pending.
- **[IMPLEMENTED] [R]** Rollback mapping count reporting is fixed in code and covered locally; live revalidation remains desirable.
- **[IMPLEMENTED] [R]** Migration and API attachment allowlists are aligned.
- **[IMPLEMENTED] [R]** Exact staging host allowlisting is implemented; legacy `stg.` behavior remains as fallback.
- **[PARTIAL] [R]** (Deferred) Validate a separate authorized production-like run path and the volume/timing behavior of a full export.
- **[PARTIAL] [R]** One anonymized 35-ticket export passed live; large-volume and additional malformed-export cases remain.
- **[IMPLEMENTED + OWNER-DECISION — ACCEPTED: THIRD PARTIES, CONTACTS, AND EXTERNAL USERS] [R]** Synthetic customer third parties, contacts, and external users are implemented and unit-covered. Synthetic/anonymized identities are used for staging; live creation and identity/privacy review remain pending.
- **[OWNER-DECISION — ACCEPTED: KEEP ALL] [D]** Keep the 35 imported staging tickets and fixture ticket 73 with its fixture data before final install testing. Recorded on 2027-01-02.

## 7. Stage G security and residual risk

- **[CLOSED]** Internal-note leakage, attachment validation, sensitive-field scans, local suite, and staging smoke evidence passed.
- **[OWNER-DECISION — ACCEPTED: REQUIRE REMEDIATION] [R]** Residual risks are not accepted for staging or release; remaining blocking risks must be remediated and revalidated before Go/No-Go. Decision recorded on 2027-01-02.
- **[PARTIAL] [B]** Users 5 and 6 still had API keys. Both were replaced with unrecorded values on 2027-01-02; emptying the fields needs a database update by the owner.
- **[CLOSED] [R]** Composer audit, `php -l`, and PHPStan run; no advisories or security findings.
- **[PENDING] [R]** Module descriptor uses property names Dolibarr ignores (`language_files`, `required_by`, `conflict_with`).
- **[CLOSED] [R]** CSRF on the setup page and SQL injection on list filters passed live.
- **[CLOSED] [R]** XSS probe in thread content did not execute on the module or native ticket pages.
- **[OWNER-DECISION] [R]** Internal read-only users get an empty list but can open tickets that have no customer. Decide whether they see all tickets or none.
- **[OWNER-DECISION — ACCEPTED: CURRENT RESTRICTED SET] [R]** Keep the current restricted-field set visible to staff, including `ip_address`; customer masking remains unchanged. Recorded on 2027-01-02.
- **[PARTIAL] [R]** Privacy scan passed for emails, phones, DNI/NIE, IBAN, IPs, and tokens; personal names still need a manual review.

## 8. Stage H package and release

- **[PARTIAL] [B]** Package layout, checksum, and in-place staging reinstall evidence pass. Owner signature is held pending required remediation due to the 2027-01-02 residual-risk decision.
- **[PENDING-LIVE] [B]** Install the final rebuilt ZIP on a blank or second staging instance and capture install/enable/disable/reinstall logs.
- **[PENDING-DOC] [R]** Tag the frozen commit and rebuild the manifest/ZIP from that commit for a reproducible checksum.
- **[PARTIAL] [R]** CHANGELOG and package behavior exist; release notes, upgrade/rollback procedure, and version policy need a final review.
- **[IMPLEMENTED] [R]** Non-academic module documentation now covers the overview, REST API, migration, roles, limits, setup, upgrade, rollback, and staging operations.
- **[PENDING-LIVE] [R]** Merge or review the Stage F branch and record CI/test results.
- **[OWNER-DECISION — ACCEPTED: PRODUCTION SEPARATE] [D]** Production cutover remains a separate, explicitly authorized approval outside staging package eligibility. Recorded on 2027-01-02.

## Suggested closure order

1. Complete and check off the stale plan/documentation items.
2. Complete live role/UI fixtures and clean-second-instance lifecycle validation.
3. Record owner decisions for attachments, agents, categories, customer mapping, residual risks, and staging cleanup.
4. Run final dependency/security scans and retain the evidence.
5. Rebuild the final tagged package and close the Go/No-Go record.
