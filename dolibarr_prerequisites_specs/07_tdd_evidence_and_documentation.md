# 07 — TDD Evidence and Documentation Refactor

> Status: Green — local implementation complete (2026-12-30)
> Scope: test evidence, naming, and documentation governance
> Staging required: no

## Objective

Keep local implementation and all future phases consistent with the repository TDD and evidence conventions.

## Required implementation

- One phase definition and TDD file per implementation slice.
- Red test execution before implementation.
- Green test execution after implementation.
- Refactor only after the green state is demonstrated.
- Full-suite evidence after phase closure.
- Console and JUnit evidence under `TDD/evidence/F*/`.
- Status updates in changelog and project memory.
- No placeholder claims of live staging success.

## TDD contract

- A missing implementation produces a reproducible red run.
- A local defect is repaired and rerun without widening scope.
- Full-suite execution is recorded after the focused slice is green.
- Evidence files contain tests, assertions, failures, and run metadata.
- Documentation distinguishes unit evidence from live staging evidence.

## Evidence

- `phpunit.log`
- `phpunit.xml`
- Phase definition and TDD artifact
- Changelog entry
- Project-memory checkpoint
- PHPUnit/JUnit evidence: `TDD/evidence/spec_07/phpunit.log`, `TDD/evidence/spec_07/phpunit.xml`.

## Staging dependency

None. Live evidence must be added separately and never substituted for local PHPUnit evidence.
