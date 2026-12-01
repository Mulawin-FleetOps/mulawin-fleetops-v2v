# Mulawin FleetOps — Standalone Installation

Fresh local installation from the luis release baseline. No existing database or company records are required.

## Quick start (Windows / XAMPP)

1. Install XAMPP with PHP 8.2 or newer (PDO MySQL, mbstring and fileinfo enabled). Start Apache and MySQL.
2. Download this branch as ZIP, extract it and rename the extracted project folder to `mulawin`. Place it at `C:\xampp\htdocs\mulawin`. Verify that `public/index.php` is inside the project.
3. Open PowerShell in that folder. Copy the configuration template:
   ```powershell
   Copy-Item .env.example .env
   ```
   Only do this if .env does not already exist. Open .env and configure DB_HOST, DB_PORT, DB_USER and DB_PASS. Default XAMPP uses root with an empty password locally. Set DB_NAME to a **new, unused** database name, for example mulawin_fresh. Do not create the database in phpMyAdmin first.
4. Run the installer:
   ```powershell
   $php = 'C:\xampp\php\php.exe'
   & $php scripts/install_local.php --confirm-new=mulawin_fresh
   ```
   Match the confirmation name to DB_NAME. Enter a local password (at least eight characters, letters and digits). The installer creates the database, imports both baseline SQL files, applies only unrecorded migrations in filename order and creates the ten accounts. It refuses an existing database and never drops a database.
5. Verify:
   ```powershell
   & $php scripts/preflight.php
   & $php scripts/migrate.php --status
   ```
   Require READY and no pending migration entries. Open http://localhost/mulawin/ and log in.

## Local accounts

All ten accounts use the password entered during installation. No forced first-login password change is intended.

| Username | Role |
|---|---|
| admin | Head Management |
| opehead | Operations Head |
| containerday | Container / Wing Van Dispatcher (Day) |
| containernight | Container / Wing Van Dispatcher (Night) |
| carday | Car Carrier Dispatcher (Day) |
| carnight | Car Carrier Dispatcher (Night) |
| motorpool | Motorpool |
| purchasing | Purchasing |
| finance | Finance |
| billing | Billing |

Placeholder email addresses are used; replace them before enabling email. Shared local passwords are not suitable for production. No actual company records or demo transactions are loaded automatically.

## Initial configuration

Set up trucks, personnel, dispatcher/driver authorizations, clients, routes and rates, suppliers, inventory and budgets in the relevant workspaces. Configure user signatures as needed. Frontend libraries are included; no Node.js build is required. Composer is only for optional developer tests.

## Optional integrations

Use .env.example to configure SMTP and ORS_API_KEY for email and automatic route distances. Keep secrets outside Git. Leave INSTALL_TOKEN and SEED_TEST_TOKEN empty. Internet-facing deployment requires separate production hardening, individual credentials, HTTPS and a document root pointing at public/.

## Troubleshooting

- Existing database: select a new unused DB_NAME; do not delete an operational database.
- SQL failure: stop. The new database may be partially initialized. Inspect the error and use a different unused database for a retry; do not ignore SQL errors or mark migrations as applied manually.
- Database connection error: check MySQL is running and .env credentials/port.
- PHP error: verify PHP version and required extensions.
- Access error: check Apache configuration and project folder; protect all private directories.

## Release validation

This installer has not yet been executed against a fresh MySQL/MariaDB server in the authoring environment. Before distribution, verify both preflight commands, all ten logins, direct URL access restrictions, dispatch and arrival, motorpool/purchasing, finance, billing and analytics. Developer tests and migration history are retained for verification. Never run destructive test scripts against operational data.
