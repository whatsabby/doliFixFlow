# 05 — Package Manifest and Checksum

> Status: Green — local implementation complete (2026-12-30)
> Scope: reproducible package manifest and checksum validation
> Phase dependency: 10

## Objective

Implement and test package-layout validation and integrity metadata without building or publishing a ZIP.

## Required implementation

- Required module paths and files.
- Forbidden absolute/core paths.
- SHA-256 file and archive checksum format.
- Build manifest JSON.
- Package layout validator.
- ZIP build guard requiring explicit authorization.

## TDD contract

- Missing descriptor or required directory fails validation.
- Absolute paths and core-path overrides fail validation.
- Every manifest file has a valid SHA-256 format and size.
- Checksum mismatch is rejected.
- ZIP build remains blocked without explicit owner authorization.

## Evidence

- Package layout tests.
- Manifest fixtures.
- SHA-256 mismatch fixtures.
- JUnit/XML and console logs: `TDD/evidence/spec_05/phpunit.log`, `TDD/evidence/spec_05/phpunit.xml`.

## Staging dependency

None for manifest/validation. Live ZIP install, staging compatibility, checksum verification against the archive, and owner approval remain external.
