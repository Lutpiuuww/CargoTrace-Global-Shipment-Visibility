# CargoTrace Feature Scope

## Requirement Authority

The attached UAS brief, `CargoTrace_UAS_Final_Project_Brief 2.pdf`, is the authority for the mandatory scope. CargoTrace may add a stronger visual direction and optional features, but those additions must not remove, weaken, or reinterpret a mandatory requirement.

The implementation order is **mandatory requirements first**. Standout and stretch work begins only after the mandatory scope is implemented, tested, documented, and demonstrated.

## Mandatory Features

- Authentication and authorization.
- Administrator, Logistics Operator, and Customer roles.
- Shipment lifecycle and status transition validation.
- Shipment, carrier, location, and shipment item management.
- Tracking events and chronological timeline.
- ETA and deterministic delay rules.
- Exception management.
- Dashboard, search, filter, sorting, and pagination.
- Interactive global map.
- At least one external API integration.
- In-app notifications.
- REST API with validation and consistent errors.
- Audit log.
- Automated testing.
- Deployment and English technical documentation.

These mandatory features remain traceable to the brief requirements for shipment lifecycle, tracking timeline and map, ETA/delay rules, exception management, role-based access control, REST API, external API, dashboard, testing, and deployment.

## Standout Features

- Global Operations Map.
- Command Center with priority actions.
- Deterministic risk and priority score.
- SLA and carrier performance analytics.
- Customer tracking portal.
- Synchronized map and timeline replay.
- Operational alerts.

## Stretch Features

- Email notifications.
- CSV or PDF export.
- Bulk shipment import.
- Webhooks.
- Multi-language and refined multi-timezone display.
- Docker and CI/CD.
- Dark mode.

## Out of Scope

- Real port, customs, or carrier integrations.
- Physical GPS device tracking.
- Real payment processing.
- Machine learning delay prediction.
- Complex microservices architecture.

## Priority Rule

Mandatory features must be complete, tested, and documented before Standout Features are expanded. Stretch Features may be dropped if they threaten security, business rules, testing, or deployment readiness.

## Scope Change Rule

Every proposed UI or feature change must be classified before implementation:

1. **Mandatory:** required by the UAS brief; cannot be removed.
2. **Standout:** improves the product after mandatory acceptance criteria are satisfied.
3. **Stretch:** optional and removable if time or stability is limited.
4. **Out of scope:** intentionally excluded by the brief or by project control.

If a design decision conflicts with a mandatory requirement, the requirement wins and the design must adapt.
