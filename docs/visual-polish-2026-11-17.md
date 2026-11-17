# Visual polish and movement QA — 17 November 2026

Scope: the six requested changes to language feedback, entry globe, account avatar, cargo movement, map colors and draggable assistant. Preserve banner composition, video, role authorization and PDF exports.

## Changes

1. Removed the language-announcement elements on sign-in and workspace pages, and stopped writing the language name to a floating notice. Language selection, persistence and document direction still work.
2. Replaced the intro's oversized, independently constructed models with small instances of the shared aircraft/ship/truck geometry. Retained the local Earth texture, reduced the atmospheric rim, used restrained directional lighting and a smooth camera easing curve. No new raster asset or remote animation dependency was added. Skip, timeout, reduced-motion bypass and resource disposal remain.
3. Replaced the account initial with a local inline profile silhouette in a subtle rounded square. Name and role remain alongside it; no fictional profile photograph was introduced.
4. Added `cargo-motion.js`, consumed by both 2D and 3D maps. It measures great-circle segment lengths, precomputes a route, and samples progress using the same spherical interpolation. The illustrative profiles are 780 km/h air, 32 km/h sea and 65 km/h road, displayed at 120× time. Routes have a minimum two-minute display duration so short routes do not race across the screen. These are animation defaults, not measured vehicle speeds. Frame gaps are capped at 100 ms; reaching the endpoint does not loop back. Non-illustrated shipments retain their recorded position. Both map modes have pause controls; hidden views/tabs and reduced motion stop animation. Selection pauses the inspected vehicle. 2D lines follow the sampled route and unwrap longitude across the date line.
5. Defaulted both 2D global and shipment-detail maps to Esri World Topographic, added Terrain to the switcher and removed the desaturation/brightness filter. The active tile choice is reused by detail maps. OpenStreetMap, HOT and Gray canvas remain explicit alternatives. [Esri's topographic-map documentation](https://doc.arcgis.com/en/data-appliance/2022/maps/world-topographic-map.htm) describes the relief/land-cover basemap; attribution is kept on the maps. External tile availability is still a provider dependency.
6. Made the assistant launcher movable with Pointer Events and pointer capture. A six-pixel threshold separates dragging from clicking, and releasing a drag does not open the chat. Position is clamped to the viewport and stored as relative coordinates in localStorage. Alt + arrow keys move it; Alt + Home restores the default. The panel recalculates its placement and width on opening/resizing so it stays on screen. Conversation content is still memory-only.

Animation never writes a new location, changes ETA or marks a shipment delivered. Real GPS/AIS/ADS-B integration is still a separate requirement. The two map views use the same speed policy but initialize movement from recorded positions; this release does not provide a shared wall-clock playback timeline between views.

## Verification

- PHPUnit: 80 tests / 1,289 assertions passed on in-memory SQLite.
- UI source checks: 48 across three roles; these verify render logic rather than layout.
- `node tools/motion-profile-test.cjs`: distance, relative mode speeds, equal-distance movement across different route lengths, short-route minimum, frame stalls, endpoint clamping, invalid coordinates and antimeridian handling passed.
- `node tools/map-motion-smoke.cjs`: movement, delivered exclusion, inspected/pause state, reduced motion, hidden tab and navigation cleanup passed.
- `node tools/globe-locale-test.cjs`: geometry and 280 catalog phrases across ten languages passed.
- JavaScript syntax and CSS bundle build passed.
- Browser: switching languages on login/workspace created no notice element. Profile silhouette rendered with no initial text. Global/detail maps loaded Terrain tile images and had computed `filter: none`. Staff and customer authenticated shells were checked after full reloads.
- Browser: 2D and 3D pause/resume controls changed state, with only the relevant pause control visible in each mode.
- Browser: mouse drag moved the assistant from bottom-right to the left side without opening it; clicking afterward opened the panel. The moved position survived reload. Keyboard move/reset worked. At a 390 × 844 viewport (375 px content width), the revised phone panel occupied x=12 to x=363, with no page overflow. Actual touch hardware was not tested; touch support uses the same Pointer Events path and `touch-action: none`.
- The entry renderer was visually inspected in a temporary preview fixture, in addition to the real login intro being exercised. The fixture was removed after testing.
- No JavaScript console errors were captured in the checked browser sessions. A browser-history restoration retained an earlier account shell until reload during QA, so account switches were verified after a full reload; cross-account back-cache behavior is not certified by this pass.

Browser QA used a disposable seeded SQLite database and separate session cookie. No working database was migrated or reseeded. Live Groq shipment queries and PDF generation were not re-run for this UI-only change. Existing PDF backend checks passed. No GitHub push or deployment was performed.

## Scoped design delivery gate

- Hard gate PASS: six changes have real handlers; native language selector and account labels retained; keyboard movement, focus and phone bounds were checked. No invented customer identity or live-tracking claim added.
- Purpose PASS: topography restores geographic context; profile silhouette identifies an account; restrained Earth lighting and small vehicles remove the toy-like intro scale. The assistant's panel shadow continues to indicate its floating layer.
- Liveliness PASS: established CargoTrace teal/peach identity retained, ENERGY 1 / RHYTHM 1 / MOTION 1. Route motion distinguishes transport modes and the intro remains short, skippable and reduced-motion aware.
- Craft PASS: shared speed/interpolation code and consistent tile provider replace duplicated timing and faded map treatments. Built bundle, automated regression checks and bounded browser QA passed, with the limitations above recorded.
