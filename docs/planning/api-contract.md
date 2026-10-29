# CargoTrace API Contract

This document defines the planning contract for the REST API. The implementation must preserve the mandatory scope from the UAS brief and the authorization rules in `role-permission-matrix.md`.

## API Conventions

- Base path: `/api`
- Format: JSON request and response.
- Authentication: session authentication for web flows and Laravel Sanctum tokens for API clients.
- Content type: `application/json`.
- Dates: ISO 8601 strings; backend storage remains UTC.
- IDs: numeric database IDs in internal resources; shipment number is the customer-facing identifier.
- Pagination: server-side, default 20 records, maximum 100.
- Sorting: only allow documented sortable fields; never pass raw client input into an `ORDER BY` clause.

## Standard Response Shapes

### Success

```json
{
  "data": {},
  "meta": {}
}
```

### Collection

```json
{
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 0,
    "last_page": 1
  },
  "links": {
    "first": null,
    "last": null,
    "prev": null,
    "next": null
  }
}
```

### Validation or business error

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field": ["Explanation of the problem."]
  },
  "code": "VALIDATION_ERROR"
}
```

### General error

```json
{
  "message": "The requested resource could not be processed.",
  "code": "RESOURCE_ERROR"
}
```

Production responses must not include stack traces, SQL, secrets, or internal file paths.

## Authentication Endpoints

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| POST | `/login` | Public | Authenticate a stateful web client or issue a Sanctum API token |
| POST | `/logout` | Authenticated | Revoke session or token |
| GET | `/user` | Authenticated | Return current user profile and role |

`POST /api/login` accepts `email` and `password`. Include `token_name` to receive a one-time Sanctum bearer token in the response; omit it for a stateful session login. Stateful clients first request `/sanctum/csrf-cookie` and send the returned cookies and `X-XSRF-TOKEN` header. Tokens expire after 43,200 minutes by default (`SANCTUM_EXPIRATION`) and logout revokes the current token or session.

## Shipment Endpoints

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| GET | `/shipments` | Admin, Operator, Customer-owned | List with filters and pagination |
| POST | `/shipments` | Admin, Operator | Create shipment and optional items |
| GET | `/shipments/{shipment}` | Authorized scope | Read shipment detail |
| PATCH | `/shipments/{shipment}` | Admin, Operator | Update editable shipment fields |
| DELETE | `/shipments/{shipment}` | Administrator only | Soft archive; preserve related history |
| GET | `/shipments/{shipment}/tracking` | Authorized scope | Read chronological tracking events |
| GET | `/shipments/{shipment}/map` | Authorized scope | Origin, destination, ordered coordinate points, latest position |
| POST | `/shipments/{shipment}/tracking` | Admin, Operator | Add immutable tracking event |
| POST | `/shipments/{shipment}/status` | Admin, Operator | Apply a validated status transition |
| GET | `/shipments/{shipment}/exceptions` | Authorized scope | Read relevant exceptions |
| POST | `/shipments/{shipment}/exceptions` | Admin, Operator | Create exception |
| GET | `/shipments/{shipment}/weather` | Authorized scope | Current weather at latest valid shipment position; `503` on upstream failure |

## Shipment Filters

Allowed query parameters for `GET /shipments`:

- `shipment_number`
- `status`
- `carrier_id`
- `origin_location_id`
- `destination_location_id`
- `is_delayed`
- `from_date`
- `to_date`
- `sort`
- `direction`
- `per_page`
- `page`

Customer queries are automatically restricted to owned shipments. Client filters must never widen that scope.

## Tracking Event Contract

### Request

```json
{
  "event_type": "IN_TRANSIT",
  "occurred_at": "2026-10-28T08:30:00Z",
  "location_id": 12,
  "latitude": -6.2088,
  "longitude": 106.8456,
  "description": "Shipment departed from the latest checkpoint."
}
```

Rules:

- `event_type`, `occurred_at`, and a valid location or coordinate pair are required.
- The actor is taken from the authenticated user, never from request input.
- Existing events are not updated through this endpoint.
- The service validates event order and shipment relationship.

## Status Transition Contract

### Request

```json
{
  "status": "IN_TRANSIT",
  "occurred_at": "2026-10-28T08:30:00Z",
  "note": "Shipment departed from origin."
}
```

The service rejects an illegal transition with `422` and code `INVALID_STATUS_TRANSITION`.

## Exception Endpoints

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| PATCH | `/exceptions/{exception}` | Admin, Operator | Update status, severity, description, or resolution |
| GET | `/exceptions` | Admin, Operator | Operational exception worklist |
| GET | `/exceptions/{exception}` | Authorized scope | Read exception detail |

Allowed exception statuses: `OPEN`, `INVESTIGATING`, `RESOLVED`.

Allowed exception types: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`.

## Supporting Resources

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| GET/POST | `/carriers` | All active roles read; Admin write | List or create carriers |
| GET/PATCH/DELETE | `/carriers/{carrier}` | All active roles read; Admin write | Read, update, or deactivate carrier |
| GET/POST | `/locations` | All active roles read; Admin write | List or create locations |
| GET/PATCH/DELETE | `/locations/{location}` | All active roles read; Admin write | Read, update, or deactivate location |
| GET | `/notifications` | Recipient only | List current user's notifications |
| PATCH | `/notifications/{notification}/read` | Recipient only | Mark notification read |
| GET | `/delay-settings` | Admin, Operator | Read delay thresholds |
| PUT | `/delay-settings` | Administrator | Update and audit thresholds |

Dashboard and audit-log read endpoints are planned for later phases and are not part of the Phase 4 implementation.

## External Weather API

The server calls Open-Meteo Forecast API for `current` temperature, precipitation, wind speed, and weather code. It uses the latest tracking coordinates, falling back to the origin when no valid point exists. The adapter uses a 2-second connection timeout and a 4-second total timeout. Failed HTTP responses, timeouts, and incomplete payloads return the same safe `503 EXTERNAL_API_UNAVAILABLE` response. Third-party content is never passed through directly. Requests are limited to 30 per minute per client. Weather is contextual information and does not alter shipment ETA or status.

## HTTP Status Mapping

| Status | Meaning |
|---:|---|
| `200` | Successful read or update |
| `201` | Resource created |
| `204` | Successful operation with no response body |
| `401` | Missing or invalid authentication |
| `403` | Authenticated but forbidden |
| `404` | Resource not found or intentionally undisclosed by ownership policy |
| `409` | Duplicate or conflicting state |
| `422` | Validation or business rule failure |
| `429` | Rate limit exceeded |
| `503` | External weather provider unavailable or invalid response |
| `500` | Unexpected server error with safe public message |

## Security Requirements

- Apply authentication and policy checks to every protected endpoint.
- Use ownership scopes for all Customer shipment queries.
- Rate-limit login, public tracking, and sensitive mutations.
- Validate and whitelist filter and sort values.
- Derive `created_by` and `actor_id` from the authenticated user. Only authorized Admin/Operator shipment writes may choose an active Customer through validated `customer_id`; customers cannot assign ownership or elevate roles.
- Mask sensitive fields in resources and logs.

## API Acceptance Criteria

- Every mandatory resource has a documented endpoint, request shape, response resource, authorization rule, and error behavior.
- Postman collection can exercise the happy path and authorization failures.
- Feature tests cover `401`, `403`, `404`, `409`, and `422` cases where relevant.
- Customer responses never contain another customer's shipment data.
- An invalid status transition never changes the shipment or creates a partial tracking event.
