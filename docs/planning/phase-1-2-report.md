# Phase 1–2 Implementation Report

Date: 29 October 2026
Workspace: C:\Coding\CargoTrace

## Status

Phase 1–2 backend implementation and automated acceptance checks are complete.
Local MySQL rollout remains pending: the configured server at 127.0.0.1:3306 refused the connection during `artisan migrate:status`. No developer data was reset. SQLite test results do not establish MySQL runtime compatibility.

Phase 3 and later phases are not declared complete. The web UI still needs the work scheduled in Phase 5.

## Delivered

- Domain migrations, relationships, enums, and factories for all nine domain models.
- Sanctum bearer login, first-party session login, logout, expiration, inactive-account protection, login throttling, and role/ownership checks.
- Carrier/location listing, validation, creation, updates, and safe deactivation; all active roles can read and only Administrators can write.
- Shipment creation, detail, update, item replacement, and Administrator-only soft archive.
- Customer ownership filtering, allowlisted search/filter/sort, and pagination.
- CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED transitions.
- Atomic shipment/item/status changes with audit history; failed audits roll back mutations.
- Archived shipments retain history and no longer expose exception endpoints.
- Synthetic global seed with safe rerun behavior.

## Evidence

Command: `php vendor/bin/phpunit --do-not-cache-result --display-phpunit-notices`

Result: **40 tests, 997 assertions; no failures, errors, or notices.**
Runtime: PHP 8.5.12; test database: SQLite in memory.
Composer `check-platform-reqs`: all installed package requirements passed on this runtime.

Tests:
- AuthenticationTest: actual bearer authentication for all roles, token revocation, safe credential errors, expiry, inactive users, session login/logout, throttling, and CSRF rejection.
- MasterDataTest: read/write role matrix, validation, pagination, deactivation, and rollback.
- ShipmentOperationsTest: CRUD, nested items, ownership, filters, archive, and rollback.
- ShipmentLifecycleTest: valid/illegal/terminal/backdated transitions, history, audit rollback, and archived exception access.
- SeedScenarioTest: counts, relationships, chronology, rerun preservation, conflicting-role rollback, and factory creation.

This supplies backend evidence for AC-AUTH-01–06, AC-SHIP-01–06, and AC-LIFE-01–05 within Phase 1–2. It does not claim testing of future pages or endpoints.

Fresh seed counts: 12 users (1 Admin, 3 Operators, 8 Customers), 6 carriers, 24 locations, 30 shipments, 60 items, 214 tracking events, 12 exceptions, 42 notifications, 316 audit records.

## Local database handoff

1. Start the local MySQL server and verify its configured credentials.
2. Run `php artisan migrate` (additive migrations, including token storage and shipment soft archive).
3. Set a private `SEED_DEMO_PASSWORD` of at least 12 characters, then run `php artisan db:seed`.
4. Verify the API with a demo account.

Do not use `migrate:fresh` against the existing working database.
Existing matching demo shipments are preserved, so a previously seeded working database may have different totals from a fresh test database.

## Scope boundary

Tracking/risk completion, external integration, mandatory UI, deployment, and optional design enhancements remain future work. No Git repository was created by this task.

