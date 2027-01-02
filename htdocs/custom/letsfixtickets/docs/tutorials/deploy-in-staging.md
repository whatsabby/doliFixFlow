# Deploy Letsfix Tickets in staging

In this tutorial, you will install the Letsfix Tickets module in staging and verify that the native Ticket integration is visible.

## Prerequisites

- Dolibarr staging 20.0.2 or compatible
- Native Dolibarr Ticket module enabled
- Administrator access
- The Letsfix Tickets staging ZIP

## 1. Upload the package

Upload `letsfixtickets-<version>.zip` through the Dolibarr module deployment interface.

**Expected result:** The archive is visible in module deployment and contains a top-level `letsfixtickets/` directory.

## 2. Enable the module

Open the module list and enable Letsfix Tickets.

**Expected result:** The module is listed as enabled, and no missing-Ticket dependency error appears.

## 3. Open setup

Open `custom/letsfixtickets/admin/setup.php`.

**Expected result:** The setup page renders and shows the migration staging-host allowlist field.

## 4. Configure staging hosts

Enter the exact staging hostnames separated by commas, for example:

```text
stg.core.letsfix.es
```

Save the configuration.

**Expected result:** The staging-host constant is retained after the page reloads.

## 5. Verify module pages

Open:

- The Letsfix ticket list
- A native Ticket detail/card
- The migration page

**Expected result:** Authorized users receive HTTP 200 responses and no PHP fatal or parse errors.

You now have a deployed staging module. For migration operations, continue with [Configure staging and run a migration](../how-to/run-supportcandy-migration.md).

