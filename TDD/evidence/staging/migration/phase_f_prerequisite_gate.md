# Phase F Migration Prerequisite Gate

> Captured: 2026-12-31
> Branch: `feat/execution_plan_phaseF`
> Environment: staging only

## Local prerequisites verified

- Migration unit tests cover zero-write dry-run, source identity rejection, re-import dedupe, stale resume offsets, and resume continuation.
- Migration run mode is fail-closed until an approved staging database and mapping catalog are supplied.
- The repository contains SupportCandy discovery/bulk-export SQL helpers, but no authorized staging export data.

## Live blockers

- Stage E live route validation is not green.
- No `research/staging/` export inventory exists.
- No approved mapping catalog or privacy-scrubbed representative export is available.
- No staging migration database/documents approval artifact exists.

## Decision

Stage F is prepared but not executed. Live migration run mode must remain blocked.
