# Stage A Environment Evidence

> Store only redacted evidence; never store passwords, API keys, database passwords, or session tokens.

## Required evidence

- Dolibarr version.
- PHP version.
- Database server name and isolated database name.
- Document root and test isolation result.
- Native Ticket module state.
- Staging HTTP response snapshot.
- Timestamp and operator identity.

## Forbidden content

- Basic-auth credentials.
- Dolibarr login passwords.
- Database passwords.
- `conf.php` secrets.
- Session cookies or bearer tokens.
