# Laravel AI Reports

[![Tests](https://github.com/alidev5490/laralvel_ai_reporting_api/actions/workflows/tests.yml/badge.svg)](https://github.com/alidev5490/laralvel_ai_reporting_api/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%5E8.2-8892BF)](composer.json)
[![Laravel Version](https://img.shields.io/badge/laravel-11%20%7C%2012-ff2d20)](composer.json)

**Natural-language analytics for any Laravel database** — introspect your schema, expose a runtime GraphQL query layer (no Eloquent models), plan reports with pluggable AI drivers, enforce a **locked** protected-data policy, and deliver scheduled CSV/Excel/PDF reports by email.

Built by **Muhammad JABIR** ([Laravel/Vue freelancer on Upwork](https://www.upwork.com/)) as a portfolio-quality open-source package.

![Ask a question report screen](docs/screenshots/01-ask-report.png)

## Features

- **Cross-database schema introspection** (MySQL/MariaDB, PostgreSQL, SQLite, SQL Server) via Laravel's `Schema` API
- **Cached schema map** with inferred `belongs_to` / `has_many` relations and `ai-reports:scan`
- **Runtime GraphQL** (`webonyx/graphql-php`) generated from the schema map — query-builder resolvers, aggregates, date filters, nested batching, depth/complexity/row limits
- **AI report planner** with fake/null/OpenAI/Anthropic/Gemini/Ollama drivers, table keyword ranking, SDL trimming, validation + retries
- **Locked protected-data policy** — passwords, hashes, encrypted payloads, tokens, cards, identity numbers, and sensitive system tables are stripped at scan, blocked at query time, and redacted in output (config/admin rules can only add restrictions)
- **Admin deny-rules API** with audit log (`block_table`, `block_column`, `mask_column`, `row_scope`, `max_rows`, …)
- **Report JSON** + exporters (CSV, Excel, PDF), saved reports with rerun
- **Scheduled email delivery** (`Asia/Karachi` default timezone) with skip-if-empty / only-if-changed, signed download links, unsubscribe + delivery history
- **HTTP API** + optional GraphQL endpoint + Artisan commands + `AiReports` facade

![Architecture](docs/architecture.svg)

## Screenshots

| Ask & chart | Schema explorer | Admin rules |
|---|---|---|
| ![Ask](docs/screenshots/01-ask-report.png) | ![Schema](docs/screenshots/02-schema-explorer.png) | ![Rules](docs/screenshots/03-admin-rules.png) |

| Schedules | Protected data | Scheduled email |
|---|---|---|
| ![Schedules](docs/screenshots/04-schedules.png) | ![Security](docs/screenshots/05-protected-data.png) | ![Email](docs/screenshots/06-scheduled-email.png) |

## Installation

```bash
composer require alidev5490/laravel-ai-reports
php artisan vendor:publish --tag=ai-reports-config
php artisan vendor:publish --tag=ai-reports-migrations
php artisan migrate
php artisan ai-reports:scan
```

## Configuration

Key options live in `config/ai-reports.php`:

- `connection` — read-only DB connection (optional)
- `ai.driver` — `fake`, `openai`, `anthropic`, `gemini`, `ollama`, `null`
- `schema.*` — include/exclude tables, descriptions, relation overrides
- `limits.*` — GraphQL depth/complexity, row limits, query timeout
- `routes.*` — API prefix, middleware (default `auth:sanctum`)
- `protected_data.*` — **additional** blocked tables/columns (never removals)

## Usage

### Artisan

```bash
php artisan ai-reports:scan
php artisan ai-reports:ask "Top ads by city last 30 days" --json
php artisan ai-reports:send-scheduled
```

### HTTP API

```http
POST /api/ai-reports/query
{"question":"Revenue by category this month","format":"json"}

GET  /api/ai-reports/{uuid}
POST /api/ai-reports/{uuid}/rerun
GET  /api/ai-reports/schema
POST /graphql/ai-reports
```

### PHP Facade

```php
use AliDev\AiReports\Facades\AiReports;

$result = AiReports::ask('Active ads in Karachi');
```

## Security model

1. **`ProtectedDataPolicy` (final, locked)** — baseline table/column blocks + output redaction heuristics (bcrypt/argon, Laravel encrypted JSON, JWT-like tokens, Luhn card numbers).
2. **Admin rules (deny-only)** — further block/mask/scope/limit by role. `allow` / `unblock` attempts are rejected and logged.
3. **AI planning** — trimmed SDL only includes permitted tables/columns.

Order of enforcement: **core policy → admin rules → user question**. Strictest wins.

## Scheduling

Create schedules via `POST /api/ai-reports/schedules` (frequency `daily|weekly|monthly`, timezone default `Asia/Karachi`). The package registers `ai-reports:send-scheduled` every minute; due schedules queue `SendScheduledReport`, which reruns stored GraphQL **without** calling AI, reapplies policies, and emails CSV/XLSX/PDF attachments.

## Demo

Static UI demo (fake AI) lives in [`demo/public`](demo/public):

```bash
php -S 127.0.0.1:8080 -t demo/public
```

## Testing

```bash
composer test
composer analyse
composer format
```

The suite uses Orchestra Testbench + Pest (SQLite by default; MySQL/Postgres smoke in CI).

## Roadmap

- [ ] Prism-based unified AI driver adapter
- [ ] Richer GraphQL filter inputs (typed `where` builders)
- [ ] First-party Sanctum policies & dashboard UI package
- [ ] Read-replica connection health checks

## License

MIT © Muhammad JABIR — see [LICENSE](LICENSE).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) and [CHANGELOG.md](CHANGELOG.md).