# Mulawin FleetOps — standalone installation

This branch is a fresh-install candidate based on luis. It does not require an existing company database. Runtime installation has not yet been verified on a clean machine.

## 1. Requirements
- Windows with XAMPP, Apache and MySQL/MariaDB, PHP 8.2 or newer.
- PHP extensions: PDO MySQL, mbstring, fileinfo and curl.
- No frontend build required. Composer is only needed for developer PHPUnit tests.

## 2. Download and configure
Download this branch using GitHub Code > Download ZIP, extract and rename the folder to mulawin. Place it in C:\xampp\htdocs\mulawin. Start Apache and MySQL. Copy .env.example to .env (do not overwrite an existing installation). Create a new empty database named mulawin_v2 in phpMyAdmin with utf8mb4_unicode_ci. Set DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASS in .env to match your local server. Never commit .env.

## 3. Initialize the database
Import database/schema.sql followed by database/extension.sql into the new database, stopping on any error. Do not import every migration blindly: the baseline already records many of them.

Open PowerShell in the project directory:
```powershell
$php = 'C:\xampp\php\php.exe'
& $php scripts/migrate.php --status
```

The source baseline has 14 migration IDs not recorded in the initial SQL. On a disposable fresh database only, review the pending files, export a backup and verify restoration before enabling manual migrations. Follow the guardrails in scripts/migrate.php: set MIGRATIONS_ENABLED=1, MIGRATIONS_EXPECTED_DB=mulawin_v2, MIGRATIONS_BACKUP_VERIFIED=1 and MIGRATIONS_APPROVED_IDS to the exact comma-separated pending IDs in .env. Then run:
```powershell
& $php scripts/migrate.php --apply
& $php scripts/migrate.php --status
& $php scripts/preflight.php
```
Stop if any command fails or pending migrations remain. Do not use --force or mark a failed migration as applied. Disable MIGRATIONS_ENABLED after setup.

## 4. Create accounts
Use the CLI, which prompts for a password twice. Supply a unique valid email for each account; replace example addresses with actual ones before enabling mail.
```powershell
& $php scripts/create_user.php admin admin "Head Management" admin@example.invalid
& $php scripts/create_user.php operations_head opehead "Operations Head" opehead@example.invalid
& $php scripts/create_user.php container_wingvan_dispatcher containerday "Container Day" containerday@example.invalid Day
& $php scripts/create_user.php container_wingvan_dispatcher containernight "Container Night" containernight@example.invalid Night
& $php scripts/create_user.php car_carrier_dispatcher carday "Car Carrier Day" carday@example.invalid Day
& $php scripts/create_user.php car_carrier_dispatcher carnight "Car Carrier Night" carnight@example.invalid Night
& $php scripts/create_user.php motorpool motorpool "Motorpool" motorpool@example.invalid
& $php scripts/create_user.php purchasing purchasing "Purchasing" purchasing@example.invalid
& $php scripts/create_user.php finance finance "Finance" finance@example.invalid
& $php scripts/create_user.php billing billing "Billing" billing@example.invalid
```
Choose strong passwords. Do not use shared demo passwords on production. Keep INSTALL_TOKEN and SEED_TEST_TOKEN empty.

## 5. Open the application
Visit http://localhost/mulawin/ and sign in. Confirm each role can open its own pages and cannot access other roles' restricted pages. Configure trucks, personnel, clients, routes, rates, suppliers, inventory and budgets before running workflows. No demo transactions are required for a clean installation.

## 6. Optional integrations
Configure SMTP and ORS_API_KEY using .env.example if email and automatic route distance are needed. Keep secrets private. For internet-facing hosting, serve only public/ and use HTTPS, production credentials and private backups.

## 7. Acceptance checks
Verify preflight, no pending migrations, login/logout, role permissions, dispatch and arrival, maintenance and purchasing, finance payments, billing and analytics. These checks are required before calling this a verified release. Developer tests and migration history are retained for troubleshooting; never run destructive test suites against operational data.
