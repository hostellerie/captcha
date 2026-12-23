# Changelog

## 3.6.0 — development qualification

- Replace the historical JavaScript slider with an accessible, server-validated local question and preserve the passive-mode setting.
- Introduce expiring one-use form tokens and rate limits; remove installation and upgrade telemetry.
- Restrict plugin log administration to the plugin log with native CSRF protection.
- Set the Geeklog 2.2.2 and PHP 5.6.40 baselines. Preserve sites' 3.5.5 settings and staged multisite updates.
- Ship self-contained English and French language/configuration help, deterministic ZIP build and PHP compatibility checks.
- Correct Forum 2.9.6 inline template markup and reuse the same rendered challenge when an integration dispatches the same template hook twice.
- Cover expiration, request limits and render deduplication in the PHP contract tests.
