# Phase B Deployment Candidate

> Captured: 2026-12-30
> Action: initial and corrected staging candidates uploaded
> Activation: 0.6.2 active after deactivation/reactivation verification

## Package

- Initial rejected file: `letsfixtickets-staging.zip`
- Rejection 1: filename syntax did not match Dolibarr `modulename-x[.y.z].zip` convention.
- Rejection 2: top-level archive directory was `htdocs/custom/letsfixtickets/`; Dolibarr requires `letsfixtickets/`.
- Deployment candidate: `letsfixtickets-0.1.0.zip`
- Archive root: `letsfixtickets/`
- SHA-256: `84B7B130870AB2E182BDDB215CC15C77F008F4034A695B90F492207106CA0C45`
- Layout: `htdocs/custom/letsfixtickets/`
- Descriptor: `htdocs/custom/letsfixtickets/core/modules/modLetsfixTickets.class.php`

## Read-only verification

This section records the checks performed before the first activation.

- No Dolibarr activation link was selected.
- No SQL mapping table action was selected.
- No setup-page write was performed.
- Upload completed successfully in the staging external-module installer.
- Direct setup URL resolved to a disabled-module access denial.
- Descriptor/source extraction is confirmed, but activation is pending explicit authorization.

## Next gate

See `phase_b_activation_verification.md` for the corrected 0.6.2 staging result and remaining gates.

## Corrected staging candidate

- Candidate: `letsfixtickets-0.6.2.zip`
- SHA-256: `2bc05b83d85bbdd464fb3341cc5cf50f54a083e3dd8b088b64538f8819086659`
- The archive was accepted by the staging installer.
- The 0.6.2 module was activated after deactivation with no Ticket dependency warning.
- The mapping table was present after reactivation.
