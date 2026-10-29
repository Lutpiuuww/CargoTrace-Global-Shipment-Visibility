# CargoTrace

CargoTrace is a Laravel application for a university logistics tracking project. Mandatory requirements and delivery phases are recorded in [the planning folder](docs/planning/README.md).

CargoTrace now includes the role-aware web workspace as well as the Phase 1–4 backend. See [the Phase 5 report](docs/planning/phase-5-report.md) for implemented screens, tests, and QA limits.

## Requirements

- PHP 8.5 recommended; the current lock file requires PHP 8.4.1 or newer.
- Composer and the PHP extensions checked by `composer check-platform-reqs`.
- MySQL 8 or newer for the application.
- PDO SQLite for the isolated test suite.
- Node.js and npm for frontend assets.

## Local setup

For a new installation:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

For an existing installation, keep its existing `.env` and application key. Set MySQL connection fields in `.env`, create the `cargotrace` database, and start the server before running:

```powershell
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve
```

Before seeding, set `SEED_DEMO_PASSWORD` in your private `.env` to at least 12 characters. Do not commit that password or `.env`.

On this workstation, the verified PHP executable is:
`C:\Users\USER\Documents\Codex\runtimes\php85\php.exe`.
If your shell resolves an older PHP, invoke this executable explicitly. The global PATH was not changed.

## Demo accounts

- Administrator: `admin@cargotrace.test`
- Operators: `operator@cargotrace.test`, `operator2@cargotrace.test`, `operator3@cargotrace.test`
- Customers: `customer@cargotrace.test`, then `customer2@cargotrace.test` through `customer8@cargotrace.test`

New accounts use `SEED_DEMO_PASSWORD`. Existing account passwords and roles are preserved. A conflicting role aborts and rolls back the seed. Existing matching shipments are skipped, including their history. Rerunning is additive and does not reset edited data. Exact fresh-database counts are in [the seed scenario](docs/planning/seed-scenario.md).

## API

All routes use the `/api` prefix and JSON. Login:

```json
{
  "email": "operator@cargotrace.test",
  "password": "<your demo password>",
  "token_name": "local-api-client"
}
```

Send this to `POST /api/login`, then use the returned token as `Authorization: Bearer <token>`. Logout revokes the current token. First-party session clients must obtain `/sanctum/csrf-cookie` and send cookies plus the CSRF header.

See [the API contract](docs/planning/api-contract.md) for permissions and endpoints. Import [the Postman collection](docs/postman/CargoTrace.postman_collection.json) for happy-path and permission checks. The weather endpoint uses [Open-Meteo](https://open-meteo.com/en/docs), with safe `503` responses when the provider is unavailable.

For shipment creation, provide `shipment_number`, an active Customer's `customer_id`, active `carrier_id`, distinct active `origin_location_id` and `destination_location_id`, `cargo_type`, `expected_departure_at`, and `expected_arrival_at`. Optional fields are `weight`, `volume`, `eta_at`, and `items`. Arrival must follow departure. Dates are stored in UTC.

Each item requires `description` and positive `quantity`; `unit`, `declared_value`, and `sku` are optional. On PATCH, omit `items` to preserve them. Sending `items` replaces the entire collection: include owned item IDs to retain/update them; omitted IDs are removed; an empty array clears items.

Status cannot be changed through shipment PATCH. Use `POST /api/shipments/{id}/status` with `status`, optional `occurred_at`, `location_id`, and `note`. Allowed sequence:
`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`.

Only Administrators may DELETE a shipment; this soft-archives it and retains related history. Carrier/location DELETE deactivates the master record.

## Tests

```powershell
php vendor/bin/phpunit --do-not-cache-result
composer check-platform-reqs
```

The test configuration forces SQLite `:memory:` and supplies a test-only encryption key. It does not reset the working MySQL database. Current evidence: 55 tests and 1107 assertions pass on PHP 8.5.12. The local database migrations now run, but the full web workflow still needs a manual walkthrough with a real demo account.

## Scope still pending

Deployment and final QA remain later phases. Design enhancements follow mandatory completion.

