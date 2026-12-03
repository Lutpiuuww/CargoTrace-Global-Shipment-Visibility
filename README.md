# CargoTrace — Global Shipment Visibility & Multi-Modal Tracking Platform

Source repository: [Lutpiuuww/CargoTrace-Global-Shipment-Visibility](https://github.com/Lutpiuuww/CargoTrace-Global-Shipment-Visibility).

Live presentation site: [cargotrace-lutpiuuww.alwaysdata.net](https://cargotrace-lutpiuuww.alwaysdata.net). Existing users sign in with their own credentials; no passwords are published here. The [alwaysdata deployment guide](docs/deploy-alwaysdata.md#4-automatic-deployment-after-each-push) covers the GitHub Actions workflow that updates the site after each push to `main` once its SSH secrets are configured.

[Local installation](#local-installation--setup-guide) · [Docker setup](#docker-local-setup) · [Free class-demo hosting](docs/deploy-alwaysdata.md) · [Laravel Cloud deployment](docs/deploy-laravel-cloud.md) · [REST API](#rest-api-reference)

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=for-the-badge&logo=mysql)
![Leaflet](https://img.shields.io/badge/Leaflet-1.9.4-199900?style=for-the-badge&logo=leaflet)
![OpenStreetMap](https://img.shields.io/badge/Map-OpenStreetMap-7EBC6F?style=for-the-badge&logo=openstreetmap)
![PHPUnit](https://img.shields.io/badge/Tests-105%20Passed%20%7C%201550%20Assertions-success?style=for-the-badge)

CargoTrace is an educational shipment visibility platform built with **Laravel 13**, **MySQL 8**, **Vanilla JavaScript**, and **Leaflet.js + OpenStreetMap**. The 2D maps show EOxCloudless satellite imagery beneath OpenStreetMap labels, boundaries, routes and shipment markers. Developed as a capstone portfolio project for the Web Programming 2 final evaluation (UAS), it combines shipment records, tracking events, weather lookups, and clearly labeled simulated Air Freight, Ocean Maritime, and Land Logistics routes.

The satellite layer uses the 2025 EOxCloudless noncommercial license for this university project. Its attribution is shown on the map. Commercial use requires a separately licensed imagery source; see [asset attribution](docs/assets.md). The 2D map starts closer and does not repeat the world horizontally. The 3D globe is unchanged.

The platform supports reference locations across Asia-Pacific, Europe, the Middle East, Africa and the Americas. The network also includes Indonesian city hubs and ports across Sumatra, Java, Bali, Nusa Tenggara, Kalimantan, Sulawesi, Maluku and Papua. These are selectable reference points, not verified door-to-door carrier coverage. Existing shipments and tracking histories are preserved.

---

## Key Capabilities & Features

### Blue interface finish and login route motion (3 December 2026)

The sign-in and registration hero includes a small moving route marker while the form is idle. Reduced-motion preferences hide this decorative animation. Brand-blue gradients now finish the light headings, panels, form borders and primary actions across the login, role workspaces and booking screens; body copy and status colors stay solid for legibility.

### Lightweight globe introduction and journey sound (3 December 2026)

The short entry animation projects the existing Earth image onto a softly rotating Canvas sphere, with lightweight SVG cargo route markers and a timed fade. Horizontal texture interpolation, eased rotation and screen-aware resolution sharpen the globe and smooth movement without downloading another asset. It no longer loads the Three.js renderer or 3D vehicle models for the introduction. Canvas updates are capped; lower-memory devices and data-saving or 2G connections use a smaller render, and the latter use a shorter introduction. A wireframe globe appears while the image loads. The interactive 3D tracking map remains separate.

The 20-second journey film now has an original voice-free instrumental soundtrack with quiet road, sea and air accents. Its video stream is unchanged. The soundtrack can be rebuilt with `python tools/build-journey-sound.py` (requires NumPy, SciPy and FFmpeg). Browser autoplay rules may still start the film muted until the visitor interacts with the page.

### Pre-deployment audit (20 November 2026)

Archived shipments retain usable booking history and test invoices without broken tracking links. Deployment checks include the core/booking schema and an active administrator; an unconfigured optional assistant does not block core readiness. The current backend suite passes **109 tests / 1,655 assertions**, including dynamic route quotes and weather risk checks. Earlier UI/motion/locale and production package checks are documented in the release audit.

Checkout offers QRIS, virtual account, card and crypto. Confirmation records an internal payment without transferring funds or requiring gateway credentials. Staff can filter bookings by payment method. Actual Wasmer runtime, managed MySQL and public HTTPS workflows still require the owner's hosted verification. Read the [release findings, fixes and remaining boundaries](docs/release-audit-2026-11-20.md).

### Customer booking and internal test payments (18 November 2026)

Customer tracking shows unassigned bookings separately from operational shipments. A paid booking awaits staff scheduling. Both map views use the same approximate route and estimated progress for scheduled bookings in transit. Delivery places the marker at the destination. Recorded checkpoints remain available in shipment details.

The sign-in, registration, booking and role workspaces share scroll-triggered heading reveals (GSAP 3.15.1 and ScrollTrigger) and card entrances (Motion 14.14.0). Desktop uses Motion hover feedback and Lenis 1.3.27 for smooth wheel scrolling; phone and touch layouts use native scrolling. These browser distributions are served locally from `public/js/vendor`. Reduced-motion preferences use native scrolling and static content. Maps and nested scrolling areas retain their native controls.

The overview journey film loops as a noninteractive visual without video controls. Playback pauses when it leaves the viewport, the browser tab becomes inactive, or the user opens another page, then resumes when visible again. Its voice-free soundtrack replaces the source audio. Browsers may block automatic sound until a user interaction; in that case the film plays muted and retries audio after interaction.

New customers can choose **Create account** on the sign-in page, register with their name, email and a password of at least 12 characters, and enter the customer portal immediately. Staff and administrator accounts remain administrator-managed.

Customers can select origin and destination locations worldwide, choose air or sea freight, or land freight within one country, then calculate an IDR estimate from actual/volumetric weight and optional packing. An active administrator tariff takes precedence; other pairs receive a distance-based estimate. The quote and order identify domestic, Indonesian export, Indonesian import or other cross-border movement. Cross-border documents, restrictions, serviceability, customs clearance and duties require staff verification. Payment remains an internal simulation with no money transfer; staff separately assign a carrier and schedule to create the operational shipment. Estimates are not carrier quotes or actual revenue.

After installing, run `php artisan migrate` and `php artisan db:seed --class=GlobalNetworkSeeder` to add worldwide and Indonesian reference locations. Optionally run `php artisan cargotrace:seed-booking-rates` for example tariffs. The alwaysdata deploy workflow also adds nine illustrative international shipments after migration. Open **Orders & payments** in the workspace. Read [setup, role workflow, pricing rules and simulator limitations](docs/booking-simulator.md).

Verification: **97 backend tests / 1,442 assertions** passed. Browser QA exercised quote recalculation, failed/successful test payments, PDF download, staff scheduling, Indonesian/Arabic navigation and 390/768 px layouts against a disposable database. The new tests also cover JSON session serialization, quote expiry, price tampering, duplicate requests, ownership and role restrictions.

### Wasmer Edge preparation (17 November 2026)

Wasmer deployment configuration and a secret-free local package builder are available in `deploy/wasmer` and `tools/prepare-wasmer.ps1`. The profile uses managed MySQL, persistent database sessions/cache, HTTPS cookies, synchronous queues and an explicit Laravel router. Composer now resolves against PHP 8.3.4 while retaining Laravel 13. The deployment owner remains responsible for cloud login, secrets, data initialization/import and publication; no automatic deployment workflow was added.

Verification: **84 tests / 1,312 assertions**, production package build, local Wasmer manifest check and native-PHP release HTTP smoke tests passed. Actual Wasmer PHP execution could not be verified because the Windows runtime crashed before the app ran. Read [deployment steps, configuration and remaining runtime checks](docs/deploy-wasmer.md) before publishing.

### Natural maps, motion and movable assistant (17 November 2026)

Language changes no longer create a floating notice. The workspace uses a profile silhouette instead of a name initial. At this release, the entry globe used Earth imagery with restrained atmospheric lighting, a gentle eased camera move and small shared cargo models instead of oversized introductory vehicles. The current lightweight introduction is described above.

The 2D global and shipment-detail maps now use one OSM-based vector style with deep blue water, natural land colors, and readable labels. OpenFreeMap serves the map data; provider attribution remains visible. The map-style selector has been removed. Ports, airports, and cargo hubs show reference locations at global zoom and more detailed OpenStreetMap facilities when zoomed in.

2D and 3D route animation share distance-based movement profiles (air, sea and road), a common illustrative time scale, a minimum duration for short routes and pause/resume controls. Animation does not create tracking events or update delivery status; recorded positions still come from shipment records. Drag the assistant button with a mouse or pointer; its position is stored in the browser. Keyboard alternatives: **Alt + arrow keys** to move, **Alt + Home** to reset. The panel stays within viewport bounds.

Verification: **80 PHP tests / 1,289 assertions**, **48 UI renderer checks**, shared motion-profile, map-motion and globe/10-language tests passed. Browser QA checked customer/staff shells, natural tiles in global/detail maps, language changes, pause controls and assistant mouse drag, keyboard movement, persisted position and phone layout. See [visual polish QA and limitations](docs/visual-polish-2026-11-17.md).

### Customer and staff UI verification (16 November 2026)

The customer hero now grows to fit its text and actions instead of clipping content inside a fixed height. Typography is more compact, and the video uses the remaining introductory space. Staff banners also retain their full text. Tablet search moves onto its own header row so it cannot overlap the language selector.

Shipment lists now show the latest ETA, falling back to scheduled arrival when no ETA is recorded. Staff tracking forms offer location names instead of numeric IDs; Cancel returns to the relevant shipment, while exception follow-up returns to exception details.

Verification: **80 backend tests / 1,289 assertions**, **48 UI source checks**, map-motion and globe/locale checks passed. Browser QA exercised customer filtering, details, notifications/read count, 2D/3D maps, inspection and PDF download; staff tracking-event saves, exception resolution and delivery updates were confirmed in customer notifications. Desktop, tablet and phone layouts were checked, including Indonesian and Arabic customer banners. Tests used disposable SQLite data; the working database was not reseeded or modified. See [role QA results and limits](docs/customer-staff-qa-2026-11-16.md).

### CargoTrace Assistant (16 November 2026)

The robot-aircraft button in the lower corner opens a read-only Groq chatbot. It explains CargoTrace features and can summarize authorized shipment records with links to their details. It follows the selected interface language, supports short follow-up conversations and has retry/reset controls. The avatar uses the head from the owner-supplied aircraft robot artwork, isolated on a transparent background and optimized as a 256 px PNG; existing banner, maps and PDF workflows are preserved.

Set server-side `GROQ_API_KEY` in `.env`; optionally set `GROQ_MODEL` (default `openai/gpt-oss-20b`). For the hosted alwaysdata site, the key belongs in the private `~/www/cargotrace/.env` on that server; the local `.env` is not deployed by GitHub Actions. Run `php artisan config:clear` on the server after changing it. Never put the key in JavaScript, a `VITE_` variable or Git. The database service must be running for authentication, shipment lookup and database-backed cache. No new database migration is required for the chatbot.

Chat sends the message, bounded conversation history and relevant authorized records to Groq. General PDF/map guidance without a shipment context sends no shipment records. Customers are scoped to their own shipments; staff retain their existing access. Messages remain in page memory and reset on reload or “New conversation”. The assistant cannot change status, records or documents. Responses can be inaccurate; related-record links and UTC timestamps help users verify them.

Verification: **80 PHP tests / 1,289 assertions**, **42 UI renderer checks**, map-motion and globe/locale checks passed. A real Groq connection/model check and generic PDF-help request succeeded. Live shipment-data chat testing was stopped by automatic approval review; data isolation and retrieval were verified with mocked Groq responses. See [assistant setup, data flow and test details](docs/cargo-assistant.md).

### Interactive globe and ten interface languages (15 November 2026)

Map polish: the first 2D view opens closer over Asia-Pacific instead of a repeated world view. Globe vehicles now use shared detailed aircraft, ship and truck geometry. Long captions below the globe were removed; inspection metadata is more compact and language names have more space on desktop and mobile. PDF export behavior is unchanged.

Open **Global map** (or **Tracking map** for customers) and choose **3D globe** or **2D map**. The globe supports dragging, touch rotation, pinch/wheel zoom, keyboard controls, regional focus, transport filters, shipment search and the existing inspection panel. Lightweight aircraft, ship and truck models follow illustrative planned routes. A pause control and reduced-motion support are included. Street tiles and facility lookup stay in the 2D view.

The language selector on sign-in and in the workspace offers **English, Bahasa Indonesia, Bahasa Melayu, Español, Français, Deutsch, Português, العربية, 中文 and 日本語**. Core navigation, statuses, common forms, overview labels and globe controls are translated locally. Preferences are stored per account in the current browser. Arabic changes the document direction; dates and numbers use the selected locale on rendering. User-authored records and names remain unchanged. Uncatalogued technical copy, server validation responses and exported PDFs retain English; this is not a fully localized backend release.

Recorded map data refreshes every **30 seconds while the map page is open and the tab is active**. Animated movement is illustrative and is explicitly labelled. Real GPS/AIS/ADS-B tracking still requires an external data provider and shipment-to-vehicle integration.

Checks: `node tools/globe-locale-test.cjs` verifies spherical geometry, dateline crossings, all ten locale selections, reversible text, RTL, fallbacks and preferences. The catalog now contains 279 source phrases with nine translated variants plus parameterized count/period patterns. The globe release baseline was 66 PHP tests / 1,235 assertions and 42 UI rendering checks; the assistant section above lists the latest totals. See [globe and localization notes](docs/globe-and-languages.md).

### Global English release — 14 November 2026

The global interface now uses English, restrained teal/peach gradients, distinct status colors, larger readable metadata and grouped top navigation. The approved banner-above-video composition and separate map page remain. Dates display UTC; recorded amounts remain explicitly IDR, including zero values. Existing free-text records and proper names are preserved.

The banner uses a static panoramic logistics composition, with no animated overlays. A custom SVG CargoTrace identity is used in the header, login and favicon. At this release, the globe opening used larger 3D vehicle models; the current introduction is described above. Global-map vehicles on seeded illustrative routes move toward their destination while in transit and pause during popup inspection. This is explicitly identified as illustrated route movement, not live GPS. Other map positions remain tied to recorded events.

Latest verification: **66 tests passed, 1,235 assertions** on PHP 8.5.12; **42 UI renderer checks** passed across all roles. Map motion checks and Composer security audit passed. Browser QC verified delivery-period switching and the administrator dashboard at 390×844 without horizontal page overflow. Earlier global-release checks cover role dashboards, customer notifications, shipment details and logout. See [release evidence and limitations](docs/global-release.md).

### Focused map inspection and delivery insights

- Quiet map styling keeps the selected route prominent. Clicking a vehicle opens a side panel with recorded journey stages, latest update and shipment actions; on mobile it becomes a bottom sheet.
- Delivery performance uses recorded delivery events over 7, 30 or 90 calendar days in UTC. Customers see only their own shipments. Previous-period comparisons appear only when both periods have deliveries; no records means no invented percentage. Expand the records to inspect the underlying shipments.
- Shipment details and the map panel offer a branded A4 summary PDF. Access follows shipment permissions; remote resources and executable PDF content are disabled. The summary is not an invoice or proof of delivery.
- Contextual loading placeholders, useful empty-state actions, save feedback and restrained transitions improve navigation. Reduced-motion preferences are respected, and superseded page requests are cancelled.

Implementation and verification details: [premium experience notes](docs/premium-experience.md).

Submission fixes include customer-only registration, carrier-catalog tests, valid next-status choices, field-level errors, duplicate-submit prevention, addressable views, advanced filters and complete timeline pagination. GitHub push and final deployment are managed by the project owner.

Documentation: [architecture and ERD](docs/architecture.md), [data dictionary](docs/data-dictionary.md), [QC baseline](docs/ui-ux-qc-2026-11-14.md), [asset attribution](docs/assets.md), [Postman collection](docs/postman/CargoTrace.postman_collection.json).

### 1. Multi-Modal Shipment Tracking
- **Air Freight**, **Ocean Maritime**, and **Land Logistics** displayed with animated vehicle markers on the interactive map. The seeded vehicle movement follows schematic demo routes and is a simulation, not live GPS, AIS, or ADS-B telemetry.
- Dynamic waypoint path interpolation with automatic heading and bearing calculation so aircraft, ships, and trucks face their realistic direction of travel.
- Smooth inspection with active-vehicle stabilization: opening a vehicle popup pins its position to eliminate jitter during reading.
- Cargo details on vehicle click:
  - **Commodity & Tonnage**: e.g., Bituminous Steam Coal (14,500 Ton), Grade-1 Organic Gayo Arabica Coffee (25 Ton), Crude Palm Oil (CPO, 8,200 Ton), Pupuk Iskandar Muda (PIM) Granular Fertilizer.
  - **Financial Cargo Valuation**: Prominently displays declared monetary value in Indonesian Rupiah (e.g., `Rp 21.750.000.000` / `Rp 98.400.000.000` / `Rp 3.750.000.000`).
  - **Origin & Destination**: Detailed port, airport, or freight depot names with scheduled departure and Estimated Time of Arrival (ETA).
  - **Current Weather Lookup**: Open-Meteo current conditions at the latest recorded position (or the shipment origin when no position event exists): temperature, precipitation, wind speed, and weather code. Weather and speed values on seeded demo vehicles are illustrative scenario data, not live measurements or a computed impact.

### 2. Keyless Map Style
- The 2D map uses one locally stored MapLibre style with OSM-derived vector tiles from OpenFreeMap. A standard OSM raster tile is used only when WebGL is unavailable.
- Facility filters show curated reference locations and matching records from the local locations table at broad zoom. At close zoom, they also load nearby OSM features through Overpass when available.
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
- `POST /api/register`: Create a Customer account with name, unique email, password (12–128 characters) and password_confirmation. Role and activation overrides are rejected. Sign in separately after registration.
- `POST /api/login`: Authenticate and obtain a Laravel Sanctum Bearer token.
- `POST /api/logout`: Revoke active Bearer token.
- `GET /api/user`: Retrieve authenticated user identity and role.

### Operations & Dashboard
- `GET /api/workspace/summary`: Real-time aggregated metrics (Total, In-Transit, Delayed, Open Exceptions, Cargo Valuation).
- `GET /api/workspace/operations`: Live operational feed including moving fleet coordinates, routes, weather impact, and carriers.
- `GET /api/map/facilities`: List ports, airports, or cargo hubs using `scope=overview`; bounded viewport queries also include nearby OpenStreetMap facilities.

### Shipments & Tracking
- `GET /api/shipments`: Filtered, sorted, and paginated shipment listing.
- `POST /api/shipments`: Create new shipment (Operator/Admin only).
- `GET /api/shipments/{id}`: Detailed shipment inspection with manifest items.
- `PATCH /api/shipments/{id}`: Partial update (cannot alter status directly).
- `DELETE /api/shipments/{id}`: Soft archive (Administrator only).
- `POST /api/shipments/{id}/status`: Controlled status transition with audit logging.
- `GET /api/shipments/{id}/tracking`: Chronological tracking event history.
- `POST /api/shipments/{id}/tracking`: Append historical tracking event.
- `GET /api/shipments/{id}/weather`: On-demand Open-Meteo current weather model at the last recorded position or origin.
- `GET /api/shipments/{id}/route-conditions`: On-demand weather risk near the last recorded point and destination, plus modelled wave height for sea routes when available. This is a weather indicator, not a live storm alert, operational exception or vehicle position. The UI shows model timestamps and source. Actual disruptions come from recorded shipment exceptions and checkpoints.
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
Verified 29 November 2026: 105 tests passed (1550 assertions).
Runtime: PHP 8.5.12, PHPUnit 12.5.42, SQLite in memory.
Result: full backend suite passed.
```

Coverage highlights:
- `AuthenticationTest`: Multi-role login, rate limiting, token revocation, CSRF enforcement.
- `ShipmentLifecycleTest`: Finite state machine, terminal DELIVERED status protection, audit rollback.
- `ShipmentOperationsTest`: Manifest creation, customer scoping, administrator-only deletion, sorting/pagination.
- `TrackingRiskTest`: Coordinate fallback, threshold calculations, exception resolution, notification dispatch.
- `ExternalWeatherApiTest`: Open-Meteo adapter normalization, HTTP failure tolerance, safe 503 fallback.
- `OperationsMapTest`: Idempotent transport seeders, three-mode exposure (Air, Sea, Land), boundary validation.
- `WebWorkspaceTest`: Session-to-API access, customer isolation, role-based view enforcement.
- `BookingTest`: Quote integrity, payment retries, invoice ownership, scheduling and archived-shipment history.
- `DeploymentTest`: First-admin creation, database readiness, optional assistant configuration and same-origin authentication.

---

## Local Installation & Setup Guide

### Docker local setup

Docker Compose runs the Laravel app and MySQL together. The image builds the Vite and map assets, so PHP, Composer, Node.js and MySQL are not required on the host. Docker Desktop or another running Docker Engine is required. This setup uses a separate Docker database and does not import your existing local or hosted data.

From the repository root in PowerShell:

```powershell
Copy-Item .env.docker.example .env.docker
docker run --rm php:8.3-cli-bookworm php -r "echo base64_encode(random_bytes(32));"
```

Open `.env.docker`. Set `APP_KEY` to `base64:` followed by the generated output. Replace `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` with two different long passwords. Keep this file private and keep `APP_KEY` unchanged after creating accounts. Then start the stack:

```powershell
docker compose --env-file .env.docker up --build -d
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker exec app php artisan db:seed --class=GlobalNetworkSeeder
docker compose --env-file .env.docker exec app php artisan cargotrace:create-admin
```

Open `http://localhost:8000`. The app waits for MySQL to become healthy and applies pending migrations on startup. The network seeder is safe to rerun; the administrator command prompts for your own email and password. Optional sample shipments require the separate seeding steps below and should be used only with disposable data.

```powershell
docker compose --env-file .env.docker logs -f app
docker compose --env-file .env.docker down
```

`down` keeps the named MySQL and app-storage volumes. Rebuild with `up --build -d` after changing source files. This Compose file is for local use; it does not change the existing alwaysdata GitHub deployment workflow. The Docker setup does not provide live carrier GPS, AIS or ADS-B tracking.

### System Requirements
- **Git**: available in your terminal to clone the repository
- **PHP**: 8.3.4+ with the extensions required by Composer; check the active CLI version with `php -v`
- **Composer**: 2.7+
- **MySQL**: 8.0+
- **Node.js**: required to rebuild the served CSS and map assets. Install dependencies with `npm ci`; compiled public map assets are included for hosts that do not run npm.

The commands below use PowerShell. Start your MySQL service before the database steps. PHP bundled with an older local server stack may be too old; the PHP executable on your terminal path must meet the requirement above.

### Step 1: Environment Setup
From the parent folder where you want to store the project:

```powershell
git clone https://github.com/Lutpiuuww/CargoTrace-Global-Shipment-Visibility.git
Set-Location CargoTrace-Global-Shipment-Visibility
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
```

Generate the application key once for a fresh installation. If you already have a working checkout, enter that folder instead of cloning again, keep its `.env` and `APP_KEY`, and skip key generation.

### Step 2: Database Configuration
Create an empty MySQL database named `cargotrace` using your database administration tool. Open `.env` and set the local URL and your own MySQL credentials:
```env
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
SEED_DEMO_PASSWORD=replace-with-a-private-password-of-at-least-12-characters
```

### Step 3: Create the Schema and Choose Initial Data
Create the database tables:

```powershell
php artisan migrate
```

For a fresh local evaluation database, the following optional seeders add test accounts, shipments and reference locations. Set your own `SEED_DEMO_PASSWORD` of at least 12 characters before running them:

```powershell
# Seed base accounts, carriers, locations, and 30 sample shipments
php artisan db:seed
php artisan db:seed --class=DemoTransportSeeder # adds 36 simulated air, sea, and land shipments
php artisan db:seed --class=GlobalNetworkSeeder # adds missing worldwide reference hubs only
php artisan db:seed --class=InternationalShowcaseSeeder # adds nine international sample shipments
```

`DemoTransportSeeder` deletes and replaces only its `CT-DEMO-*` shipments. `InternationalShowcaseSeeder` is additive and safe to rerun: it leaves existing shipments, edits and archived records untouched. It requires an active customer and administrator or operator; by default it assigns examples to the newest active customer. Set `SHOWCASE_CUSTOMER_EMAIL` to assign them to a specific active customer. The nine routes show imports to Indonesia, exports from Indonesia, and shipments between other countries by sea, air and road. Their moving vehicles are illustrative estimates along planned routes, not live GPS, AIS or ADS-B positions. The alwaysdata deployment runs this seeder after each push to `main`; no data appears on the hosted site until that push deploys. To start with an empty shipment database instead, skip the sample seeders and create an administrator with `php artisan cargotrace:create-admin`; that account can create users and master data through the application. Public database initialization/import is covered in the [Wasmer guide](docs/deploy-wasmer.md).

### Step 4: Start the Development Server
Launch the local web server:

```powershell
node tools/build-styles.cjs
npm ci
npm run build
php artisan serve
```
Open your browser and navigate to: `http://127.0.0.1:8000`

After editing CSS sources, rebuild the served bundle with `node tools/build-styles.cjs`. After editing `resources/js/map-base.js`, rebuild the public map script and worker with `npm run build:maps`. Run `node tools/ui-smoke.cjs` and `node tools/map-motion-smoke.cjs` for renderer and map checks. For a custom local port, include the exact host and port in `SANCTUM_STATEFUL_DOMAINS` so same-origin web sessions can call the API. Public deployment configuration and remaining boundaries are documented in [release notes](docs/global-release.md).

The chatbot is optional: set `GROQ_API_KEY` only in your private `.env`, then run `php artisan config:clear` if configuration was cached. Never add `.env`, API keys or database credentials to GitHub.

### Wasmer Edge

Follow the [Wasmer Edge guide](docs/deploy-wasmer.md) to generate the release package. Its default namespace is `Lutpiuuww`; confirm that it also exists in your Wasmer account. GitHub publishing and Wasmer deployment are separate owner-run steps. The preparation script does not commit, push or deploy anything.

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

## Deploy on Laravel Cloud

Use the [Laravel Cloud deployment guide](docs/deploy-laravel-cloud.md) for the recommended Laravel and managed MySQL setup. It includes build and deploy commands that check configuration, connect to the database, run migrations, and verify the required tables before traffic switches to a new release.

## Deploy on Vercel (existing setup)

Import the GitHub repository with the **Other** preset and the repository root as the Root Directory. Use the build settings from `vercel.json`. Vercel serves the committed CSS, scripts, images and videos as static assets. The PHP 8.4 community runtime installs the locked Composer dependencies and forwards web and API requests to Laravel.

Set Production environment variables in the Vercel dashboard:

- `APP_URL`: the exact public HTTPS origin.
- `APP_KEY`: the existing production Laravel key, or generate one once for a new installation with `php artisan key:generate --show`.
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`: credentials for a reachable MySQL server. Apply your provider's TLS settings.
- `GROQ_API_KEY`: required for the chat assistant.

From a trusted machine configured for the target database, run `php artisan migrate:status` to verify the connection, then `php artisan migrate --force` to apply the schema. On a fresh database create the administrator with `php artisan cargotrace:create-admin`. To retain existing accounts and shipments, restore the existing database before applying pending migrations. Use a separate database and secrets for preview deployments.

After deployment, open `/up`, then `/login`. Sign in and open the shipment list to verify database-backed sessions. Runtime errors appear in the Vercel function logs. If `/up` works but `/login` returns 500, read the first `ERROR:` line for that request in **Runtime Logs**. It now shows the exception message without a long stack trace. Check the Production values of `APP_KEY` and the database variables, then confirm that the production database is reachable and migrated. A local MySQL host such as `127.0.0.1` is not reachable from Vercel.
