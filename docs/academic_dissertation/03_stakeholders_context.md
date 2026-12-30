# 3. Stakeholders and Context

## Stakeholders

| Stakeholder | Main interest | Contribution |
|---|---|---|
| Letsfix management | Operational continuity and controlled migration | Approves scope, rollout, and residual risk |
| Ticketing administrators | Configuration and assignment visibility | Accepts status, role, and permission models |
| Technicians | Efficient ticket operations | Uses assignment, status, notes, diagnosis, and attachments |
| Customers | Privacy and correct access to own tickets | Requires internal-note isolation and public replies |
| Integration users | Reliable API operations | Requires stable routes, authentication, and idempotency |
| Development team | Maintainable and testable implementation | Implements and validates the module |
| Academic supervisor/reviewer | Traceability and methodological rigor | Evaluates requirements, design, evidence, and conclusions |

## Organizational context

Letsfix requires its ticket platform to support real repair operations, customer communication, internal diagnosis, spare-part states, delivery states, and historical migration. The solution must not force all operational semantics into a generic clone. Instead, it should reuse Dolibarr native objects and add only Letsfix-specific metadata and mappings.

## Dual-profile context

The project maintains an Letsfix-first profile and a generic-ready profile:

- Letsfix profile: owned brand values and letsfix-specific names.
- Generic profile: neutral module and route values for reuse or TFM demonstration.

The shared core must not contain Letsfix-specific literals in domain logic.

## Constraints

- Dolibarr 20.0.2 compatibility baseline.
- Linux/Apache/PHP/MariaDB target assumptions.
- No direct production writes during planning or local TDD work.
- Authorized and privacy-scrubbed SupportCandy exports only.
- No package release until staging and owner gates pass.
