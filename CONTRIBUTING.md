# Contributing

Thank you for helping improve **Laravel AI Reports**.

## Development setup

```bash
composer install
composer test
```

## Guidelines

- Follow PSR-12 via `vendor/bin/pint`.
- Add or update Pest tests for every behavior change.
- **Never weaken** the locked `ProtectedDataPolicy` — admin/config rules may only add restrictions.
- Keep AI drivers opt-in; the `fake` driver must remain usable without API keys.

## Pull requests

1. Fork and create a feature branch.
2. Ensure `composer test`, `composer analyse`, and `composer format` pass.
3. Describe security impact when touching schema scanning, GraphQL guards, or output filtering.

## Security reports

Please report sensitive-data bypass issues privately to the maintainer rather than opening a public issue.