# CargoTrace Database Plan

## Database Decision

CargoTrace uses **MySQL 8.0 or newer** for local development, testing, and deployment. It satisfies the UAS brief, works naturally with Laravel Eloquent, and supports the relational constraints and indexes required by shipment visibility.

## Local Development Defaults

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

The password remains local and must not be committed. `.env.example` contains placeholders only.

## MySQL Conventions

- Storage engine: InnoDB.
- Character set: `utf8mb4`.
- Collation: `utf8mb4_unicode_ci` unless deployment requires another compatible collation.
- Timestamps: stored in UTC.
- Foreign keys: enabled for required relationships.
- Monetary values: fixed decimal fields, never floating point.
- Coordinates: decimal fields with documented precision and range validation.
- JSON: reserved for audit snapshots or provider payloads, not core relational data.

## Migration Principles

- Create tables in dependency order.
- Add unique constraints for shipment numbers, carrier codes, and user emails.
- Add indexes for ownership, status, dates, timeline ordering, and unread notifications.
- Define nullable behavior explicitly for optional relationships such as `resolved_by`.
- Preserve historical tracking and audit records.
- Prefer deactivation over destructive deletion for referenced entities.
- Keep migrations reversible where practical.

## Environment Separation

| Environment | Database | Data policy |
|---|---|---|
| Local | MySQL `cargotrace` | Synthetic seed data and developer accounts |
| Test | Dedicated test database | Rebuilt per test suite; no production data |
| Staging | Separate hosted MySQL | Synthetic or sanitized demonstration data |
| Production/demo | Hosted MySQL | Approved application or documented demo data |

## Database Acceptance Criteria

- Laravel connects to MySQL using documented environment values.
- `php artisan migrate` creates required tables with foreign keys and indexes.
- `php artisan db:seed` creates the documented synthetic scenario without duplicate-key failures.
- A fresh database can be rebuilt from migrations and seeders.
- Tests do not depend on a developer's personal database or credentials.
