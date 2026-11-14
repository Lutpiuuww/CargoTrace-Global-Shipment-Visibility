# CargoTrace — Global Shipment Visibility & Multi-Modal Tracking Platform

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=for-the-badge&logo=mysql)
![Leaflet](https://img.shields.io/badge/Leaflet-1.9.4-199900?style=for-the-badge&logo=leaflet)
![OpenStreetMap](https://img.shields.io/badge/Map-OpenStreetMap-7EBC6F?style=for-the-badge&logo=openstreetmap)
![PHPUnit](https://img.shields.io/badge/Tests-59%20Passed%20%7C%201127%20Assertions-success?style=for-the-badge)

CargoTrace is an educational shipment visibility platform built with **Laravel 13**, **MySQL 8**, **Vanilla JavaScript**, and **Leaflet.js + OpenStreetMap**. Developed as a capstone portfolio project for the Web Programming 2 final evaluation (UAS), it combines shipment records, tracking events, weather lookups, and clearly labeled simulated Air Freight, Ocean Maritime, and Land Logistics routes.

The platform bridges hyper-local regional infrastructure in **Aceh and North Sumatra** (centered around **Universitas Malikussaleh / Lhokseumawe**, Krueng Geukueh Port, Belawan Port, Kualanamu International Airport, and Gayo Highlands) with an interconnected, borderless **Global Logistics Network** spanning Southeast Asia, East Asia, the Middle East, Europe, Australia, and the Americas.

---

## Key Capabilities & Features

### 1. Multi-Modal Shipment Tracking
- **Air Freight**, **Ocean Maritime**, and **Land Logistics** displayed with animated vehicle markers on the interactive map. The seeded vehicle movement follows schematic demo routes and is a simulation, not live GPS, AIS, or ADS-B telemetry.
- Dynamic waypoint path interpolation with automatic heading and bearing calculation so aircraft, ships, and trucks face their realistic direction of travel.
- Smooth inspection with active-vehicle stabilization: opening a vehicle popup pins its position to eliminate jitter during reading.
- Cargo details on vehicle click:
  - **Commodity & Tonnage**: e.g., Bituminous Steam Coal (14,500 Ton), Grade-1 Organic Gayo Arabica Coffee (25 Ton), Crude Palm Oil (CPO, 8,200 Ton), Pupuk Iskandar Muda (PIM) Granular Fertilizer.
  - **Financial Cargo Valuation**: Prominently displays declared monetary value in Indonesian Rupiah (e.g., `Rp 21.750.000.000` / `Rp 98.400.000.000` / `Rp 3.750.000.000`).
  - **Origin & Destination**: Detailed port, airport, or freight depot names with scheduled departure and Estimated Time of Arrival (ETA).
  - **Current Weather Lookup**: Open-Meteo current conditions at the latest recorded position (or the shipment origin when no position event exists): temperature, precipitation, wind speed, and weather code. Weather and speed values on seeded demo vehicles are illustrative scenario data, not live measurements or a computed impact.

### 2. Keyless Map Providers
- **OpenStreetMap (OSM)** tiles work without an API key; public tile services remain subject to their own usage policies:
  - **OpenStreetMap Standard**: OpenStreetMap Standard raster tiles.
  - **OSM Cerah (Humanitarian)**: High-contrast, daylight-friendly cartography optimized for infrastructure clarity.
  - **Kanvas Abu-abu (Esri Light Gray)**: Elegant neutral canvas that lets multi-modal cargo routes take center stage.
- Minimalist map toolbar placed above the map viewport to prevent clutter and preserve the map canvas.
- Instant regional focus buttons: **Aceh & Unimal Hub**, **North Sumatra Logistics Corridor**, and **Worldwide Global View**.

### 3. Hyper-Local Aceh & North Sumatra Logistics Hubs
Specialized regional infrastructure seeded with verified coordinates and local supply-chain relevance:
- **Airports**:
  - Bandara Malikussaleh (LSW) — Lhokseumawe / North Aceh (adjacent to Universitas Malikussaleh)
  - Bandara Sultan Iskandar Muda (BTJ) — Banda Aceh
  - Bandara Internasional Kualanamu (KNO) — Deli Serdang / Medan
  - Bandara Rembele (TXE) — Bener Meriah / Takengon (Gayo Coffee Highlands)
  - Bandara Silangit (DTB) — Lake Toba Region
- **Seaports**:
  - Pelabuhan Krueng Geukueh (LHK) — Lhokseumawe Multi-Purpose Port (industrial hub for coal & PIM fertilizer)
  - Pelabuhan Belawan (BLW) — Belawan International Container Terminal (BICT), Medan
  - Pelabuhan Kuala Tanjung (KTJ) — Deep-sea multipurpose industrial terminal
  - Pelabuhan Bebas Sabang (SBG) — CT3 Free Trade Zone, Weh Island
  - Pelabuhan Malahayati (MLH) — Krueng Raya, Aceh Besar
- **Land Freight & Inland Container Depots**:
  - Hub Logistik Kampus Unimal Reuleuet & Cunda (UNM) — Lhokseumawe
  - Hub Logistik KIM Mabar 1 & 2 — Medan
  - Pusat Kargo Terpadu Lueng Bata (LBA) — Banda Aceh
  - Terminal Kargo Terpadu Amplas (AMP) — Medan
  - Pusat Distribusi Lintas Sumatera Pematang Siantar (PMS)

### 4. Interconnected 1-World Global Network
No regional isolation — Aceh and Sumatra export corridors link directly with premier global trade nodes:
- **Singapore**: Changi Airport (SIN) & Port of Singapore (SGP)
- **Europe**: Port of Rotterdam (RTM) & Frankfurt International (FRA)
- **East Asia**: Shanghai Yangshan Deep-Water Port (SHA) & Tokyo Haneda (HND)
- **Middle East**: Dubai International (DXB) & Jebel Ali Port (JEA)
- **North America**: Los Angeles International (LAX) & Port of LA
- **Oceania**: Sydney Kingsford Smith (SYD) & Port Botany
- **National Hubs**: Jakarta Tanjung Priok (JKT), Soekarno-Hatta (CGK), Surabaya Tanjung Perak (SBY)

### 5. Strict Business Rules & Lifecycle Validation
- **Finite State Machine**: Strict lifecycle enforcement:
  `CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`
- **Immutable Terminal State**: A shipment marked as `DELIVERED` cannot be mutated back to previous states.
- **Deterministic Delay Engine**: Automated comparison between `eta_at` and `expected_arrival_at`:
  - `0 - 6 Hours`: **LOW** severity delay
  - `6 - 24 Hours`: **MEDIUM** severity delay
  - `> 24 Hours`: **HIGH** severity delay
  - Threshold boundaries are dynamically configurable via the administrative settings panel.
- **Exception Workflow**: Categorized issue tracking (`WEATHER_DELAY`, `CUSTOMS_HOLD`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`) with status transitions (`OPEN -> INVESTIGATING -> RESOLVED`).

### 6. Distinct Role Experiences (Customer, Operator, Administrator)
CargoTrace provides dedicated, purpose-built interfaces tailored to each stakeholder:

1. **Customer Tracking Portal (`CUSTOMER`)**:
   - Designed strictly for package tracking transparency and peace of mind.
   - Clean, personalized greeting with customer name and verified account badge.
   - 5 customer-scoped KPI cards: Total Kiriman Saya, Dalam Perjalanan, Terkirim Sukses, Total Nilai Kargo Anda, and Kendala Cuaca/Delay.
   - Interactive Active Cargo Showcase with instant status filtering (Semua, Dalam Perjalanan, Terkirim, Ada Kendala).
   - Rich cargo cards showing declared value, origin-to-destination routes, transport mode, on-time status, and active exception notices.
   - Recent Checkpoint Milestones timeline and Logistics Service Assurance standards.
   - Clean, decluttered sidebar navigation containing only tracking tools (*Portal Pelacakan, Kiriman Saya, Peta Pelacakan, Notifikasi*).

2. **Logistics Operator Console (`LOGISTICS_OPERATOR`)**:
   - Tailored for operational fleet management and dispatch coordination.
   - Operational KPIs with live multi-modal distribution breakdown (Air, Sea, Land).
   - 4 analytical charts: Status Distribution, Multi-Modal Share, Carrier Efficiency, and Delay Severity Risk.
   - Full shipment creation and editing capabilities, tracking event appending, exception logging, and route management.
   - Master carrier and location data inspection.

3. **Administrator Governance Console (`ADMINISTRATOR`)**:
   - Comprehensive system oversight and enterprise configuration.
   - User account lifecycle management (create, update, activate/deactivate accounts).
   - Dynamic delay threshold tuning (SLA parameters).
   - Complete immutable audit log investigation with actor and entity tracking.
   - Carrier and location master data creation, modification, and deactivation.
   - Shipment soft-archival capabilities.

---

## System Architecture

CargoTrace strictly separates HTTP delivery from business logic using a layered service-oriented architecture:

```
[ Web Browser / REST Client ]
            │
            ▼
┌───────────────────────────────┐
│     Routes & Middleware       │ (auth:sanctum, role, active, throttle, CSRF)
└──────────────┬────────────────┘
               │
               ▼
┌───────────────────────────────┐
│         Controllers           │ (WorkspaceController, ShipmentController, etc.)
└──────────────┬────────────────┘
               │
               ▼
┌───────────────────────────────┐
│        Service Layer          │ 
│  - ShipmentService            │ (Lifecycle validation, transaction management)
│  - TrackingService            │ (Chronological events & coordinate recording)
│  - EtaService                 │ (Deterministic delay threshold calculation)
│  - ExceptionService           │ (Exception dispatch & status updates)
│  - WeatherService             │ (External Open-Meteo HTTP integration)
│  - FacilityMapService         │ (Overpass OSM bounding-box queries)
└──────────────┬────────────────┘
               │
               ▼
┌───────────────────────────────┐
│     Eloquent Models & DB      │ (MySQL 8 / SQLite in-memory for unit tests)
└───────────────────────────────┘
```

---

## Database Design (Data Model)

The database schema is organized into 9 normalized tables with relational foreign keys, cascading rules, and composite indexes:

| Table Name | Description | Cardinality & Key Relationships |
|---|---|---|
| `users` | Accounts, passwords, and RBAC roles | 1:M with `shipments` (as customer), 1:M with `audit_logs` |
| `carriers` | Logistics and shipping lines | 1:M with `shipments` |
| `locations` | Ports, airports, and inland depots | 1:M with `shipments` (origin and destination) |
| `shipments` | Master shipment tracking entity | BelongsTo User, Carrier, Origin, Destination; HasMany Items, Events, Exceptions |
| `shipment_items` | Individual manifest cargo lines | BelongsTo Shipment (Cascade on delete); contains `declared_value`, `quantity`, `unit` |
| `tracking_events` | Historical chronological waypoints | BelongsTo Shipment, User (author), Location; stores lat/lon & descriptions |
| `shipment_exceptions` | Operational bottlenecks & delays | BelongsTo Shipment, User (detector, resolver); tracks type & severity |
| `notifications` | Recipient-scoped user alerts | BelongsTo User, optional Shipment |
| `audit_logs` | Immutable audit trail | Polymorphic `auditable_type`/`id` with before/after JSON states |

---

## REST API Reference

All API routes require `Accept: application/json` and the `/api` prefix.

### Authentication
- `POST /api/login`: Authenticate and obtain a Laravel Sanctum Bearer token.
- `POST /api/logout`: Revoke active Bearer token.
- `GET /api/user`: Retrieve authenticated user identity and role.

### Operations & Dashboard
- `GET /api/workspace/summary`: Real-time aggregated metrics (Total, In-Transit, Delayed, Open Exceptions, Cargo Valuation).
- `GET /api/workspace/operations`: Live operational feed including moving fleet coordinates, routes, weather impact, and carriers.
- `GET /api/map/facilities`: Query OpenStreetMap facilities (ports, airports, warehouses) within a bounded viewport.

### Shipments & Tracking
- `GET /api/shipments`: Filtered, sorted, and paginated shipment listing.
- `POST /api/shipments`: Create new shipment (Operator/Admin only).
- `GET /api/shipments/{id}`: Detailed shipment inspection with manifest items.
- `PATCH /api/shipments/{id}`: Partial update (cannot alter status directly).
- `DELETE /api/shipments/{id}`: Soft archive (Administrator only).
- `POST /api/shipments/{id}/status`: Controlled status transition with audit logging.
- `GET /api/shipments/{id}/tracking`: Chronological tracking event history.
- `POST /api/shipments/{id}/tracking`: Append historical tracking event.
- `GET /api/shipments/{id}/weather`: Real-time weather lookup via Open-Meteo.
- `GET /api/shipments/{id}/exceptions`: List exceptions for a shipment.
- `POST /api/shipments/{id}/exceptions`: File a new operational/weather exception.
- `PATCH /api/exceptions/{id}`: Update exception resolution status.

---

## Automated Testing & Quality Assurance

CargoTrace has PHPUnit unit and feature tests that use an isolated SQLite `:memory:` database for deterministic runs.

### Test Execution
Run the automated test suite from PowerShell:

```powershell
php vendor/bin/phpunit --do-not-cache-result
```

### Verified Test Evidence
```
Last recorded result (29 October 2026): 59 passed (1127 assertions). This is historical project evidence, not a test run performed during this review.
Duration: ~3.7 seconds
```

Coverage highlights:
- `AuthenticationTest`: Multi-role login, rate limiting, token revocation, CSRF enforcement.
- `ShipmentLifecycleTest`: Finite state machine, terminal DELIVERED status protection, audit rollback.
- `ShipmentOperationsTest`: Manifest creation, customer scoping, administrator-only deletion, sorting/pagination.
- `TrackingRiskTest`: Coordinate fallback, threshold calculations, exception resolution, notification dispatch.
- `ExternalWeatherApiTest`: Open-Meteo adapter normalization, HTTP failure tolerance, safe 503 fallback.
- `OperationsMapTest`: Idempotent transport seeders, three-mode exposure (Air, Sea, Land), boundary validation.
- `WebWorkspaceTest`: Session-to-API access, customer isolation, role-based view enforcement.

---

## Local Installation & Setup Guide

### System Requirements
- **PHP**: 8.3+ (as required by `composer.json`)
- **Composer**: 2.7+
- **MySQL**: 8.0+
- **Node.js & npm** (optional for asset inspection; styles and scripts run natively with zero build required)

### Step 1: Environment Setup
Clone or enter the project directory and configure the environment:

```powershell
Set-Location -Path "C:\Coding\CargoTrace-agy"
Copy-Item .env.example .env
php artisan key:generate
```

### Step 2: Database Configuration
Open `.env` and verify your MySQL credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
SEED_DEMO_PASSWORD=replace-with-a-private-password-of-at-least-12-characters
```

### Step 3: Run Migrations & Comprehensive Seeders
Execute database migrations and populate the Aceh, North Sumatra, and Global demo fleets:

```powershell
# Run database schema migrations
php artisan migrate

# Seed base accounts, carriers, locations, and 30 sample shipments
php artisan db:seed
php artisan db:seed --class=DemoTransportSeeder # adds 36 simulated air, sea, and land shipments
```

### Step 4: Start the Development Server
Launch the local web server:

```powershell
php artisan serve
```
Open your browser and navigate to: `http://127.0.0.1:8000`

---

## Seeded Demo Accounts

All seeded demo accounts use the private password set in `SEED_DEMO_PASSWORD`. The value must be at least 12 characters; `.env.example` intentionally leaves it blank, so set it in your local `.env` before running either seeder. Do not use a demo password in a public deployment:

| Role | Email Address | Description |
|---|---|---|
| **Administrator** | `admin@cargotrace.test` | Full platform authority, user management, audit logs, and settings |
| **Logistics Operator** | `operator@cargotrace.test` | Fleet management, tracking events, and exception resolution |
| **Logistics Operator 2** | `operator2@cargotrace.test` | Secondary dispatch operator |
| **Customer** | `customer@cargotrace.test` | Scoped customer account viewing owned shipments and live tracking |
| **Customer 2 - 8** | `customer2@cargotrace.test` ... `customer8@cargotrace.test` | Additional tenant client accounts |

---

## Academic Attribution & Project Context

- **Institution**: Universitas Malikussaleh (Unimal) — Lhokseumawe, Aceh, Indonesia.
- **Course**: Web Programming 2 (UAS Final Project).
- **Core Technology Stack**: Laravel 13, PHP 8.3+, MySQL 8, Leaflet.js, OpenStreetMap, Open-Meteo Weather API.
- **Project approach**: Layered Laravel application with role-based authorization, validation, audit logging, and automated tests.
