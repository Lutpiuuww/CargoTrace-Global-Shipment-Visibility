# CargoTrace Data Model Baseline

This is the planning baseline for the relational model. It is derived from the mandatory shipment visibility, tracking, exception, authorization, notification, and audit requirements.

## Core Entities

### users

Stores administrators, logistics operators, and customers.

Key fields: `id`, `name`, `email`, `password`, `role`, `is_active`, timestamps.

Constraints:

- `email` is unique.
- `role` is restricted to `ADMINISTRATOR`, `LOGISTICS_OPERATOR`, or `CUSTOMER`.
- Passwords are stored hashed and never returned by API resources.

### carriers

Stores carrier identity and operational contact information.

Key fields: `id`, `name`, `code`, `contact_email`, `is_active`, timestamps.

Constraint: `code` is unique.

### locations

Stores reusable origin, destination, and tracking locations.

Key fields: `id`, `name`, `city`, `country`, `country_code`, `latitude`, `longitude`, `timezone`, timestamps.

Constraints:

- Coordinates must be within valid latitude and longitude ranges.
- `country_code` uses a consistent documented format.
- Location names and country data must be suitable for global seed data.

### shipments

Stores the current operational state of a shipment.

Key fields: `id`, `shipment_number`, `customer_id`, `carrier_id`, `origin_location_id`, `destination_location_id`, `cargo_type`, `weight`, `volume`, `expected_departure_at`, `expected_arrival_at`, `eta_at`, `status`, timestamps.

Constraints:

- `shipment_number` is unique.
- Customer, carrier, origin, and destination relationships are required where the workflow requires them.
- `status` is restricted to the approved lifecycle values.
- `eta_at` and expected dates must be validated for coherent ordering.

### shipment_items

Stores cargo lines belonging to a shipment.

Key fields: `id`, `shipment_id`, `description`, `quantity`, `unit`, `declared_value`, `sku`, timestamps.

### tracking_events

Stores immutable movement and status history.

Key fields: `id`, `shipment_id`, `created_by`, `event_type`, `occurred_at`, `location_id`, `latitude`, `longitude`, `description`, `is_exception`, timestamps.

Constraints:

- Existing events are never silently overwritten.
- `occurred_at` is required and is used for chronological ordering.
- `created_by` points to the user who created the event.

### shipment_exceptions

Stores operational problems and their resolution lifecycle.

Key fields: `id`, `shipment_id`, `created_by`, `resolved_by`, `type`, `severity`, `status`, `description`, `detected_at`, `resolved_at`, timestamps.

Constraints:

- `type`, `severity`, and `status` use documented allowed values.
- `resolved_at` is required when status is `RESOLVED` and absent while active.

### notifications

Stores in-app notifications for users.

Key fields: `id`, `user_id`, `shipment_id`, `type`, `title`, `message`, `read_at`, timestamps.

### audit_logs

Stores important system and operational changes.

Key fields: `id`, `actor_id`, `action`, `auditable_type`, `auditable_id`, `before_data`, `after_data`, `ip_address`, `created_at`.

Audit data must not expose passwords, API keys, or other secrets.

## Relationships

- One customer has many shipments.
- One carrier has many shipments.
- One location may be the origin or destination of many shipments.
- One shipment has many shipment items.
- One shipment has many tracking events.
- One shipment has many exceptions.
- One user can create many tracking events.
- One user can create or resolve many exceptions.
- One user receives many notifications.
- One user creates many audit log entries.

## Index Plan

Initial indexes should support the required list screen and ownership checks:

- `shipments.shipment_number` unique index.
- `shipments.customer_id` index.
- `shipments.carrier_id` index.
- `shipments.status` index.
- `shipments.expected_arrival_at` index.
- `tracking_events.shipment_id, occurred_at` composite index.
- `shipment_exceptions.shipment_id, status` composite index.
- `notifications.user_id, read_at` composite index.
- `audit_logs.auditable_type, auditable_id` composite index.

## Mermaid ERD

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : owns
    USERS ||--o{ TRACKING_EVENTS : creates
    USERS ||--o{ SHIPMENT_EXCEPTIONS : creates
    USERS ||--o{ SHIPMENT_EXCEPTIONS : resolves
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ AUDIT_LOGS : acts
    CARRIERS ||--o{ SHIPMENTS : carries
    LOCATIONS ||--o{ SHIPMENTS : origin
    LOCATIONS ||--o{ SHIPMENTS : destination
    LOCATIONS ||--o{ TRACKING_EVENTS : locates
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : contains
    SHIPMENTS ||--o{ TRACKING_EVENTS : records
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : has
    SHIPMENTS ||--o{ NOTIFICATIONS : concerns

    USERS {
        bigint id PK
        string name
        string email UK
        string role
        boolean is_active
    }
    CARRIERS {
        bigint id PK
        string name
        string code UK
        boolean is_active
    }
    LOCATIONS {
        bigint id PK
        string name
        string city
        string country
        decimal latitude
        decimal longitude
        string timezone
    }
    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string status
        datetime expected_arrival_at
        datetime eta_at
    }
    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string description
        integer quantity
    }
    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint created_by FK
        bigint location_id FK
        string event_type
        datetime occurred_at
    }
    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        bigint created_by FK
        bigint resolved_by FK
        string type
        string severity
        string status
    }
    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string type
        datetime read_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        string auditable_type
        bigint auditable_id
        string action
    }
```

## Locked Baseline Decisions

1. Shipment status and exception values use PHP backed enums with database strings and validation. This keeps business rules explicit without coupling the schema to a database-specific enum implementation.
2. MVP uses deactivation through `is_active` for users, carriers, and locations. Hard deletion is not exposed where historical records depend on the entity.
3. A tracking event may reference a reusable `location_id` and store latitude/longitude snapshots. The snapshot preserves the event location even if the reusable location record changes later.
4. Customers can see status, ETA, route, valid tracking timeline data, customer-safe exception information, and relevant notifications. Internal priority scores, audit details, private notes, and configuration remain hidden.
5. Backend timestamps are stored in UTC. Locations retain an IANA timezone identifier, and the UI may display local time alongside UTC when it improves clarity.

## Remaining Decision

The exact list of customer-safe exception fields can be finalized during the API resource design. The default is to expose type, severity, public description, detected time, and current status while excluding internal investigation notes.
