# Application architecture

```mermaid
flowchart TD
    Browser[Blade shell and vanilla JavaScript] --> Web[Web session routes]
    Browser --> API[REST API routes]
    Client[API client / Postman] --> API
    Web --> Access[Authentication and active-user middleware]
    API --> Access
    Access --> Rules[Policies, role middleware and validation]
    Rules --> Controllers[HTTP controllers]
    Controllers --> Services[Shipment, status, tracking, exception and master-data services]
    Controllers --> Queries[Workspace and list queries]
    Services --> ORM[Eloquent models]
    Queries --> ORM
    ORM --> DB[(MySQL)]
    Services --> Audit[Audit and notification records]
    Audit --> DB
    Controllers --> Adapters[Weather and facilities adapters]
    Adapters --> External[Open-Meteo / OpenStreetMap Overpass]
    Browser --> Tiles[Leaflet / map tile providers]
```

Mutations that span domain records, events, audit entries and notifications use database transactions. Customer queries and policies enforce shipment ownership. The backend, not visible navigation, controls permissions. Shipment status follows CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED; delivered is terminal.

UI sources: `cargotrace.js` provides request/forms/navigation helpers; `operations.js` supplies role dashboards and Leaflet; `global-ux.js` handles history, shared interaction states and accessibility enhancements; `experience.js` manages media and entry; `globe-scene.js` owns WebGL resources and disposal. `node tools/build-styles.cjs` produces the CSS served by Blade.

## ERD

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : owns
    USERS ||--o{ TRACKING_EVENTS : creates
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ AUDIT_LOGS : performs
    CARRIERS ||--o{ SHIPMENTS : carries
    LOCATIONS ||--o{ SHIPMENTS : origin_or_destination
    LOCATIONS ||--o{ TRACKING_EVENTS : locates
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : contains
    SHIPMENTS ||--o{ TRACKING_EVENTS : records
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : encounters
    SHIPMENTS ||--o{ NOTIFICATIONS : concerns
```

For keys, types and constraints see [data dictionary](data-dictionary.md). For current implementation evidence and boundaries see [release notes](global-release.md).
