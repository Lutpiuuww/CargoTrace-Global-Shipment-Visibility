# CargoTrace on Wasmer Edge

Source: [Lutpiuuww/CargoTrace-Global-Shipment-Visibility](https://github.com/Lutpiuuww/CargoTrace-Global-Shipment-Visibility). For local database setup and application access, see the [README installation guide](../README.md#local-installation--setup-guide).

Deployment is performed by the project owner. The preparation tools only build local files; they never log in, provision resources, import production data or deploy an app. Defaults are namespace `Lutpiuuww` and app name `cargotrace`; verify that the Wasmer namespace really matches that spelling, since a GitHub username does not create a Wasmer account automatically.

## What has been prepared

- Laravel 13 is retained. Composer targets PHP 8.3.4 and locks compatible Symfony 7.4 packages instead of the previous PHP 8.4+ Symfony packages.
- `deploy/wasmer/wasmer.toml` pins the official `php/php` package to `8.3.403`. It exposes only the staged app/config directories and serves `app/public` through the Laravel router.
- `app.yaml.example` requests managed MySQL in `fr-roub1`, single-request PHP instances, forced HTTPS and no shared CDN caching of account pages. Database-backed sessions/cache persist across instances; the queue runs synchronously because no worker is provisioned.
- Managed `DB_NAME` is accepted when `DB_DATABASE` is not set. Do not override Wasmer's injected database fields with local XAMPP settings.
- Proxy handling is enabled only through `TRUSTED_PROXIES`. The Wasmer profile sets `*` because its HTTP server sits behind the Edge ingress; do not copy that setting to an independently exposed origin without reviewing its proxies.
- Same-origin session authentication recognizes the current request host, including a newly assigned Wasmer host. Other tenants' origins are not automatically trusted.
- Compiled views and PDF font/temp files use writable temporary storage. Current shipment data lives in SQL, not in a packaged SQLite file. The app currently has no persistent user-file-upload workflow; adding one later requires object storage or an appropriate volume.

## 1. Build locally

Requirements: PHP 8.3+ with Composer's required extensions, Composer, Node.js and PowerShell. A local Wasmer CLI is only needed for its package check and for the owner's eventual deployment. No npm/Vite build is required for the current workspace assets; the preparation script rebuilds the CSS bundle used by the Blade shell.

For a fresh checkout, run these commands from your chosen parent directory:

```powershell
git clone https://github.com/Lutpiuuww/CargoTrace-Global-Shipment-Visibility.git
Set-Location CargoTrace-Global-Shipment-Visibility
```

If the repository is already on your computer, enter that existing checkout instead. Run all following commands from the repository root, where `artisan`, `composer.json` and `tools` are located. Your local folder may have a different name.

Build the release package:

```powershell
powershell -NoProfile -File tools/prepare-wasmer.ps1 -Namespace Lutpiuuww -AppName cargotrace
```

If the final URL is already known, append:

```powershell
-ApplicationUrl https://YOUR-ACTUAL-HOST.wasmer.app
```

Outputs:

- `build/wasmer/`: local directory for the Wasmer CLI.
- `build/cargotrace-wasmer.zip`: upload archive, with `wasmer.toml` and `app.yaml` at its root.
- `build/wasmer/checksums.json`: per-file SHA-256 values.

Verify the generated ZIP and staged file hashes before uploading:

```powershell
powershell -NoProfile -File tools/verify-wasmer.ps1
```

This read-only check verifies the manifest against staged and archived files, standard forward-slash ZIP paths, selected critical source-file freshness and exclusion of environment/database/log/key files. It does not execute the Wasmer runtime or connect to the production database.

The builder copies an explicit set of app directories, installs production dependencies into the staged directory and excludes local `.env`, databases, logs, tests, sample generators and development dependencies. It does not run migrations or seeders. Existing generated output is replaced only after checking its path and ownership marker. Do not put private files inside `build/wasmer`.

Optional local manifest check:

```powershell
wasmer package build build/wasmer --check
```

Do not deploy the entire source folder or a ZIP containing `.env`. For the prepared flow, use the generated directory/archive. Connecting the source root directly through Git auto-detection is a separate deployment configuration; the generated `build` directory is intentionally ignored by Git. No automatic GitHub deployment workflow has been added.

## 2. Prepare private settings yourself

Create a private copy of `deploy/wasmer/.env.runtime.example` named `deploy/wasmer/.env.runtime`. It is ignored by Git and excluded from the release. Set:

| Variable | Value |
| --- | --- |
| `APP_KEY` | A new deployment-specific Laravel key, kept unchanged across redeployments |
| `GROQ_API_KEY` | Your Groq API key, server-side only |
| `APP_URL` | Exact HTTPS origin assigned by Wasmer; add/update this before final launch |

Generate a key once on your own console:

```powershell
php -r "echo 'base64:'.base64_encode(random_bytes(32)),PHP_EOL;"
```

Copy that output into the private file. Do not paste it into a chat, app.yaml, README or Git. Do not rotate it each time the app is rebuilt. Copying the local development key is unnecessary for a new empty deployment; existing encrypted data would need a deliberate key-migration plan.

Wasmer supplies `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME` and `DB_PASSWORD` when its managed database is provisioned. Do not add blank or localhost versions of these to the runtime secrets file. The managed port may differ from 3306.

## 3. Deployment commands are yours to run

Use the Wasmer dashboard upload flow with the generated archive, or the CLI. Verify the namespace first. Example CLI commands, not executed by preparation:

```powershell
wasmer login
$runtimeSecrets = (Resolve-Path deploy/wasmer/.env.runtime).Path
wasmer deploy --dir build/wasmer --env-file $runtimeSecrets
```

The CLI command can publish a package and create a database as declared in app.yaml. Review the plan/charges in your account before running it. The `--env-file` option was checked in Wasmer CLI 7.5.0 help. Keep that file outside the upload directory.

Use the actual URL printed by Wasmer, not a guessed URL. Add/update `APP_URL` in the app's Environment Vars and your private runtime file. The CLI/deployment URL may receive a suffix when a name is already taken. HTTPS session cookies are enabled in the production profile.

The initial page will require the database schema and an account before normal login works. No default passwords or public demo accounts are created automatically.

## 4. Initialize or import the database separately

Create a private `deploy/wasmer/.env.release` from `.env.example` in the same directory. Fill the deployment key/URL and the database credentials from your dashboard. This file is for local release commands only: do not use it as the runtime `--env-file`, since that could overwrite managed database injection.

For a new empty database, run these yourself from the source root:

```powershell
php tools/wasmer-artisan.php deploy/wasmer/.env.release migrate --force
php tools/wasmer-artisan.php deploy/wasmer/.env.release cargotrace:create-admin
php tools/wasmer-artisan.php deploy/wasmer/.env.release cargotrace:check-deploy --database
```

For a public **demonstration** using the internal payment simulator, optionally add the example booking tariffs after migration:

```powershell
php tools/wasmer-artisan.php deploy/wasmer/.env.release cargotrace:seed-booking-rates
```

This explicit owner-run command adds example routes/prices and missing reference hubs; it does not replace existing tariffs or shipment histories. It does not create customer accounts, real transactions or a payment gateway. Administrators can instead add tariffs through **Orders & payments / Booking tariffs**. Do not run the sample command if you intend to use approved commercial rates only.

The administrator command asks for email, name and a confirmed password of at least 12 characters. It refuses to modify an existing email or promote an existing customer. Create staff/customer accounts through the administrator workspace afterward.

If preserving existing data, take and verify a backup, import it through a suitable database client/explorer, then run pending migrations. Do not run `migrate:fresh`, `db:wipe` or the transport seeders against that database. Local XAMPP records do not appear in the cloud automatically. No data export/import was performed by this preparation.

Use TLS for remote database connections. `MYSQL_ATTR_SSL_CA` accepts a trusted provider certificate-bundle path if needed. Wasmer documents a private database CA; actual trust/driver behavior must be checked against the provisioned instance. This preparation does not disable certificate verification or TLS. A local certificate path must be replaced with a valid packaged/runtime path for the hosted app; no certificate was invented or bundled.

## 5. Owner's final verification

Confirm `/up`, sign-in/logout, customer-scoped APIs, staff actions, map tiles, Groq guidance and PDF download on the assigned HTTPS URL. A fresh deployment can return healthy `/up` before database tables or keys are ready, so also run `cargotrace:check-deploy --database` and exercise actual login. The readiness command checks presence/configuration and optionally the database; it does not prove that a Groq key is valid or call the provider.

The database check now covers master data, tracking, exceptions, booking/payment tables and an active administrator. A missing optional Groq key produces an informational line rather than failing the core deployment check; the assistant still requires a valid key to answer. Also verify customer quote, test payment, invoice and staff scheduling on HTTPS. Keep the simulator notice visible: this release cannot collect actual payments.

Keep `APP_DEBUG=false`, stable APP_KEY, database session/cache drivers and secure cookies. Do not globally cache authenticated HTML/API/PDF responses. Queue/scheduled jobs are not provisioned by this profile; any future background processing needs its own worker/job configuration. A rollback of application code does not roll back database migrations.

## Verification completed locally

The 20 November 2026 release audit supersedes the earlier source-only preparation for booking features. Read [findings, fixes, final test results and remaining cloud verification](release-audit-2026-11-20.md). Rebuild from current sources before deploying; the package prepared on 17 November did not contain customer booking or its migrations.

- Composer validation passed; the lock resolves against PHP 8.3.4. Laravel remains 13.42.0.
- 84 PHP tests / 1,312 assertions passed on native PHP 8.5.12 with the updated dependencies. This includes setup-account protection, secret-free readiness output and same-origin/foreign-origin handling.
- 48 UI renderer checks, map-motion/profile and ten-language checks passed.
- Production-only package was built; Wasmer CLI 7.5.0 `package build --check` passed. No `.env`, SQL/SQLite data or logs were included by the builder.
- HTTP smoke tests ran against the staged app with native PHP and a disposable SQLite database: health, login, authenticated APIs, forwarded HTTPS, SVG/video, JavaScript-module MIME type and source-file protection passed. Test data and writable test storage stayed outside the release.
- Running the pinned PHP package under Wasmer 7.5.0 on this Windows host crashed in Wasmer's unimplemented `ProcessCputimeId` handling before the application ran. Therefore execution inside the actual Wasmer PHP runtime, its extensions, managed MySQL/TLS and cloud resource limits remain unverified. Do not interpret the native smoke tests or manifest check as a successful Wasmer Edge deployment. Validate those on the owner's deployment or a suitable Linux Wasmer test host.

No Wasmer account login, cloud provisioning, deployment, GitHub push, production migration or production-data transmission was performed.

## Official references

- [Laravel on Wasmer](https://docs.wasmer.io/edge/guides/laravel/)
- [PHP settings and concurrency](https://docs.wasmer.io/edge/guides/php/)
- [App configuration](https://docs.wasmer.io/edge/configuration/)
- [Managed database variables](https://docs.wasmer.io/edge/learn/databases/)
- [Available regions](https://docs.wasmer.io/edge/learn/regions/)
- [Secret management](https://docs.wasmer.io/edge/learn/secrets/)
- [Pinned PHP package](https://wasmer.io/php/php)
