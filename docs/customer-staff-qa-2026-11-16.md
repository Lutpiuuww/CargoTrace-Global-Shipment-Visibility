# Customer and staff QA — 16 November 2026

Scope: fix clipped customer hero text and verify the main customer and logistics-operator workflows. Preserve the established teal/peach design, banner artwork, separate map page, video and PDF export.

## Fixes

- Customer banner: content-driven height, compact heading and no flex shrinking. The existing intro sizing measures the actual banner height before assigning remaining room to video. Short viewports may scroll when necessary rather than hiding content.
- Staff banner: content-driven height with the computed banner size retained as a minimum.
- Tablet header (761–1100 px): search gets a separate row below brand/account controls; navigation follows it. This prevents overlap with the language selector.
- Shipment table: Estimated arrival uses `eta_at`, falling back to `expected_arrival_at`. Previously this column always showed the original schedule, contradicting delayed ETA in details.
- Staff tracking: locations are selected by name from existing master records instead of entering an internal numeric ID. The form loads those records before rendering.
- Tracking/new-exception Cancel returns to the shipment; exception-follow-up Cancel retains its exception-details destination.
- Customer greeting retains a space when the line break is hidden in compact layouts.

## Browser checks

Browser QA used a disposable SQLite database with the existing database and transport seeders, separate session cookie and file cache. No working shipment/account data was changed. Both roles were logged out and the temporary server/database removed afterward.

| Role | Check | Result |
| --- | --- | --- |
| Customer | Overview, totals and banner | Rendered; no clipped text/actions |
| Customer | Shipment status filter and reset | Delivered filter returned one initial record; reset restored 12 |
| Customer | Shipment detail and route/timeline | Loaded; no staff edit/status controls exposed |
| Customer | Latest ETA in shipment list | CT-SEA-05 showed the same revised ETA as details |
| Customer | Notifications and read action | Records loaded; unread count changed from 6 to 5 |
| Customer | Tracking map, globe and inspection | Both modes and selected-shipment panel loaded |
| Customer | PDF export | Summary PDF downloaded from the inspection panel |
| Staff | Overview/banner | Content remained inside the banner |
| Staff | Shipment list/detail/create form | Opened; carrier and origin/destination selectors populated |
| Staff | Tracking event | Selected a named location, saved event and verified new timeline entry |
| Staff | Tracking Cancel | Returned to the correct shipment detail |
| Staff | Exception follow-up | Saved Resolved with notes; detail showed resolved timestamp |
| Staff | Delivery status | Saved Delivered; notification showed destination and confirmation note |
| Customer after staff changes | Event/status notifications | Staff's new confirmation appeared in the customer's notifications |
| Both | Sign out | Confirmation and session exit worked |

Measured responsive checks: customer banner contents stayed inside their bounds at 1280 × 720, 900 × 780 and 390 × 844 browser viewports. The 390 px viewport had a 375 px content width/scroll width with scrollbar: no horizontal overflow. Indonesian and Arabic customer banners also passed at this width, including RTL direction. Staff mobile banner had no clipped visible text or horizontal overflow. No browser console errors were captured in the checked sessions.

## Automated verification

- PHPUnit: 80 tests, 1,289 assertions, in-memory SQLite. Includes customer scoping, staff authorization, tracking/status/exception behavior, PDF access and assistant isolation.
- UI renderer checks: 48 across all three roles. Added regression coverage for revised ETA and scheduled-arrival fallback. These are source/DOM-stub checks, not substitutes for the browser layout checks above.
- Map motion and globe/10-language checks passed; JavaScript syntax checks passed.

Limits: this is bounded role QA, not a claim to have exercised every data combination or locale. The create-shipment form was opened but a new shipment was not submitted in the browser; existing backend tests cover creation. Weather and facilities provider availability and live Groq shipment queries were not retested. Real GPS tracking remains outside this release. No deployment or GitHub push was performed.

## Scoped design gate

Direction: preserve the existing CargoTrace identity, ENERGY 1 / RHYTHM 1 / MOTION 1. Function PASS: real role workflows above, including saved changes in isolated data. Purpose PASS: compact heading and intrinsic height preserve readable content; tablet rows separate controls that previously collided. Responsiveness PASS: measured desktop/tablet/mobile and RTL banner checks. Preservation PASS: PDF download and map modes remain functional; no new animation or visual asset was introduced.
