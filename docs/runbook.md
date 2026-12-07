# WerkstattOS — Operations Runbook

Operational procedures for staging and production. Architecture reference: [21-deployment.md](21-deployment.md).

## Quick reference

| Item | Location |
|------|----------|
| Compose stack | `docker/production/compose.prod.yml` |
| Server env | `/etc/werkstattos/production.env` |
| Deploy script | `docker/production/deploy.sh` |
| Smoke tests | `docker/production/smoke.sh` |
| Backups | `docker/production/backup/` (02:00 UTC daily) |
| Uptime monitors | `docker/production/monitoring/uptime-kuma-monitors.json` |

## Environments

| Env | Trigger | Approval |
|-----|---------|------------|
| Staging | Push to `main` | Automatic |
| Production | Tag `v*` | GitHub `production` environment |

## Deploy (health-gated, zero-downtime)

Traefik keeps routing to healthy containers while new ones start (`compose up --wait` + service healthchecks).

```bash
cd /opt/werkstattos
export IMAGE_TAG=v1.2.3   # or sha-abc1234 from CI
bash docker/production/deploy.sh
```

Steps performed:

1. `docker compose pull`
2. `php artisan migrate --force` (additive migrations only)
3. `horizon:terminate` (graceful worker drain)
4. `compose up -d --wait` for api, web, admin, horizon, scheduler
5. Smoke: `/api/v1/health` + `/login`

### Rollback

Redeploy the previous image tag (images retained in GHCR):

```bash
export IMAGE_TAG=v1.2.2
bash docker/production/deploy.sh
```

Database rollbacks are **restore-only** — never run destructive migrations in production.

## Backups

### Nightly logical backup

The `backup` service (profile `backup`) runs `pg_dump` at 02:00 UTC, optionally encrypts with `age`, uploads via `rclone` to Hetzner Storage Box.

Enable on server:

```bash
docker compose -f docker/production/compose.prod.yml --profile backup up -d backup
```

Success marker: `/backups/LAST_SUCCESS` inside the backup volume.

### Restore drill (staging, target &lt; 30 min)

1. Stop writers: `docker compose stop horizon scheduler api`
2. Run restore:

```bash
docker compose -f docker/production/compose.prod.yml run --rm backup /backup/restore.sh
```

3. Start stack: `docker compose up -d --wait`
4. Smoke test + spot-check tenant login

### Full VPS loss (target ≤ 4 h)

1. Provision Ubuntu 24.04 VPS, install Docker
2. Clone repo to `/opt/werkstattos`, copy `/etc/werkstattos/production.env`
3. `docker compose -f docker/production/compose.prod.yml up -d postgres redis minio gotenberg`
4. Restore latest backup (above)
5. `bash docker/production/deploy.sh`
6. Re-enable Traefik + TLS (`--profile edge`)

## Observability

### Sentry (EU)

- API: `SENTRY_LARAVEL_DSN` in server env
- Web/Admin: `SENTRY_WEB_DSN`, `SENTRY_ADMIN_DSN` build/runtime env
- Releases tagged with `IMAGE_TAG` / git tag

**Staging probe** (authenticated):

```bash
curl -b cookies.txt https://staging-api…/api/v1/_ops/sentry-test
```

Verify event in Sentry within 2 minutes.

### Uptime Kuma (external VPS)

Import monitors from `docker/production/monitoring/uptime-kuma-monitors.json`. Replace `example.test` hostnames with production domains.

Critical keywords on `/api/v1/health`:

- `"status":"ok"`
- `"queue":true` (scheduler heartbeat via `ops:queue_heartbeat_at`)

### Horizon

Dashboard: configure basic auth at Traefik for `/horizon` route (optional). Watch failed job count and queue depth alerts.

## Incident checklist

1. Check Uptime Kuma + Sentry
2. `docker compose ps` — unhealthy containers?
3. `docker compose logs api --tail=200`
4. `/api/v1/health` JSON — which check failed?
5. Postgres disk: `docker compose exec postgres df -h`
6. If deploy-related: rollback previous tag
7. If data-related: pause writes, restore from last backup

## Security

- SSH keys only, non-root deploy user
- UFW: 22, 80, 443 only
- App secrets only in `/etc/werkstattos/production.env` or Docker secrets
- Rotate Stripe/Brevo/DB passwords quarterly

## Local validation

```bash
POSTGRES_PASSWORD=dev MINIO_ROOT_PASSWORD=dev ACME_EMAIL=ops@example.test \
  docker compose -f docker/production/compose.prod.yml config --quiet
```
