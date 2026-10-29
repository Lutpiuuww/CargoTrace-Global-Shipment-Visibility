# CargoTrace Architecture Plan

## Architecture Goal

Build a maintainable Laravel monolith that keeps business rules explicit, supports the mandatory REST API, and can grow into standout operations features without premature microservices complexity.

## Application Flow

```text
Browser / API Client
        |
Routes
        |
Authentication + Role Middleware
        |
Controllers
        |
Form Requests + Policies
        |
Application Services
        |
Models / Eloquent + Database
        |
External API Adapters / Notifications / Audit Log
```

## Main Modules

### Authentication and Access

- Laravel authentication.
- Role middleware and policies.
- Form Request validation.
- Customer ownership scopes.
- Consistent `401`, `403`, `404`, and `422` responses.

### Shipment Operations

- Shipment CRUD and search.
- Status transition service.
- Shipment item management.
- Carrier and location management.

### Tracking

- Immutable tracking event creation.
- Chronological timeline query.
- Latest valid location query.
- Map data resource.

### ETA, Delay, and Exceptions

- ETA calculation service.
- Configurable delay thresholds.
- Deterministic priority score.
- Exception lifecycle service.

### Dashboard and Analytics

- KPI query services.
- Delayed shipment and open exception worklists.
- Carrier and SLA analytics.
- Server-side filtering and pagination.

### Integrations

- Laravel HTTP Client behind dedicated adapters.
- Timeout and error handling.
- Environment-based API credentials.
- No secrets in source control.

### Notifications and Audit

- In-app notifications for the mandatory scope.
- Email as a later enhancement.
- Audit log service for important mutations.

## Proposed Laravel Organization

```text
app/
  Enums/
  Http/
    Controllers/
      Api/
      Web/
    Requests/
    Resources/
  Models/
  Policies/
  Services/
    Shipment/
    Tracking/
    Eta/
    Exception/
    Dashboard/
    Integration/
    Notification/
    Audit/
  Support/
routes/
  web.php
  api.php
database/
  factories/
  seeders/
  migrations/
resources/
  views/
  js/
  css/
docs/
  planning/
```

## Service Responsibilities

| Service | Responsibility |
|---|---|
| `ShipmentService` | Create, update, search, and coordinate shipment operations |
| `ShipmentStatusService` | Validate and apply status transitions |
| `TrackingService` | Create immutable events and calculate latest location |
| `EtaService` | Calculate ETA, delay state, and severity |
| `ExceptionService` | Create, investigate, resolve, and expose safe exception data |
| `DashboardQueryService` | Produce KPI, worklist, and analytics queries |
| `MapDataService` | Build map markers and route data |
| `ExternalApiService` | Coordinate external API adapters and failures |
| `NotificationService` | Create and deliver in-app notifications |
| `AuditLogService` | Record auditable mutations without secrets |

## API Principles

- JSON request and response format.
- Form Requests for input validation.
- API Resources for response shaping and field visibility.
- Policies for authorization.
- Server-side filtering, sorting, and pagination.
- Consistent error envelope.
- No stack traces or sensitive fields in production responses.
- Customer resources use ownership scopes by default.

## External API Adapter Rule

External services must be wrapped behind an adapter or dedicated service. Controllers must not call a third-party endpoint directly. The adapter handles timeout, HTTP error, empty response, normalization, and logging without exposing secrets.

## Transaction Boundaries

Use database transactions for operations that update multiple related records:

- Shipment status transition plus tracking event and audit log.
- Exception creation or resolution plus notification and audit log.
- Shipment creation with items and initial event.

## Security Baseline

- Hashed passwords.
- CSRF protection for web forms.
- Authentication middleware.
- Policies and ownership scopes.
- Mass-assignment protection.
- Bound queries through Eloquent or the query builder.
- Secrets only in environment configuration.
- Rate limiting for login, public tracking, and sensitive API endpoints.

## Deployment Boundary

The first deployment is a single Laravel application with MySQL and a configured external API. Docker, queues, Redis, and CI/CD remain optional until the mandatory application is stable and tested.

## Architecture Acceptance Criteria

- Controllers do not contain the core shipment, ETA, or exception business rules.
- All mandatory API resources have validation, authorization, and consistent errors.
- Multi-record mutations use transactions.
- Customer data access is ownership-scoped.
- External API failures do not crash the request or expose credentials.
- The architecture can support the standout dashboard and map without rewriting the domain model.
