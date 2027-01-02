# Changelog

All notable changes to this plugin are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

Custom versioning scheme (3 numbers `X.Y.Z`, not standard SemVer):
- **Z** (last number) → *fix* (🔴 red): bug fix, no new behavior.
- **Y** (middle number) → *minor* (🟡 yellow): non-breaking change or new feature. Resets Z to 0.
- **X** (first number) → *major* (🟢 green): major milestone (new complete roadmap phase). Resets Y and Z to 0.

## [Unreleased]

### Verified
- Live on staging with 0.7.1: staging-host allowlist saves, CSRF rejection on the setup page, SQL injection probes on list filters, screenshots; plus `composer audit`, PHP lint, PHPStan and an evidence privacy scan.

- Live API checks on 0.7.1: customer list/detail isolation and blocked writes, pagination edges, simultaneous idempotent replay, attachment round trip and rejected file types, XSS probe.
- Live role matrix on 0.7.1 with synthetic second-customer, read-only, technician and no-rights users.

### Security
- Replaced the staging API keys of users 5 and 6, which were still set although earlier evidence recorded them as cleared.

### Known issues
- Internal read-only users get an empty API ticket list but can open tickets that have no customer by id.
- An external user with the ticket read right can download another ticket's attachment through Dolibarr 20.0.2 core's documents API, given the ticket ref and file name.
- The module descriptor uses property names Dolibarr ignores (`language_files`, `required_by`, `conflict_with`).

## [0.7.1] - 2027-01-02

### Fixed
- Pressing Save on the setup page no longer stops with a blank page: it called the nonexistent `dol_set_const()` instead of Dolibarr's `dolibarr_set_const()`.
- The migration page no longer answers "Access denied" to administrators and to users holding the migration permission.

### Verified
- Upgrade, disable/enable, ticket list and card, setup save and migration page checked on staging with all 38 tickets preserved.

## [0.7.0] - 2027-01-02

### Fixed
- Saving the setup page no longer calls the nonexistent `verifyToken()` function or relies on `admin.lib.php` being preloaded, and the page is now restricted to administrators.

### Changed
- Rewrote the HTML user manual as a usage how-to (install, configure, ticket list, ticket card, REST API, access, troubleshooting), removing migration content and correcting which actions use native Ticket screens.

### Added
- Installation checklist to the visual HTML user manual.
- GitHub Pages deployment workflow and static index entry point for the visual user manual.
- Visual self-contained HTML user manual and its creation prompt.
- Diátaxis documentation index plus tutorial, how-to, reference, and explanation pages.
- Operator, REST API, migration, and staging operations documentation for Letsfix Tickets.
- Phase E staging REST/API route registration and live validation evidence.
- Initial Composer/PHPUnit test harness for the Phase 0 environment-safety guard.
- Fail-closed environment and native Ticket dependency preflight guards with focused tests.
- Phase 1 configuration resolver for profile, module slug, API prefix, and brand settings.
- Brand and generic profile catalogs outside core source logic.
- Phase 2 ticket status, transition, and role visibility domain rules.
- Phase 3 idempotency ledger, API conflict contracts, and ticket payload filtering.
- Phase 4 migration engine with dry-run, source identity dedupe, and resume support.
- Phase 5 fail-closed release gate for regression, security, load, checklist, and rollback readiness.
- Phase 6 Dolibarr module skeleton, descriptor metadata, lifecycle, setup page, and standard layout.
- Phase 7 native Ticket adapter, status mapping, extrafield round-trip, source identities, and document attachment preference.
- Phase 8 operational UI setup, role permissions, internal-note isolation, and list filters.
- Phase 9 REST route contract, authorization, replay, conflict, masking, and pagination behavior.
- Phase 10 staging reconciliation, resume, package-layout validation, and checksum manifest behavior.
- Dolibarr mapping DAO/table, REST API skeleton, operational ticket pages, migration CLI, and package build guard.
- Idempotent native Ticket extrafield installation and Phase C staging validation for CRUD, assignment, native catalogs, and document storage.
- Global administrators can read the custom native Ticket list; regular users remain guarded by Letsfix and native Ticket permissions.

### Changed
- _Pending_

### Fixed
- Redirect external users from Dolibarr's unfiltered native ticket messaging and agenda timelines to the authorized ticket card.
- Normalize staging package ZIP entry verification and declare custom REST API module support.
- Align API and migration attachment allowlists and report rollback mapping deletions accurately.
- Add synthetic SupportCandy agent account/mapping and native ticket category creation to staging migration planning.
- Add synthetic customer third-party, contact, and external-user creation with source identity mappings.
- Make migration rollback clean synthetic users, contacts, and migration-created categories.
- Add atomic idempotency claims for concurrent API writes, replay protection, and failed-write claim release.

## [0.0.0] - 2026-10-04

### Added
- Initialized changelog with the custom `X.Y.Z` versioning scheme.

