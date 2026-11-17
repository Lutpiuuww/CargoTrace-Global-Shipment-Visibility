# Globe and interface languages

## Design direction

This is the shipment map for customers and logistics staff, using the existing CargoTrace teal/peach identity. ENERGY 2 / RHYTHM 1 / MOTION 2: the earth is the focal point; the surrounding tools remain quiet. Earth lighting and its restrained atmosphere communicate spherical geography. Mode colors distinguish transport, and the peach accent marks controls and visible focus. Vehicle motion explains illustrative transport progress. Camera movement only follows user selection and stops when reduced motion is preferred. Rotation symbols are functional controls, not decorative arrows.

## Globe behavior

### Follow-up map polish

The first visible 2D view starts at latitude 12, longitude 105, zoom 4. Hidden-map route inspection no longer fits a zero-size Leaflet viewport, and returning to an already visited 2D view preserves its camera. Globe Earth texture, lighting and animation behavior are unchanged.

`cargo-vehicle-models.js` replaces block-shaped transport with reusable mesh templates: tapered aircraft fuselage and swept wings, shaped ship hull and container deck, and tractor/trailer geometry with glazing, mirrors and wheels. Clones share geometry/materials, retained until globe disposal. Geometry checks found finite vertices and valid bounds for all three models (1,260 aircraft, 444 ship and 1,520 truck triangles per template).

The requested paragraphs under the globe were removed from the visible interface. Earth imagery attribution and the distinction between illustrated movement and recorded positions remain documented here and in asset attribution. The inspector uses smaller type and a two-column metadata arrangement without changing its data, journey stages, actions or PDF link. Language selects are 192px on desktop and 180px on mobile; the mobile header accommodates the longer names.

Follow-up checks: 42 UI source checks, map motion and globe/locale checks passed. The PDF/insight feature tests passed (3 tests, 22 assertions). Browser checks verified closer 2D framing, new 3D models, the compact inspector with its PDF link, and the complete “Bahasa Indonesia” label at a 320px viewport (305px document width, no horizontal overflow).

Scoped delivery gate: function/responsiveness PASS (browser and existing checks); visual purpose PASS (vehicle geometry communicates transport mode); identity/motion PASS (existing Earth and controls retained); preservation PASS (PDF route/controller/template untouched, feature tests pass).

- `global-map-3d.js` integrates a lazily imported `tracking-globe.js` with the existing map view and inspection panel. The earth texture and Three.js module are local assets already used by the opening globe. Data does not depend on a translation service or new map API key.
- Default view is 3D, with a browser-stored 2D/3D preference. The 2D Leaflet map remains available, including street tiles and facility lookup. Only controls relevant to the active dimension are displayed.
- Mouse/touch drag rotates. Scroll/pinch zooms. Arrow keys rotate, +/- zoom and Home resets. There are native button equivalents and a native shipment selector for inspecting vehicles without canvas picking.
- Air, sea and road models animate only when an in-transit shipment has illustrative route points. Other positions use recorded coordinates. Unknown transport is a neutral marker rather than an invented truck. Reaching the end of an illustrated route does not mark a shipment delivered.
- The existing operations endpoint is polled every 30 seconds in an active map tab. Successful fetches show a refresh timestamp; failures retain the last positions with a connection message. These are updates to application records, not a live telemetry claim. GPS, AIS and ADS-B feeds are not connected.
- Dragging or selecting a region changes the viewing angle; selecting a shipment centers the globe and opens the existing panel. All filters synchronize with the selector. The street map's filter emits a dedicated event so propagation-stopping buttons do not prevent globe updates.
- The renderer caps pixel ratio at 1.5 and renders at approximately 25 frames per second. Hidden/offscreen views skip rendering; leaving the map disposes the renderer, geometries, materials, texture, observers and pointer handlers. No device-performance benchmark is claimed.
- WebGL/import/texture errors show an explanation and retain the 2D option. Latitude/longitude validation rejects absent or invalid coordinates. Spherical interpolation crosses the international date line correctly and handles coincident/antipodal endpoints.

## Language behavior

The selector offers English, Indonesian, Malay, Spanish, French, German, Portuguese, Arabic, Chinese and Japanese. `locale-catalog.js` provides 254 source phrases and nine translated variants. `i18n.js` translates known UI text/attributes and parameterized counts locally, retaining the source text so switching languages is reversible. It never changes field values or sends shipment text to another service.

Preferences are browser-local: one account key plus a last-used default for a new account. They are not synchronized between devices. Login has its own guest preference. Arabic sets `lang=ar` and `dir=rtl`; original shipment identifiers and input values are retained. An active form is not rerendered, so unsaved input is preserved. Map language switching preserves camera and selection. Date/number rendering follows the active locale; currency remains IDR without conversion. Browser-native controls can still follow OS language.

Coverage is intentionally explicit: core navigation, common forms/statuses, overview labels, globe instructions and controls have translations. Unknown technical text falls back to English. Backend validation messages, some advanced explanatory copy, Chart.js text not present in the DOM and PDF reports remain English. Original user descriptions and geographical proper names are preserved. Native-speaker editorial review and full backend/PDF localization are future work, not claimed complete here.

## Verification

- PHP suite: 66 tests and 1,235 assertions passed against in-memory SQLite; no application database was migrated for this work.
- UI source smoke: 42 checks passed across all three roles.
- Map motion smoke: existing motion checks pass; a regression assertion confirms the filter event is emitted even when the button stops DOM propagation.
- Globe/locale checks: route endpoints, distance weighting, invalid coordinates, dateline crossing, coincident and antipodal points, locale row completeness, ten language selections, RTL/LTR reversal, count substitution, untouched record text, fallback and storage behavior.
- Browser: administrator globe loaded with local Earth texture and recognizable transport models; keyboard rotate/zoom and shipment inspection worked; 2D/3D switching and road filtering worked; a 12-road-shipment selection yielded 13 options including the prompt. Indonesian login and workspace copy, Japanese controls and Arabic RTL were verified. At 390×844 the Arabic globe had document width 375px with no horizontal page overflow after the header fix.
- Customer browser check: 12 accessible shipments produced 13 selector options, and searching CT-AIR-01 reduced this to two options including the prompt. Clearing search restored the list. Zoom, both rotation buttons, regional focus, reset and pause/resume controls were clicked successfully.

Rebuild CSS with `node tools/build-styles.cjs`. Run `node tools/globe-locale-test.cjs`, `node tools/ui-smoke.cjs`, `node tools/map-motion-smoke.cjs` and `php vendor/bin/phpunit --do-not-cache-result`. Visual checks do not certify all screen readers, hardware or translation nuance. GitHub publication and deployment remain the owner's task.

## Design delivery gate (changed surfaces)

- Hard gate PASS: native controls have handlers and accessible labels; loading, WebGL failure, empty-data and connection states exist. The mobile RTL page was measured without horizontal overflow. Motion can be paused and respects reduced-motion preferences. New foreground/background text pairs pass the 4.5:1 contrast assertions in the globe/locale test. No telemetry or translation-completeness claims are fabricated.
- Purpose gate PASS: the earth's dark surface supports geographic texture and the existing transport identity. Atmosphere belongs only to the globe. Rotation symbols operate the camera. No banner animation, marketing badge, invented statistic or ornamental arrow was added.
- Liveliness PASS: ENERGY 2 / RHYTHM 1 / MOTION 2 is declared above. Earth is the focal point; camera and vehicle motion serve inspection. The existing teal/peach accents and surrounding whitespace carry the CargoTrace identity.
- Craftsmanship PASS: module loading, dimension switching, filtering, search, native selection and keyboard controls were exercised. Existing PHP/UI/motion tests pass. Explicit English fallback and record-source explanations avoid overstating the implementation. Existing unrelated screens were not recertified by this scoped gate.
