# Contributing to HTML Optimizer

Thank you for your interest in improving HTML Optimizer for MODX 3.

## Reporting issues

- Use the `bug`, `performance`, or `compatibility` labels.
- Include your MODX version, PHP version, enabled `htmloptimizer_*` settings, and a minimal HTML snippet that reproduces the problem.
- For security issues, please use private vulnerability reporting instead of a public issue.

## Development setup

The project is based on [`modx-pro/ModExtra3`](https://github.com/modx-pro/ModExtra3). Keep its build generator (`_build/build.php`) and namespace bootstrap mechanism intact.

```bash
cd core/components/htmloptimizer
composer install --no-dev
cd ../..
php _build/build.php
```

Production code lives in `core/components/htmloptimizer/src/`; tests live in `tests/` and are excluded from the transport package.

## Pull requests

- Add or update tests for every behavioral change.
- Keep the plugin thin — business logic belongs in `src/`.
- Update `core/components/htmloptimizer/docs/` when settings or behavior change.
- Use clear English commit messages (Conventional Commits preferred).
