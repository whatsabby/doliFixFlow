# Staging Stage A Definition — Environment and Baseline

> Scope line: Letsfix-first Dolibarr staging validation.
> Status: Draft for execution approval.

## Objective

Establish a verified, isolated Dolibarr staging baseline before module deployment or data migration.

## In scope

- Dolibarr 20.0.2 environment inventory.
- PHP, database, document-root, web, and module inventory.
- Native Dolibarr Ticket module state.
- Staging/production database and document-root isolation.
- Customer, technician, admin, and integration test-user setup.
- Baseline evidence capture.

## Out of scope

- Module installation or activation.
- SupportCandy export or migration.
- UI/API implementation changes.
- ZIP package creation.
- Production deployment or cutover.

## Inputs

- Staging URL: `https://stg.core.letsfix.es`
- Approved stage: no production coupling.
- Target Dolibarr baseline: 20.0.2.
- Native Ticket module must be enabled.

## Preconditions

- Staging access approved.
- Database and document roots isolated from production.
- Administrative access available.
- Test-role accounts available or authorized for creation.
- Secrets remain outside repository and chat records.

## Definition of done

1. Baseline inventory is complete and evidenced.
2. Native Ticket state is confirmed.
3. Staging database/document roots are confirmed isolated.
4. Test roles exist or test-role creation is documented.
5. No stage writes modify production.

## Exit gate

- [ ] Baseline inventory complete.
- [ ] Native Ticket enabled.
- [ ] Production coupling absent.
- [ ] Test roles available.
- [ ] Evidence set complete.
- [ ] Approval granted to start Stage B.
