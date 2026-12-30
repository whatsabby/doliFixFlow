# 11. Risks and Limitations

## Risks

| Risk | Impact | Mitigation |
|---|---|---|
| Native Ticket behavior differs by Dolibarr version | Import/UI/API incompatibility | Staging matrix for 20.0.2 and 24.x |
| Unknown SupportCandy field semantics | Incorrect migration | Mapping approval, representative data, dry-run |
| Source identity collision | Duplicate or wrong relationships | Source system/entity/ID registry |
| Migration interruption | Partial or repeated writes | Checkpoints, resume, reconciliation |
| Internal-note leakage | Privacy breach | Server-side filtering and role tests |
| Attachment path misuse | File leak or overwrite | Containment validation and native document storage |
| Idempotency key misuse | Replay or conflict ambiguity | Payload hash and route/operation scope |
| Package built incorrectly | Uninstallable or unsafe module | Manifest, checksum, clean staging install |
| Production coupling | Accidental writes | Fail-closed environment guard and staging-only approval |

## Limitations

- The repository does not include a live Dolibarr staging installation.
- The migration source inventory is incomplete and must be authorized/approved.
- No real HTTP endpoint was registered in a running Dolibarr environment.
- Native extrafields and API fields are not yet verified against live Dolibarr behavior.
- UI pages are currently scaffolds rather than database-backed screens.
- The migration CLI is guarded and not a production importer.
- No final distributable ZIP has been built.
- Optional Dolibarr 24.x compatibility is not yet executed.

## Residual-risk acceptance

Residual risk is accepted only through the release gate. Critical privacy, migration, and environment risks must remain blockers.
