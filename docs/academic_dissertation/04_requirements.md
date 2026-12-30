# 4. Requirements

## Functional requirements

| ID | Requirement |
|---|---|
| FR-01 | The module shall discover and activate only as an external Dolibarr module without core patches. |
| FR-02 | Activation shall verify native Dolibarr Ticket availability. |
| FR-03 | Configuration shall support Letsfix and generic profiles. |
| FR-04 | Ticket status semantics shall be independent of profile labels. |
| FR-05 | Customer, technician, administrator, and integration role permissions shall be enforced. |
| FR-06 | Customers shall not receive internal notes or restricted fields. |
| FR-07 | Sensitive writes shall accept an idempotency key. |
| FR-08 | Repeated writes with the same key and payload shall not duplicate side effects. |
| FR-09 | Reused keys with conflicting payloads shall return a conflict response. |
| FR-10 | SupportCandy source identities shall be scoped by system and entity. |
| FR-11 | Migration dry-run shall perform no persistent writes. |
| FR-12 | Re-import shall deduplicate existing source identities. |
| FR-13 | Migration batches shall support resume and reconciliation. |
| FR-14 | Attachments shall be stored through approved Dolibarr document mechanisms. |
| FR-15 | The package shall preserve the standard external-module layout. |

## Non-functional requirements

| ID | Requirement |
|---|---|
| NFR-01 | Local behavior shall be deterministic and testable. |
| NFR-02 | Core logic shall avoid Letsfix brand literals. |
| NFR-03 | Public interfaces shall use stable response structures. |
| NFR-04 | Input validation shall fail explicitly. |
| NFR-05 | Database operations shall support transaction rollback. |
| NFR-06 | Sensitive values shall be excluded from logs and customer responses. |
| NFR-07 | Package paths shall not reference absolute or core override paths. |
| NFR-08 | Migration evidence shall include counts and source traceability. |
| NFR-09 | Unit evidence shall be separated from live staging evidence. |
| NFR-10 | Production cutover shall require formal owner approval. |

## Acceptance criteria

Acceptance is split into local and staging levels:

### Local acceptance

- Relevant red tests execute before implementation.
- Green tests pass after implementation.
- Full PHPUnit suite remains green.
- Console and JUnit evidence are stored.
- Diagnostics report no implementation errors.

### Staging acceptance

- Dolibarr 20.0.2 descriptor activation is verified.
- Native Ticket CRUD and relationships are verified.
- UI permissions and masking are verified.
- Live API replay and conflict behavior is verified.
- Migration dry-run and dedupe are verified.
- Package installation/reinstall evidence is verified.

## Traceability model

Each requirement connects to:

- A phase definition.
- A TDD artifact.
- A test class or fixture.
- PHPUnit evidence.
- A specification or staging gate.
