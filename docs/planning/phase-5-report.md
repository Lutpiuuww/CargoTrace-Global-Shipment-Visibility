# Phase 5 Web UI Report

Date: 29 October 2026

## Implemented

- Web login/logout using Laravel sessions and CSRF protection; inactive accounts are rejected.
- Responsive application shell and role-aware navigation following `DESIGN.md`.
- Database-backed dashboard summary for Admin/Operator and an owned-shipment summary for Customer.
- Shipment list with search, status filter, sorting, pagination, create/edit forms, nested items, status transition, and Admin-only archive.
- Shipment detail with chronological timeline, ETA/delay, exception details, item list, weather lookup, and a coordinate-based global SVG map with zoom. A separate global map view lets users select accessible shipments.
- Exception worklist and status updates for operational roles; recipient-only notifications with mark-as-read.
- Carrier and location management for Administrators; read-only listing for other roles.
- Admin user management, delay threshold editing, and audit history. User passwords are hashed and never returned or written to audit context.
- Empty, loading, validation, network-error, mobile, focus, and reduced-motion states.

The frontend uses Laravel Blade, semantic CSS, and vanilla JavaScript. It uses existing authenticated API routes and does not require an npm build to display its styles and behavior.

## Verification

Full isolated suite: **55 tests, 1107 assertions, all passing** on PHP 8.5.12. New tests cover web login/logout, inactive users, session-to-API access, database-backed role-scoped summary, Admin user management, forbidden operational access, and credential safety. JavaScript syntax check passed. The browser-visible login was checked at a narrow viewport after generating a missing local `APP_KEY`; horizontal overflow was corrected.

The full logged-in workspace was not visually walked through in the live browser. Creating a preview operator in the working database was rejected by automatic approval review because it would add persistent access with a known password. The isolated feature tests remain the evidence for authenticated behavior. A manual walkthrough with the owner's existing demo account is still needed before final UI acceptance.

## Local data

The working MySQL database has 3 existing users and 1 shipment; migrations are applied. The expanded 30-shipment demo seed has not been run because `SEED_DEMO_PASSWORD` is not configured. Screens use current database data and will appear sparse until the demo scenario is seeded.

## Global Operations redesign addendum

The later supplied dashboard reference updates `DESIGN.md` and the application shell to a dark navy operations layout. The dashboard now has four database-backed KPI panels, a Leaflet world map, a priority list, a status breakdown, a carrier summary, and recent exceptions. Customer visibility remains limited to owned shipments. The map shows up to 200 accessible shipments and labels whether a marker comes from a tracking event or the recorded origin. Other screens use the new dark theme while retaining their existing workflows.

The selectable facility layers query mapped ports, aerodromes, and warehouses through a small OpenStreetMap Overpass viewport. Queries are rate limited and cached for 24 hours. The public provider returned HTTP 406 in this environment during integration checking, so live facility retrieval could not be visually confirmed; the endpoint returns a clear 503 while CargoTrace data stays available. The provider URL is configurable with `OVERPASS_URL`. These locations are facility records, not live AIS, ADS-B, or truck GPS positions. Coverage depends on OpenStreetMap data and the public provider.

Verification after the addendum: **58 tests, 1120 assertions, all passing**; JavaScript syntax and route registration checks passed. A logged-in browser visual walkthrough remains open because the in-app browser automation connection was unavailable during this check.

## Transport demo addendum

An additive migration adds `transport_mode`, `is_demo`, and schematic route points to shipments. The dedicated `DemoTransportSeeder` adds 36 idempotent demo shipments, evenly split across air, sea, and land. The operations map draws plane, ship, and truck symbols that move along those demo paths. Clicking a symbol opens a popup with its number, cargo, carrier, status, ETA, origin, destination, and a simulation notice. Mode filters help inspect crowded areas. Regular shipments remain at their recorded point; the animation does not claim to represent vehicle telemetry. The seed was run against the working MySQL database, leaving the original shipment in place. Verification: **59 tests, 1127 assertions, all passing**.
