# KFZ on the shared VPS

Small-footprint deployment for a 1 vCPU / 4 GB VPS that already runs the shared
infra stack (`caddy`, `postgres:16-alpine`, `redis:7-alpine`) on the external
Docker network `edge`. This directory contains everything specific to that
setup; `docker/production` (Traefik/MinIO stack) is untouched and reused only
for its Dockerfiles.

| File | Purpose |
| --- | --- |
| `compose.yml` | Compose project `kfz` |
| `env.example` | All variables (copy to `deploy/vps/.env`, never commit) |
| `site.caddy.example` | Caddy site, copy to `/etc/caddy/sites/kfz.caddy` |
| `php/zz-kfz.ini`, `php/zz-kfz-fpm.conf` | Lower PHP/FPM memory settings |

## Routing

* `https://kfz.82-29-179-157.sslip.io/` → `kfz-web:3000` (staff app, customer portal, booking pages)
* `…/api/*`, `…/sanctum/*`, `…/up` → `kfz-api:8080`
* `https://admin-kfz.82-29-179-157.sslip.io/` → `kfz-admin:3001`

The admin app has no `basePath` support, so it got its own host instead of a
path (no code changes required). The admin app is still a stub; there is no
platform-admin login in the API yet.

## Services and memory

| Service | Image | mem_limit | Networks / alias |
| --- | --- | --- | --- |
| `kfz-api` | `docker/production/api` (nginx + php-fpm, FPM `ondemand`, max 4 children) | 320m | edge, internal |
| `kfz-worker` | same image, `queue:work redis` | 128m | edge, internal |
| `kfz-scheduler` | same image, `schedule:work` (owner DB role) | 192m | edge, internal |
| `kfz-web` | `docker/production/web` (Next.js standalone) | 192m | edge |
| `kfz-admin` | `docker/production/admin` | 96m | edge |
| `kfz-gotenberg` | `gotenberg/gotenberg:8` (LibreOffice routes off) | 512m | internal only |
| **Total** | | **1440m** | |
| `kfz-ops` (profile `ops`, one-off) | api image, owner DB role | 384m | edge, internal |

Service names double as DNS names on `edge`, all prefixed `kfz-`.
A plain `queue:work` worker is used instead of Horizon (Horizon's master +
supervisor processes cost ~100 MB more for no benefit at this size).

**Gotenberg is required.** Finalizing a quote/invoice renders the PDF
synchronously through Gotenberg (no fallback), as do the vehicle intake
protocol and employee badges. It runs with 384m, is not exposed on `edge`, and
restarts Chromium every 20 conversions to keep memory flat. The demo seeder does
*not* need it (it stores placeholder PDFs unless `KFZ_DEMO_RENDER_PDFS=true`).

### Redis

Every key is prefixed `kfz_` (`REDIS_PREFIX=kfz_`, cache additionally
`cache_`), matching the ACL `~kfz_*`. The ACL user needs at least
`+@read +@write +@list +@hash +@set +@sortedset +@string +@keyspace +@scripting +@connection +ping`
(queues use Lua scripts, so `+@scripting`/`EVAL`/`EVALSHA` are mandatory).

### Uploads

Documents, inspection media and the invoice archive are stored on the local
volume `kfz_storage` (`storage/app` in the containers). The disk used for
uploads is `config('filesystems.uploads_disk')` (`UPLOADS_DISK`, default
`documents`). Back up the volume together with the database.

## Postgres: roles and RLS

Two roles. The runtime role **must not** be a superuser or have `BYPASSRLS`,
otherwise row-level security is silently skipped.

* `kfz_owner` – owns database + schema, runs migrations, seeding and the
  scheduler (cross-tenant system jobs such as audit-log partition maintenance
  and the nightly demo reset). `BYPASSRLS`, and `CREATEROLE` because the
  migration `2026_07_15_170002` creates the helper role `werkstattos_app`
  (PG16: the creating role automatically gets ADMIN OPTION on it).
* `kfz_app` – API and queue worker. `NOBYPASSRLS`, DML only.

Run once as the Postgres superuser (`docker exec -it postgres psql -U postgres`):

```sql
CREATE ROLE kfz_owner LOGIN PASSWORD 'change-me-owner'
  NOSUPERUSER NOCREATEDB CREATEROLE BYPASSRLS;
CREATE ROLE kfz_app LOGIN PASSWORD 'change-me-app'
  NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;

CREATE DATABASE kfz OWNER kfz_owner;
REVOKE CONNECT ON DATABASE kfz FROM PUBLIC;
GRANT CONNECT ON DATABASE kfz TO kfz_owner, kfz_app;

\c kfz
ALTER SCHEMA public OWNER TO kfz_owner;
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO kfz_app;

-- Everything the owner creates later (migrations, monthly audit partitions)
-- is usable by the runtime role automatically.
ALTER DEFAULT PRIVILEGES FOR ROLE kfz_owner IN SCHEMA public
  GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO kfz_app;
ALTER DEFAULT PRIVILEGES FOR ROLE kfz_owner IN SCHEMA public
  GRANT USAGE, SELECT ON SEQUENCES TO kfz_app;

-- Database for the Postgres-only test suite (optional, see below).
CREATE DATABASE kfz_test OWNER kfz_owner;
\c kfz_test
ALTER SCHEMA public OWNER TO kfz_owner;
```

If `werkstattos_app` already exists in the cluster (created by another role),
additionally run `GRANT werkstattos_app TO kfz_owner WITH ADMIN OPTION;`.

`pg_trgm` is a trusted extension, so the owner can create it during migrations.
Compatibility with PostgreSQL 16 was checked: the schema uses declarative
partitioning, partial indexes, `pg_trgm` and PL/pgSQL triggers only; nothing
requires PG17.

### How RLS works with a non-bypass runtime role

All tenant tables have `ENABLE` + `FORCE ROW LEVEL SECURITY` with policies on
`current_setting('app.company_id')`. A few lookups happen *before* the tenant is
known (session restore, login, signup, invitations, kiosk pairing, signed
download links, public quote approval / booking, webhooks). Those run inside an
explicit bypass window: the app sets `app.rls_bypass = 'on'` only for that
lookup (`CurrentTenant::withoutRls()`, the RLS-aware user provider and the
`AllowPreTenantLookups` middleware on those public routes), and switches it off
as soon as a tenant context is applied. The migration
`2026_12_07_000001_allow_rls_bypass_in_tenant_policies` adds that condition to
every `tenant_isolation` policy. The setting is a plain GUC, so it never leaks
across tenants once `app.company_id` is applied.

## Deploy

```bash
cd deploy/vps
cp env.example .env && chmod 600 .env       # fill in secrets
# Generate APP_KEY:  echo "base64:$(openssl rand -base64 32)"

# Build one image at a time (a parallel build of both Next.js apps does not fit in RAM).
docker compose build kfz-api
docker compose build kfz-web
docker compose build kfz-admin

# Migrations (owner role)
docker compose --profile ops run --rm kfz-ops php artisan migrate --force

# Demo data (requires KFZ_DEMO_SEED_ENABLED=true; idempotent)
docker compose --profile ops run --rm kfz-ops php artisan db:seed --class=KfzDemoSeeder --force

docker compose up -d
sudo cp site.caddy.example /etc/caddy/sites/kfz.caddy   # path of the shared caddy config
docker exec caddy caddy reload --config /etc/caddy/Caddyfile
```

Updates: `git pull`, rebuild the changed images, run the migrate command again,
`docker compose up -d`.

If the database was migrated before the default privileges above were in
place, grant once as `kfz_owner`:
`GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO kfz_app; GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO kfz_app;`

`APP_ENV=staging` is intentional: `production` refuses to boot with the fake
Stripe/SMS drivers the demo uses.

## Demo workshop

Opt-in via `KFZ_DEMO_SEED_ENABLED=true`. `KfzDemoSeeder` creates the tenant
"Kfz-Meisterbetrieb Brandt & Söhne" (slug `kfz-demo`) with ~100 synthetic
customers (de_DE, e-mails only `@example.de` / `@example.com`), vehicles, work
orders, quotes, invoices, payments, appointments and inspection reports over
the last 24 months. Running it again does not duplicate anything.

| Login | Role | Password variable |
| --- | --- | --- |
| `inhaber.demo@example.de` | owner | `KFZ_SEED_OWNER_PASSWORD` |
| `werkstattleitung.demo@example.de` | manager | `KFZ_SEED_MANAGER_PASSWORD` |
| `serviceberater.demo@example.de` | service_advisor | `KFZ_SEED_SERVICE_ADVISOR_PASSWORD` |
| `mechaniker.demo@example.de` | mechanic | `KFZ_SEED_MECHANIC_PASSWORD` |
| `buero.demo@example.de` | office | `KFZ_SEED_OFFICE_PASSWORD` |
| `demo@kfz.example` | owner, **read-only** (`is_demo`) | `DEMO_READONLY_PASSWORD` |
| `kundenportal.demo@example.com` | customer portal | magic link (no password) |

Empty password variables: the seeder generates a password and prints it once
when the account is created; later runs leave it alone. Setting the variable
and re-running the seeder changes the password.

The customer portal logs in by magic link; with `MAIL_MAILER=log` the link
appears in `docker compose logs kfz-api`.

The read-only login can browse everything; every write (and side-effect GETs
such as DATEV/GDPR/SEPA exports and the billing portal) returns
`403 {"message":"Demo-Modus: Änderungen sind deaktiviert","demo_mode":true}`.

`demo:reset` rebuilds only the demo workshop's data (accounts stay). With
`KFZ_DEMO_RESET_ENABLED=true` the scheduler runs it daily at 03:00. Manually:

```bash
docker compose --profile ops run --rm kfz-ops php artisan demo:reset --force
```

## Postgres-only tests (RLS)

Locally the suite runs on SQLite and skips the RLS tests. To run them against
the VPS Postgres, use a checkout of the repo and the `kfz_test` database (the
suite runs `migrate:fresh`, never point it at `kfz`):

```bash
cd /path/to/KFZ/api
docker run --rm -it --network edge -v "$PWD":/app -w /app \
  -e DB_CONNECTION=pgsql -e DB_HOST=postgres -e DB_PORT=5432 \
  -e DB_DATABASE=kfz_test -e DB_USERNAME=kfz_owner -e DB_PASSWORD='…' \
  composer:2 sh -c '
    apk add --no-cache postgresql-dev $PHPIZE_DEPS >/dev/null &&
    docker-php-ext-install pdo_pgsql >/dev/null &&
    composer install --no-interaction --no-progress &&
    cp -n .env.example .env && php artisan key:generate &&
    php -d memory_limit=1G vendor/bin/pest --testsuite=Tenancy &&
    php -d memory_limit=1G vendor/bin/pest'
```

`--testsuite=Tenancy` covers the RLS checks (including running login and `/me`
as a non-bypass role); the second command is the full suite on Postgres.
CI (`.github/workflows/ci.yml`) also runs the full suite on Postgres.

## Playwright golden path against the deployment

The golden path creates data, so use a writable account (not `demo@kfz.example`):

```bash
cd e2e
npm ci && npx playwright install chromium
E2E_SKIP_WEBSERVER=1 \
E2E_BASE_URL=https://kfz.82-29-179-157.sslip.io \
E2E_API_URL=https://kfz.82-29-179-157.sslip.io/api/v1 \
E2E_EMAIL=inhaber.demo@example.de E2E_PASSWORD='…' \
npx playwright test tests/golden-path.spec.ts --project=desktop-chrome
```

The data it creates lives in the demo workshop and disappears with the next
`demo:reset`. The other specs (plantafel, automation builder, a11y) still
assume the local dev seed accounts.
