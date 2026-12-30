# Stage A Test-User Inventory

> Captured: 2026-12-30
> Status: Accounts visible; role fixture mapping pending

## Visible internal users

| User login | Display name | Status | Assigned group | Role mapping |
|---|---|---|---|---|
| stgadmin | Admin Staging | Active | Not listed as a test fixture group | Administrator, pending permission review |
| usuario2 | Usuario 2 | Active | None listed | Pending |
| usuario3 | Usuario 3 | Active | None listed | Pending |
| usuario4 | Usuario 4 | Active | None listed | Pending |

## Role fixture status

- Customer fixture: pending.
- Technician fixture: pending.
- Administrator fixture: `stgadmin` confirmed as an administrator account, but module-specific Ticket/administration rights need review.
- Integration fixture: pending.
- Customer, technician, and integration users must not be inferred from account names or absence of a group.

## Required before Stage D

- Approve a real staging inbox or password-reset mechanism for test accounts.
- Create or assign explicit test groups/permissions.
- Record customer, technician, integration, and administrator role assignments.
- Verify direct-access denial and internal-note isolation using dedicated accounts.

## Current credential decision

- `example.invalid` is not a usable credential-delivery address.
- No test accounts were created and no passwords were stored or submitted.
- Existing users remain unchanged.

## Secret handling

No password, database password, session token, bearer token, cookie, or authentication secret is recorded in this inventory.
