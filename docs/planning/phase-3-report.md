# Phase 3 Implementation Report

Date: 29 October 2026

The Phase 3 backend and API flows are implemented. The visual map and operational screens are scheduled for Phase 5. The existing web page is still Laravel's starter page.

## Delivered

- Tracking events are append-only through the application model. Operators can add dated, validated events with an active location or coordinate pair. Future, pre-shipment, and out-of-order events are rejected. Writes are transactional and audited.
- A chronological timeline is available at `GET /api/shipments/{id}/tracking`. `GET /api/shipments/{id}/map` returns origin, destination, ordered points, and the latest valid coordinate. Customer access is limited to owned shipments.
- Shipment responses expose expected arrival, ETA, delay hours, and severity. Baseline thresholds are LOW up to 6 hours, MEDIUM up to 24, and HIGH above 24. Only Administrators can change thresholds through `PUT /api/delay-settings`; changes are audited.
- Exceptions follow OPEN → INVESTIGATING → RESOLVED. Resolution records actor and time. Customers receive a safe response without the internal description.
- Status changes, exception creation/transitions, and ETA changes into a delayed severity generate in-app notifications for the owning customer. `GET /api/notifications` and `PATCH /api/notifications/{id}/read` are recipient scoped.

## Verification

The full isolated test suite passes: **45 tests, 1043 assertions** on PHP 8.5.12 and SQLite in memory. Phase 3 tests cover latest-position selection, chronological events, owner scoping, invalid coordinates/times, threshold authorization and audit, exception transitions and resolution, recipient-only notifications, ETA delay notification, and event immutability.

MySQL 127.0.0.1:3306 refused the connection during the previous rollout check. The new `delay_settings` migration and Phase 3 routes have not been verified against the working MySQL database. Start the server and run `php artisan migrate` before using them locally. Do not run `migrate:fresh` on the working database.

