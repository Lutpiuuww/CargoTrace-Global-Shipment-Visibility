# CargoTrace P0 Acceptance Criteria

This document defines when mandatory work is considered complete. A feature is not complete because its page exists; the behavior, authorization, validation, error state, and test evidence must also be present.

## Authentication and Authorization

| ID | Acceptance criteria |
|---|---|
| AC-AUTH-01 | Valid credentials authenticate the user and establish a session or API token. |
| AC-AUTH-02 | Invalid credentials return a safe error without revealing whether an account exists. |
| AC-AUTH-03 | Unauthenticated access to a protected page or endpoint returns the expected login redirect or `401`. |
| AC-AUTH-04 | Administrator, Operator, and Customer permissions are enforced on the server. |
| AC-AUTH-05 | A Customer cannot read or infer another customer's shipment through URL, filter, pagination, or API input. |
| AC-AUTH-06 | Every forbidden action is covered by an automated authorization test. |

## Shipment Management

| ID | Acceptance criteria |
|---|---|
| AC-SHIP-01 | An authorized Operator can create a shipment with valid required data. |
| AC-SHIP-02 | Invalid required fields return validation errors and do not create partial records. |
| AC-SHIP-03 | Shipment number is unique and duplicate input is rejected clearly. |
| AC-SHIP-04 | Authorized users can view shipment details within their access scope. |
| AC-SHIP-05 | Shipment list supports documented search, filters, sorting, and server-side pagination. |
| AC-SHIP-06 | Shipment updates preserve required relationships and create an audit entry. |

## Shipment Lifecycle

| ID | Acceptance criteria |
|---|---|
| AC-LIFE-01 | The system accepts only documented status transitions. |
| AC-LIFE-02 | An illegal transition returns `422` with `INVALID_STATUS_TRANSITION`. |
| AC-LIFE-03 | A failed transition changes neither the shipment nor related history. |
| AC-LIFE-04 | A valid transition updates current status, records history, and creates an audit entry. |
| AC-LIFE-05 | A terminal `DELIVERED` shipment cannot continue through the normal lifecycle. |

## Tracking and Map

| ID | Acceptance criteria |
|---|---|
| AC-TRACK-01 | An authorized Operator can add an event with valid type, time, actor, and location data. |
| AC-TRACK-02 | Tracking events remain historical and appear in chronological order. |
| AC-TRACK-03 | The latest valid event determines the current map position. |
| AC-TRACK-04 | The map displays origin, destination, and available tracking points. |
| AC-TRACK-05 | Customers see the timeline and map only for owned shipments. |
| AC-TRACK-06 | Invalid coordinates, missing relationships, or invalid event times are rejected. |

## ETA, Delay, and Exception

| ID | Acceptance criteria |
|---|---|
| AC-RISK-01 | ETA and expected arrival are displayed using the documented time policy. |
| AC-RISK-02 | A shipment past expected arrival is marked delayed. |
| AC-RISK-03 | Delay severity follows the configured LOW, MEDIUM, and HIGH thresholds. |
| AC-RISK-04 | Threshold changes are restricted to Administrator and recorded in audit log. |
| AC-EXC-01 | An authorized Operator can create an exception with valid type, severity, and description. |
| AC-EXC-02 | Exception status follows `OPEN -> INVESTIGATING -> RESOLVED`. |
| AC-EXC-03 | Resolution requires a resolved timestamp and actor. |
| AC-EXC-04 | Customers see only customer-safe exception information. |
| AC-EXC-05 | Delay or exception changes produce the configured in-app notification. |

## Dashboard and Notifications

| ID | Acceptance criteria |
|---|---|
| AC-DASH-01 | Dashboard KPI values come from current database data. |
| AC-DASH-02 | Delayed shipment and open exception worklists link to actionable detail. |
| AC-DASH-03 | Dashboard filters update results without exposing records outside the user's scope. |
| AC-NOTIF-01 | Notifications belong to a recipient and cannot be read by another user. |
| AC-NOTIF-02 | A user can mark a notification as read. |
| AC-NOTIF-03 | Empty, loading, and error states explain the condition and next action. |

## REST API and External API

| ID | Acceptance criteria |
|---|---|
| AC-API-01 | Mandatory API resources return documented JSON shapes and status codes. |
| AC-API-02 | Validation errors return `422` with a consistent error envelope. |
| AC-API-03 | Authentication and authorization failures return safe `401` or `403` responses. |
| AC-API-04 | API filters, sorting, and pagination are server-side and allowlisted. |
| AC-API-05 | External API timeout, HTTP failure, and empty response are handled without leaking secrets. |
| AC-API-06 | A Postman collection covers happy paths and permission failures. |

## Audit, Testing, and Documentation

| ID | Acceptance criteria |
|---|---|
| AC-AUDIT-01 | Important mutations record actor, action, entity, timestamp, and safe context. |
| AC-TEST-01 | Automated tests cover authentication, authorization, lifecycle, tracking, ETA, exceptions, and API errors. |
| AC-DOC-01 | English README explains setup, environment, test commands, demo accounts, API, and limitations. |
| AC-DOC-02 | Synthetic seed data is consistent, realistic, and documented. |
| AC-DEPLOY-01 | The application can be deployed and demonstrated using the documented setup. |
