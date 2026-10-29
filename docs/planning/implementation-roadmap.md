# CargoTrace Implementation Roadmap

The roadmap keeps mandatory work ahead of optional polish. Each phase must meet its acceptance criteria before the next phase expands scope.

## Phase 0 - Project Foundation

- Confirm Laravel 13 and PHP 8.5 environment.
- Confirm `.env.example` and local environment policy.
- Choose MySQL database name and local connection settings.
- Confirm the final planning documents.

Exit criteria: application boots, environment is documented, and the planning baseline is approved.

## Phase 1 - Data and Authentication

Status (29 October 2026): backend implementation and automated tests complete. Local MySQL rollout pending; see [Phase 1–2 report](phase-1-2-report.md).

- Create migrations for users, carriers, locations, shipments, items, events, exceptions, notifications, and audit logs.
- Add enums, model relationships, factories, and realistic global seed data.
- Add authentication and role resolution.
- Add policies and ownership scopes.

Exit criteria: three roles can authenticate and access is covered by tests.

## Phase 2 - Shipment Operations

Status (29 October 2026): backend implementation and automated tests complete. Local MySQL rollout pending; see [Phase 1–2 report](phase-1-2-report.md).

- Implement carrier and location management.
- Implement shipment CRUD and shipment item handling.
- Implement search, filters, sorting, and pagination.
- Implement status transition service.
- Add audit entries for mutations.

Exit criteria: shipment lifecycle and CRUD acceptance criteria pass.

## Phase 3 - Tracking and Risk

Status (29 October 2026): backend/API implementation and automated tests complete. MySQL rollout and visual map remain pending; see [Phase 3 report](phase-3-report.md).

- Implement immutable tracking event creation.
- Implement timeline and latest-location queries.
- Implement ETA and delay severity rules.
- Implement exception lifecycle.
- Add notifications for important changes.

Exit criteria: tracking, ETA, delay, exception, and notification tests pass.

## Phase 4 - REST API and External API

Status (29 October 2026): backend/API contract, Open-Meteo adapter, failure tests, and Postman collection complete. MySQL rollout pending; see [Phase 4 report](phase-4-report.md).

- Implement API resources and endpoint authorization.
- Implement consistent error responses.
- Implement server-side filters and pagination.
- Add one external API through an adapter with timeout and failure handling.
- Create the Postman collection.

Exit criteria: API contract and API acceptance criteria pass.

## Phase 5 - Mandatory Web UI

Status (29 October 2026): mandatory web screens and role-aware interactions implemented; automated checks pass. See [Phase 5 report](phase-5-report.md) for QA limits and remaining visual walkthrough.

- Build role-aware navigation.
- Build shipment list and detail screens.
- Build timeline, map, ETA, exception, and notification views.
- Build the operational dashboard using real database data.
- Apply `DESIGN.md`, accessibility rules, and anti-slop checks.

Exit criteria: all mandatory user journeys work for all three roles.

## Phase 6 - Quality and Deployment

- Complete feature and authorization tests.
- Run security review and responsive checks.
- Prepare English README and technical documentation.
- Deploy the mandatory application.
- Perform final QA using the demo scenario.

Exit criteria: the deployed application is demonstrable and all P0 acceptance criteria have evidence.

## Phase 7 - Standout Features

Only after Phase 6 is accepted:

- Global Operations Map enhancements.
- Priority score and command center.
- SLA and carrier analytics.
- Customer tracking portal refinement.
- Event replay.

## Phase 8 - Stretch Features

Consider only if time and stability allow:

- Email notification.
- CSV or PDF export.
- Bulk import.
- Webhooks.
- Docker or CI/CD.
- Dark mode and advanced localization.

## Milestone Evidence Rule

Each phase should leave evidence:

- Completed requirement IDs.
- Relevant migrations or configuration.
- Automated test results.
- Screenshot or API response evidence.
- Updated documentation.
- A focused commit prepared by the student when Git work begins.
