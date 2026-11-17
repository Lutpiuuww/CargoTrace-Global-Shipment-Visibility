# Global English release — 14 November 2026

## Delivered

- English navigation, login, dashboard, forms, status labels, empty/error states, map controls and newly generated operational notifications across all three roles.
- Restrained teal/peach gradients, semantic lifecycle/severity colors, larger metadata and touch targets, shared CSS bundle, top navigation with grouped administrative tools.
- Banner above video retained. Intro globe with aircraft, ship and truck now completes in approximately 2.4 seconds; Skip, Escape, reduced-motion and save-data fallbacks remain available.
- Addressable shipment/view URLs and browser Back/Forward state; field errors; duplicate-submit protection; advanced shipment filters; full paginated timeline retrieval; only valid next-status actions; readable audit field comparisons.
- Worldwide map opening and Asia-Pacific, Europe/Africa, Americas and Worldwide presets. Added 32 reference ports/airports across multiple continents through an idempotent seeder. Existing customer shipments and tracking histories were not reseeded.
- Customer-only `POST /api/register`, with password confirmation, hashing, unique email, rate limiting, audit recording and rejection of role/activation overrides. Registration creates an account; sign in separately to receive a session/token.
- English UTC date display. Monetary values remain explicitly IDR; zero is a valid value. No exchange-rate conversion is implied.

## Verification

On 14 November 2026: PHP 8.5.12, PHPUnit 12.5.42, isolated SQLite: **63 tests, 1,213 assertions, all passing**. `node tools/ui-smoke.cjs` passed **30 renderer checks** across Administrator, Operator and Customer; these checks use DOM stubs and do not establish visual accessibility compliance. JavaScript syntax checks and Blade compilation passed.

Browser QC used a separate SQLite database and QA server, not the main MySQL shipment data. Verified login, Admin/Customer/Operator dashboard rendering, shipment list, direct-link detail/timeline and valid next-status option, customer notifications, operator shipment form with global location choices, and logout confirmation. Desktop viewport was 1280×720. At 390×844 the customer banner and video were both visible; video bottom was approximately 742px and document width did not exceed viewport width. The extra source patches following this browser pass were validated by automated checks; a complete browser acceptance matrix is still appropriate before publishing.

The MySQL `GlobalNetworkSeeder` was run successfully. All existing migrations were already applied before this release. GitHub push and final deployment remain the owner's responsibility.

## Known limitations and future work

- Coverage is a worldwide reference network, not a complete directory of every country's facilities or carrier service. OpenStreetMap facilities are queried on demand at zoom level 8 or higher and can be unavailable upstream.
- Positions come from recorded tracking events or origin fallback. Planned polylines are not verified road, shipping or flight itineraries. There is no live GPS/AIS/ADS-B feed and no automatic physical-delivery confirmation.
- Global-map seeded route illustrations now animate aircraft, ship and truck icons while IN_TRANSIT. Motion pauses during popup inspection, reduced motion, hidden tabs or facility-layer inspection and stops when leaving the map. Completed shipments are excluded. `node tools/map-motion-smoke.cjs` verifies these animation cases independently of backend tracking.
- The operations feed is bounded to 200 shipments; server pagination remains available through the shipment list. Dense fleets would benefit from clustering and a paged/bounded viewport feed.
- Older shipment descriptions, proper names and notification records are preserved as entered and may remain Indonesian. Newly generated operational notifications use English.
- All declared amounts are currently IDR. A per-record multi-currency model and exchange-rate conversion have not been introduced.
- Reference selectors now load all pages; a server-backed searchable combobox would be preferable for very large location catalogs.
- Native date picker text follows the browser/OS language even when application copy is English. Date/time inputs use the device timezone and serialize to UTC.
- Audible autoplay depends on browser policy. Native video controls remain available. Existing interaction-based audio-unlock behavior is retained.
- The CSS bundle preserves compatibility layers from earlier designs. Source consolidation into a smaller component stylesheet remains a maintenance task; rebuild the bundle after source CSS edits.
- Full screen-reader testing, measured contrast across every state, 200% zoom across every screen and slow-device performance profiling are not certified by this release.

## Run and maintain

The subsequent [premium experience iteration](premium-experience.md) adds focused map inspection, recorded delivery analytics and protected PDF summaries. Its current verification total is 66 tests / 1,235 assertions and 42 UI renderer checks; earlier counts in this document describe the original release baseline.

```powershell
composer install
php artisan migrate
php artisan db:seed --class=GlobalNetworkSeeder
node tools/build-styles.cjs
node tools/ui-smoke.cjs
php vendor/bin/phpunit --do-not-cache-result
php artisan serve
```

`GlobalNetworkSeeder` adds missing reference hubs only. Do not use `migrate:fresh` on a working database. Base seeders require `SEED_DEMO_PASSWORD` and are intended for an isolated development or demonstration environment.

Before publishing: set the public HTTPS APP_URL, APP_ENV=production and APP_DEBUG=false; configure MySQL, secure session cookies and SANCTUM_STATEFUL_DOMAINS with the exact frontend host/port; keep `.env` out of Git; build styles; run tests; migrate with a backup; verify all role journeys over HTTPS. Supply the live URL and restricted demonstration accounts to the examiner separately.
