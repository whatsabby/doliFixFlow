# 6. Research Methodology and TDD

## Methodology

The project follows an iterative, evidence-oriented development methodology:

1. Phase definition.
2. TDD specification approval.
3. Red test execution.
4. Minimum implementation.
5. Green test execution.
6. Refactor.
7. Full-suite evidence.
8. Phase closure.

## TDD convention

Each phase has:

- A phase definition file.
- A `TDD_F*.md` file.
- Fixtures and Given/When/Then cases.
- Green criteria.
- Evidence requirements.
- Entry and exit gates.

## Red/green workflow

A red test demonstrates missing behavior or a failing contract. Implementation is limited to the behavior required to turn that test green. Broad implementation is deferred until the focused evidence is established.

## Evidence separation

The repository uses two evidence types:

| Evidence type | Meaning |
|---|---|
| Unit evidence | PHPUnit behavior in the local repository |
| Staging evidence | Runtime behavior in a real Dolibarr environment |

No unit result is presented as proof of live Dolibarr activation.

## Evidence paths

- Standard phases: `TDD/evidence/F0/` through `TDD/evidence/F10/`.
- Local prerequisite specs: `TDD/evidence/spec_01/` through `TDD/evidence/spec_07/`.
- Live staging evidence: `TDD/evidence/staging/<stage>/`.

## Local verification commands

```powershell
php .\vendor\bin\phpunit --configuration phpunit.xml.dist
php .\vendor\bin\phpunit --configuration phpunit.xml.dist --filter TestName
```

For JUnit evidence:

```powershell
php .\vendor\bin\phpunit --configuration phpunit.xml.dist --log-junit TDD\evidence\spec_07\phpunit.xml
```

## Limitations of the methodology

The local TDD suite proves source behavior and contracts, but it does not prove:

- Dolibarr 20.0.2 runtime compatibility.
- Live SQL schema behavior.
- Real HTTP authentication.
- SupportCandy export accuracy.
- Live UI rendering.
- Real package installation.
