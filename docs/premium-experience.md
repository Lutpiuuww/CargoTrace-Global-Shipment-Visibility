# Premium experience — 14 November 2026

This iteration preserves the approved teal/peach identity, static banner above the video, horizontal navigation and separate global-map page.

## Changes

- Leaflet tiles use a restrained visual treatment. Selecting a shipment dims other markers, highlights its route and opens a non-modal inspection panel. Escape closes the panel and restores focus. Mobile uses a bottom sheet. Vehicle hover pauses illustrated movement to make selection easier.
- Dashboard performance comes from `DeliveryInsightsService`, available at authenticated `GET /api/workspace/insights?days=7|30|90`. It counts currently delivered shipments using their latest recorded DELIVERED event. On-time means that event occurred no later than scheduled arrival. Missing delivery events are excluded. Customer ownership and soft-delete scoping apply.
- Periods include today in UTC and compare with the preceding equal-length period. Rates are null when no deliveries exist; percentage-point changes require both periods. Daily totals cover the entire chosen period. Drill-down lists the latest 100 matching deliveries and states that limit.
- Authenticated `GET /shipments/{id}/report.pdf` creates an A4 summary with CargoTrace branding, route, schedule, assessed delay, cargo items, recorded events and exceptions. Customers cannot export another customer's shipment. It is rate-limited, private and not cached. Dompdf remote access, PHP and JavaScript execution are disabled. A solid-color logo variant is used for PDF compatibility.
- Loading states reflect the destination screen. Empty shipment views offer clear filters or creation according to permissions. Forms announce saving and prevent duplicate submission. Navigation uses restrained motion, history scroll restoration and cancellation of superseded GET requests.
- Added Dompdf 3.1.6. Compatible security patches update Laravel to 13.42.0 and Symfony HTTP Foundation, HTTP Kernel and Routing to 8.1.11.

## Verification

- PHPUnit: 66 tests, 1,235 assertions passed, using SQLite in memory.
- UI source smoke: 42 checks passed across administrator, operator and customer renderers. These check rendering logic, not full browser layout.
- Map motion smoke passed: road/sea/air movement, delivered exclusion, inspection pause, reduced motion, hidden tabs and navigation cleanup.
- Composer audit: no security vulnerability advisories found at verification time.
- Browser checks on a separate seeded SQLite database: administrator delivery metrics load; 7/30/90-day switching works; 390×844 dashboard has no horizontal page overflow; sign-out confirmation returns to login. Earlier iteration checks verified map inspection and PDF download; the PDF was rendered to verify A4 content layout.
- Shipment report tests cover guest rejection, customer ownership and staff access. Insights tests cover real counts, prior-period comparison, empty values and invalid periods.

## Boundaries

Map vehicle motion remains an illustration of seeded routes, not GPS, AIS or ADS-B telemetry. The selected route uses available route points, not a guarantee of a live transport corridor. PDF contents reflect stored records, including original free-text language and declared IDR amounts. Full assistive-technology certification and low-end-device profiling remain outside this check. Audible video autoplay still depends on browser policy.

No GitHub push or deployment is performed by this iteration. The project owner manages final publication.
