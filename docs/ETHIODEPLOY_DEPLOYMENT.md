# EthioDeploy database migration

The application uses Laravel 12's database session driver by default:

- `SESSION_DRIVER=database`
- `SESSION_TABLE=sessions`

Laravel's original users migration creates the session table on a fresh install. The additive migration `2026_12_19_000000_ensure_sessions_table_exists` also creates it if it is missing from an already-migrated database, without replacing an existing table or deleting session records.

No EthioDeploy-specific startup or release configuration is present in this repository. Configure the EthioDeploy **release/pre-deploy migration command** to run once after dependencies and production environment variables are available and before the new application version receives traffic:

```sh
php artisan migrate --force
```

Keep the web process start command separate; do not run migrations once per web worker. `migrate --force` applies pending migrations and does not reset or erase existing tables. Never use `migrate:fresh`, `migrate:refresh`, or `migrate:reset` against production.

`composer.json` includes `migrate --force` in its explicit `composer run setup` helper. Do not configure both that helper and a separate release migration command to run migrations in the same deployment. Normal `composer install` does not invoke the `setup` script.

The application uses MySQL via `DB_CONNECTION=mysql`; keep EthioDeploy's `DB_*` values pointed at the intended production MySQL database. The test suite also checks the repair migration against an isolated in-memory SQLite connection; this does not change the application's database configuration.

Email verification is temporarily disabled by default for preview deployments. Set `EMAIL_VERIFICATION_REQUIRED=false` in EthioDeploy's application environment while this preview is active. To restore verification later, set it to `true`. An explicitly configured EthioDeploy value overrides the code default.
