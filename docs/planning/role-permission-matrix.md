# CargoTrace Role-Permission Matrix

This matrix is the planning baseline for server-side authorization. The frontend may hide actions for usability, but every permission must also be enforced by backend policies, middleware, or endpoint authorization.

## Role Summary

| Role | Primary responsibility | Access scope |
|---|---|---|
| Administrator | Manage system configuration, users, and oversight | All system data and configuration actions |
| Logistics Operator | Manage shipment operations and exceptions | Operational shipment data |
| Customer | Track owned shipments | Read-only access to owned shipment information |

## Permission Matrix

Legend: `C` create, `R` read, `U` update, `D` delete/archive, `-` no access.

| Resource / Action | Administrator | Logistics Operator | Customer |
|---|:---:|:---:|:---:|
| Own profile | R/U | R/U | R/U |
| User accounts | C/R/U/D | - | - |
| Role assignment | C/R/U/D | - | - |
| Carriers | C/R/U/D | R | R |
| Locations | C/R/U/D | R | R |
| All shipments | C/R/U/D | C/R/U | - |
| Owned shipments | R | R/U | R |
| Shipment status transition | U | U | - |
| Shipment items | C/R/U/D | C/R/U | R for owned shipment |
| Tracking events | R | C/R | R for owned shipment |
| Shipment exceptions | R | C/R/U | R for owned shipment |
| Exception resolution | U | U | - |
| ETA and delay configuration | C/R/U/D | R | - |
| Calculated ETA and delay status | R | R | R for owned shipment |
| Operational dashboard | R | R | - |
| Customer shipment summary | R | R | R for owned shipment |
| Notifications | R | C/R/U | R for recipient |
| Audit logs | R | - | - |
| External API configuration | C/R/U/D | - | - |
| API tokens / integration credentials | C/R/U/D | - | - |

## Authorization Rules

1. Every route, page, and API endpoint must perform server-side authorization.
2. Customer ownership checks must be applied to every shipment, tracking, exception, notification, and timeline query.
3. A customer must never infer or access another customer's shipment through an identifier, filter, pagination, or API response.
4. Operators may perform operational actions but may not change role assignments, security configuration, or integration secrets.
5. Administrators may view all shipment data, but sensitive secrets must be masked in normal UI and audit output.
6. Delete actions should prefer archive or soft-delete behavior where historical traceability is required.
7. Authorization failures use consistent responses: `401` when unauthenticated and `403` when authenticated but forbidden.
8. Every permission-sensitive mutation must record actor, action, target entity, timestamp, and relevant before/after context in the audit log.

## API Authorization Expectations

| API area | Administrator | Logistics Operator | Customer |
|---|---|---|---|
| Authentication | Own account and session | Own account and session | Own account and session |
| Shipment collection | Full scope | Operational scope | Owned records only |
| Tracking endpoints | Full read | Create and read operational events | Owned records read only |
| Exception endpoints | Full read and oversight | Create, update, resolve | Owned records read only |
| User and configuration endpoints | Allowed | Forbidden | Forbidden |
| Audit endpoints | Read | Forbidden | Forbidden |

## Acceptance Criteria

- A user without authentication cannot access protected pages or endpoints.
- A Customer request for another customer's shipment returns `404` or an equivalent non-disclosing response according to the API policy.
- A Logistics Operator cannot mutate users, roles, audit logs, or integration credentials.
- An Administrator can manage the required configuration and oversight resources.
- Every forbidden action is covered by an automated authorization test.
