# Staging Stage B Definition — Module Deployment and Lifecycle

> Scope line: Letsfix-first Dolibarr staging deployment.
> Status: Stage B evidence used 0.6.2; current staging module is 0.6.6 after follow-up fixes. Negative-fixture/data-preservation gates remain open.

## Objective

Verify the external-module deployment and lifecycle path in staging without changing module state until deployment approval.

## In scope

- Descriptor source and standard external-module layout.
- Native Ticket dependency guard.
- Descriptor discovery in the staging module list.
- Activate/deactivate/reinstall lifecycle contract.
- Setup page and mapping SQL lifecycle.

## Out of scope

- Real activation or deactivation.
- File upload or server deployment.
- SQL execution.
- Ticket API behavior.
- SupportCandy migration.
- ZIP creation or publication.

## Entry gate

- [x] Stage A environment baseline recorded.
- [x] Native Ticket 56000 enabled.
- [x] Deployment access approved for the staging candidate.
- [x] 0.6.2 staging candidate hash recorded: `2bc05b83d85bbdd464fb3341cc5cf50f54a083e3dd8b088b64538f8819086659`.

## Exit gate

- [x] Descriptor discovered in staging.
- [ ] Native Ticket dependency blocks activation when absent (negative fixture not run; enabled Ticket activation is warning-free).
- [ ] Activation/deactivation/reinstall lifecycle is verified (activation/deactivation/reactivation passed; full reinstall not run).
- [x] Setup page reachable; setup configuration remains a scaffold.
- [ ] SQL mapping lifecycle verified (mapping table created and survived reactivation; table had zero rows, so data preservation is unverified).

Staging candidate: `letsfixtickets-0.6.2.zip`; SHA-256: `2bc05b83d85bbdd464fb3341cc5cf50f54a083e3dd8b088b64538f8819086659`.
