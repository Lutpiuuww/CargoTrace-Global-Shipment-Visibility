# CargoTrace Global Seed Scenario

## Purpose

The seed scenario provides consistent, realistic, synthetic data for local development, screenshots, API demonstrations, automated tests, and the final presentation. It is not live carrier or customs data.

## Scenario Narrative

CargoTrace monitors a global logistics network connecting Southeast Asia, Europe, North America, the Middle East, and East Asia. The dataset contains normal deliveries, active in-transit shipments, delayed shipments, and shipments with operational exceptions.

## Seed Counts

| Entity | Target count | Notes |
|---|---:|---|
| Administrator | 1 | Full system oversight |
| Logistics Operators | 3 | Different operational users |
| Customers | 8 | Each owns one or more shipments |
| Carriers | 6 | Synthetic global carriers |
| Locations | 24 | Ports, airports, warehouses, and cities |
| Shipments | 30 | Covers every lifecycle status and delay severity |
| Shipment items | 45+ | Multiple cargo types and quantities |
| Tracking events | 150+ | Chronological events across routes |
| Exceptions | 12 | Open, investigating, and resolved examples |
| Notifications | 30+ | Delay, status, and exception alerts |
| Audit logs | 100+ | Seeded history for demo visibility |

## Demo Users

The seeder creates role-specific local accounts using a password supplied through `SEED_DEMO_PASSWORD`. No real personal data is used.

| Role | Email | Purpose |
|---|---|---|
| Administrator | `admin@cargotrace.test` | Admin Control Center demo |
| Logistics Operator | `operator@cargotrace.test` | Operations dashboard demo |
| Customer | `customer@cargotrace.test` | Customer tracking demo |

## Synthetic Carriers

- Meridian Ocean Lines (`MOLX`)
- Atlas Freight Network (`ATFX`)
- BlueHarbor Logistics (`BHLX`)
- Northstar Cargo Group (`NSCX`)
- Pacific Bridge Transport (`PBTX`)
- GlobalGate Express (`GGEX`)

## Location Coverage

Use valid coordinates and IANA timezones for Jakarta, Singapore, Port Klang, Dubai, Mumbai, Rotterdam, Hamburg, London, Los Angeles, Long Beach, New York, Vancouver, Shanghai, Shenzhen, Tokyo, Busan, Sydney, Melbourne, Santos, Cape Town, Mombasa, Istanbul, Singapore Changi Airport, and Frankfurt Airport.

## Shipment Distribution

The 30 shipments should include:

- 5 `CREATED`, 5 `BOOKED`, 5 `PICKED_UP`, 8 `IN_TRANSIT`, and 7 `DELIVERED`.
- At least 3 delayed shipments.
- At least 1 LOW, 1 MEDIUM, and 1 HIGH delay.
- At least 1 shipment with multiple tracking points across continents.
- Shipments with no exception, an active exception, and a resolved exception.

## Primary Demo Shipment

- Shipment number: `CT-2026-0001`.
- Customer: `customer@cargotrace.test`.
- Carrier: Meridian Ocean Lines.
- Route: Jakarta, Indonesia to Rotterdam, Netherlands.
- Cargo: Electronic components.
- Status: `IN_TRANSIT`.
- State: medium delay caused by `PORT_CONGESTION`.
- Tracking path: Jakarta -> Singapore -> Dubai -> Rotterdam approach.
- Events: booked, picked up, departed origin, Singapore checkpoint, weather update, port congestion exception, latest ETA update.

## Additional Demo Cases

1. Healthy delivery from Tokyo to Los Angeles with no exception.
2. High-risk shipment from Shanghai to Rotterdam with an open customs hold.
3. Resolved documentation issue from Singapore to Sydney.
4. New shipment from Mumbai to Dubai with no tracking events yet.
5. Multiple carriers with enough shipments for meaningful comparison.

## Seed Invariants

- Every shipment has a valid customer, carrier, origin, and destination.
- Every tracking event belongs to its shipment and is chronologically coherent.
- Every exception belongs to a shipment and follows the allowed lifecycle.
- Delayed shipments have an ETA later than expected arrival.
- Notifications belong to valid recipients.
- Audit logs reference valid actors and safe synthetic changes.
- Re-running the seeder is deterministic or uses a documented refresh strategy.
- No real credentials, API keys, personal data, or production data are included.

## Demo Reset Strategy

Run `php artisan db:seed` with a private `SEED_DEMO_PASSWORD` of at least 12 characters. Reruns preserve existing credentials, roles, edited shipments, and non-demo data. Matching shipment numbers are skipped with their children. A conflicting demo-account role aborts and rolls back the transaction.

Fresh-database verification on 29 October 2026: 12 users, 6 carriers, 24 locations, 30 shipments, 60 items, 214 tracking events, 12 exceptions, 42 notifications, and 316 audit records. These counts are tested on SQLite; the local MySQL server was unavailable. Existing installations with earlier seed data can have different totals because existing records are preserved.

Use a separately created disposable database for a pristine demo. Do not run `migrate:fresh` against the working database. Seed timestamps are relative to the UTC day of the first run; this keeps newly created demos coherent without rewriting existing history.
