# Customer portal editorial implementation

Update: authenticated local MySQL validation was subsequently completed for all three roles. The shared design now extends to staff and login. See `mega-design.md` for current verification; the database limitation below describes the earlier preview only.

## Changes

- Added a customer-only root class and stylesheet. Staff dashboards retain their existing layout.
- Reused the approved hero image, palette, film and navigation. No new image service, font request or animation engine is introduced.
- Banner remains above video. Serif display type and limited peach accents distinguish brand content from functional data.
- Four primary counters expose waiting, in-transit, delivered and delayed categories. Value and active issues remain secondary clickable links. Totals come from workspace summary data, not fabricated counters.
- Latest activity reads latest_event_at/type/location/description from the existing operations payload. The previous trackingEvents field was not supplied by that response.
- Removed the embedded customer-dashboard map and its controls; the dedicated map page remains linked. Removed unsubstantiated service claims about insurance protection, live weather sensors and 24/7 support.
- Refined customer detail panel typography and spacing through scoped CSS. Existing detail actions and permission checks are retained.

## Verification and limits

JavaScript syntax and Blade compilation passed. Renderer checks cover populated and empty input, correct latest-event fields and the absence of a dashboard map. Production click-handler checks exercised all seven KPI kinds, shipments/map/notifications destinations and shipment detail dispatch. Browser preview verified delayed/delivered/all filters, keyboard focus, desktop and mobile reflow, and no console errors. At 1280×720 video bottom was 684px; at 390×667 it was approximately 635px. Page width did not exceed the viewport. Preview used isolated test data, labeled in its page title; that data was not seeded into the database.

Local MySQL refused connections on port 3306. Therefore an authenticated walkthrough with current database records was not completed, and no end-to-end backend success is claimed. Temporary preview files were removed after the visual checks. Browser autoplay restrictions continue to apply.

## Anti-slop delivery review

- Hard gate PASS for the changed UI: no extra assets, fabricated testimonials or unsupported service claims; production handlers preserve functional routes; renderer empty states verified; no overflow at 390px; focus outline observed via keyboard. Existing loading/error handling remains in the app renderer.
- Purpose gate PASS: hero scrim serves text readability, dark guide distinguishes explanatory content, counters sit flat without card shadows, and short text entrance respects reduced motion.
- Liveliness PASS: ENERGY 2, RHYTHM 4, MOTION 2; hero, film, numeric summary, list and guide have different compositions and a single peach action accent. Direction declared before editing.
- Craft PASS within preview scope: syntax/Blade/handler checks passed, browser filters and keyboard focus verified, all new action attributes map to existing dispatch branches. Authenticated database validation remains unavailable as described above.
- Contrast PASS for checked pairs: muted #526e71 on #f6f7f3 = 5.10:1; peach #e8bba6 on #0c313a = 7.97:1; light text #d9e6e5 on #0c313a = 10.82:1. Hero text sits over a dark readability scrim.
