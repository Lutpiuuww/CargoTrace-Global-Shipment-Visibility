# CargoTrace Design Direction

Status: CargoTrace experience v3.0, 4 November 2026
Product: CargoTrace Global Shipment Visibility Platform  
Tagline: See Every Shipment. Act Before Delay.

This document is the visual source of truth for CargoTrace. UI implementation must follow this direction unless a later design decision updates this file.

## Customer editorial direction, 12 November 2026

The customer portal now uses restrained editorial typography: Georgia for the hero, film heading and large shipment counts; the existing sans serif remains for controls and data. The approved teal palette carries the brand, with peach reserved for the primary action. ENERGY 2/5, RHYTHM 4/5, MOTION 2/5: a short text entrance, a single user-provided film and otherwise stationary data. Reduced-motion preferences suppress entrance animation.

The original hero image remains above the film. A dark scrim protects the hero text and links; it is a readability treatment rather than decoration. Viewport fitting budgets the banner's measured height, not just the requested CSS height. The summary uses typographic counts without separate elevated cards. Shipment rows remain compact, followed by genuine latest-event data and a factual guide to tracking. The customer dashboard does not embed a map; map links open its dedicated view. Customer-specific styles also refine detail panels without changing their permissions or data flow.

## Experience v3 direction

The approved direction uses a navy navigation shell, light operational surfaces, photographic logistics banners and dimensional depth. The entry globe is a textured WebGL sphere with continents, ocean, directional lighting and moving aircraft, container ship and cargo truck meshes. These are brand animations and do not claim live shipment positions. Data tables and the existing geographic tracking map remain readable operational surfaces.

Entry animation lasts 5.3 seconds, once per login session, with keyboard skip, restored focus and reduced-motion fallback. The local Three.js module and texture load only for the opening. Video attempts audible playback when visible after entry. If browser policy blocks it, playback retries muted; a subsequent trusted interaction can enable sound. Only native media controls remain available. Reduced-motion and data-saving connections use manual playback. All opening assets and HD media are served locally.

The approved five-color palette is peach #EAA27C, sand #E8BBA6, mist #8DB6BC, teal #0E8991 and deep teal #0C313A. Deep teal carries text and primary controls; warm accents mark supporting categories. Semantic error colors remain distinguishable. Route labels use Asal/Tujuan or prose instead of decorative arrows across all roles.

The approved first hero image remains the banner across login and dashboards. Supporting illustrations and the user-provided video introduce multimodal transport. Transitions clarify entry and navigation; data does not move continuously.

## Product character

CargoTrace is a calm, precise operations tool for global logistics. It should feel trustworthy and useful during long monitoring sessions. The interface gives priority to the operational decision a user needs to make, then exposes supporting context.

The visual language is:

- Dark navy operations workspace by default.
- Professional, calm, and information-rich without feeling crowded.
- Structured through a clear grid and deliberate whitespace.
- Global in scope, but human in tone.
- Focused on real data and explainable status.

The dashboard should resemble the supplied Global Operations reference in composition while keeping every count and marker traceable to its source.

## Audience and screen jobs

### Administrator

Screen job: keep users, configuration, integrations, and audit activity under control.

Priority: system health, access management, configuration changes, and auditability.

### Logistics Operator

Screen job: identify which shipment needs action next and resolve the related exception.

Priority: priority actions, delayed shipments, open exceptions, current location, and next operational action.

### Customer

Screen job: understand where a shipment is, when it is expected, and whether anything needs attention.

Priority: status, ETA, route, timeline, delay explanation, and customer-safe exception details.

## Design dials

- **ENERGY:** 2/5. The interface is alert and responsive, never loud.
- **RHYTHM:** 3/5. Use varied composition when it clarifies hierarchy; do not repeat one card grid everywhere.
- **MOTION:** 1/5. Use motion for state change, loading, and direct feedback only. No perpetual decorative animation.

## Theme and surface treatment

Dark navy is the current application default. Existing semantic tokens remain the basis for status meaning.

- Page background: deep navy `#061526`.
- Surfaces: navy `#0B2137` with a visible blue border.
- Elevation: subtle shadow only for floating or interactive surfaces.
- Radius: restrained; use rounded corners to group content, not to decorate every element.
- Keep map controls and data panels readable; avoid decorative glow that competes with alerts.

## Global Operations dashboard decision

The supplied image sets the layout direction: navigation rail, compact header and search, four KPIs, dominant world map, priority actions, and three lower data panels. Values in the image are visual examples and must never be copied into application data.

- The KPI figures and shipment markers come from CargoTrace records under the signed-in user's access scope.
- A marker uses the latest tracking event with coordinates, or the origin location when no event has coordinates. Its popup must state which one it is. Neither is described as a live vehicle position.
- Ports, airports, and warehouses are separate map layers queried from OpenStreetMap within a small visible area. OpenStreetMap coverage is community maintained; a missing marker does not mean a facility does not exist.
- No vessel, flight, or truck telemetry is shown until a licensed AIS, ADS-B, or fleet GPS feed is connected.
- Demo shipments may animate plane, ship, and truck symbols on schematic routes. Every moving marker and detail popup must say it is a simulation. Production shipments remain at their last recorded tracking point or origin fallback until telemetry is connected.
- On external provider failure, keep CargoTrace data visible and show a clear facility-layer error.
- Preserve text labels with status colors, keyboard focus, responsive layout, and map attribution.

## Color tokens

| Token | Value | Use |
|---|---|---|
| `brand.primary` | `#2563EB` | Primary actions, links, selected navigation |
| `brand.secondary` | `#3B82F6` | Supporting blue data series |
| `tracking.accent` | `#F97316` | Tracking path, active movement, important action |
| `status.success` | `#16A34A` | Delivered, resolved, healthy |
| `status.warning` | `#D97706` | Watch, investigating, medium delay |
| `status.danger` | `#DC2626` | Critical delay, failed, high severity |
| `surface.page` | `#061526` | Application background |
| `surface.default` | `#0B2137` | Cards, tables, panels |
| `content.primary` | `#E8F2FB` | Headings and primary values |
| `content.secondary` | `#B6CADB` | Body text and supporting labels |
| `content.muted` | `#8BA6BC` | Metadata and secondary context |
| `border.default` | `#1D3A54` | Dividers, input borders, table rules |

Rules:

- Do not use color as the only carrier of status. Pair it with text, icon, or pattern.
- Use red only for an actionable critical state.
- Use orange for tracking or attention, not as a general decoration.
- Keep charts readable for color-blind users through labels, patterns, or direct values.
- Body text must use `content.primary` or `content.secondary`; muted gray is not body copy.

## Typography

Primary pairing: **Lexend** for headings and **Source Sans 3** for body text and data labels.

- Lexend improves readability for headings and key metrics.
- Source Sans 3 keeps dense operational copy comfortable at normal sizes.
- Use a small number of weights: 400 body, 500 labels, 600 headings, 700 only for high-priority emphasis.
- Use sentence case for navigation and headings. Avoid decorative all-caps labels.
- Numeric values may use tabular figures where supported.
- Monospace is reserved for technical identifiers such as shipment numbers, API keys, or log references.

## Layout system

- Use a consistent application shell with role-specific navigation.
- Maximum content width should remain consistent within a screen family.
- Default page padding: `px-4 sm:px-6 lg:px-8`.
- Inputs use a consistent `h-10` baseline with comfortable touch targets.
- Desktop layouts may use a sidebar, but the content hierarchy must be driven by the screen job.
- Operator screens prioritize the action queue and shipment context. KPI summaries are supporting evidence, not the entire page.
- Tables must keep decision-making columns early and provide horizontal scroll or a responsive alternative on narrow screens.
- Avoid making every section a card. Use lists, tables, timelines, map regions, and plain grouped content where those structures fit the information.

## Role-specific composition

### Administrator Control Center

Use grouped navigation for Users, Carriers, Locations, Configuration, Audit Log, and System Health. Show configuration state and recent administrative actions with clear ownership and timestamps.

### Logistics Operations Dashboard

The primary hierarchy is:

1. Global search and time context.
2. Priority actions requiring attention.
3. Global map and shipment context.
4. Delayed shipment and open exception worklists.
5. Supporting KPI and trend analysis.

Do not default to four equal stat cards followed by an arbitrary chart. Each metric or chart must answer a real operational question.

### Customer Tracking Portal

Use a simpler, calmer composition with shipment status, ETA, route map, timeline, and customer-safe exception explanation. Hide internal priority scores, audit details, and operational notes.

## Data visualization

- Line chart: delay trend or shipment volume over time.
- Horizontal bar chart: carrier or route comparison, sorted by the decision metric.
- Timeline: shipment event history.
- Map: origin, destination, and valid tracking points.
- KPI: only for real values from the database; no invented deltas.
- Every chart title must state the question or measure it answers.
- Provide labels, tooltips, and an accessible data table where a chart alone would hide exact values.
- Do not use a donut or radar chart merely to fill space.

## Components and states

### Buttons

- Primary action uses `brand.primary` and one clear verb.
- Destructive actions require explicit destructive styling and confirmation where appropriate.
- Hover and focus states must be visible without shifting layout.
- Do not add arrows, sparkles, or decorative icons to every button.

### Status indicators

Use a text label plus semantic color and, when useful, a relevant icon. A decorative pulsing dot is not a status indicator.

### Tables

Columns must reflect the decision being made. Actions must perform a real operation. Empty cells remain empty or use an honest placeholder; never fabricate people, shipment numbers, or metrics.

### Empty, loading, and error states

Each state must explain the cause and provide the next useful action. Examples should be marked as placeholder content until real seed data exists.

### Notifications

Notifications must be actionable and non-blocking by default. Do not use flashing or endless animation to attract attention.

## Motion and interaction

- Use short transitions for hover, focus, filter updates, and completed actions.
- Loading indicators are allowed when content is genuinely loading.
- Respect `prefers-reduced-motion`.
- Never use infinite bounce, pulse, float, or shimmer for decoration.
- Map movement and event replay must be user-controlled and pausable.

## Accessibility requirements

- Keyboard navigation must cover navigation, filters, tables, map controls, dialogs, and notifications.
- Focus indicators must remain visible.
- Text and controls need sufficient contrast.
- Status must not depend on color alone.
- Touch targets must be comfortably usable on smaller screens.
- Tables and charts need meaningful labels and accessible alternatives.
- Respect reduced-motion preferences.

## Anti-slop quality gate

Before a UI is considered ready, verify:

- The screen has a named job and a clear primary decision.
- Metrics, activity entries, and table values are real or explicitly marked placeholders.
- No generic bento grid, fake terminal, decorative AI badge, emoji icon, or repeated card template was added without a product reason.
- Every navigation item and interactive control has a real destination or behavior.
- Empty, loading, error, and permission-denied states explain what happened and what to do next.
- The chosen color, type, layout, icon, and motion decisions follow this document.

## Implementation notes

The editorial direction now extends to every role and login through `mega-design.css`: serif display headings, restrained peach accents, flat data surfaces, and dark teal route and priority panels. Banner stays above film and maps remain separate. See `docs/mega-design.md` for implementation and authenticated verification with local MySQL on 12 November 2026.

- Target UI stack: Laravel Blade with Tailwind CSS and vanilla JavaScript where appropriate.
- Use a consistent SVG icon family only after confirming that it fits the product tone; never use emoji as interface icons.
- Use semantic CSS or Tailwind tokens so the future dark theme can be added without rewriting component meaning.
- This document defines direction, not final component markup. Component-level decisions should be recorded here when they become stable.
