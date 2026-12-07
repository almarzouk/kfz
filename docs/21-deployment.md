# 21 — Deployment Architecture

Boring, sturdy, cheap: **one Hetzner VPS running Docker Compose** until real scale demands more. No Kubernetes.

## 21.1 Topology

```
                        Cloudflare DNS (proxy off for api? → on, WS-safe)
                                    │
                         Hetzner VPS (Ubuntu 24.04 LTS)
┌─────────────────────────── docker compose (prod) ───────────────────────────┐
│ traefik        :443  TLS (LE DNS-challenge, wildcard *.werkstatt-os.de)     │
│ web            Next.js standalone (apps/web)   app./portal./station. hosts  │
│ admin          Next.js standalone (apps/admin) admin. host                  │
│ api            php-fpm 8.4 + nginx sidecar (Laravel)  api./go. hosts        │
│ horizon        queue workers (default, notifications, automations, ai, media)│
│ scheduler      php artisan schedule:work                                    │
│ postgres:17    volume pgdata, tuned (shared_buffers 25 %, WAL archiving)    │
│ redis:7        appendonly                                                    │
│ minio          volumes, versioned buckets (media, archive-worm)             │
│ gotenberg:8    PDF rendering (internal only)                                │
│ backup         cron: pg_dump + wal-g push → Hetzner Storage Box (rclone/age)│
└──────────────────────────────────────────────────────────────────────────────┘
   Sentry (EU SaaS) · Uptime Kuma on a 2nd tiny VPS (external probes) · Mailgun?
   No — mail via Brevo API/SMTP · SMS seven.io · Stripe webhooks → api
```

- **Sizing:** start CPX41 / CCX23-class (8 vCPU, 16 GB, NVMe) ≈ fine for 100–200 tenants; Postgres+Redis fit comfortably (working set small). Staging = CX22 with same compose.
- **DB connections:** php-fpm pool sized ≤ 40; **no transaction-pooling PgBouncer** (RLS `set_config` per session — doc 13.1); if pooling needed later: pgbouncer in session mode or `SET LOCAL` refactor.
- **Scale path (in order):** 1) move Postgres to dedicated VPS (or Hetzner managed DB when available) · 2) second app node behind Traefik (stateless api/web; sessions in Redis) · 3) read replica for reports · 4) MinIO → dedicated storage node. Each step is compose-file surgery, not re-architecture.

## 21.2 Environments & config

| Env | Host | Branch | Data |
|---|---|---|---|
| dev | local compose (doc T02) | any | seeders |
| staging | small VPS | `main` auto-deploy | anonymized prod-shape seed + demo tenant |
| production | main VPS | tag `v*` manual approve | real |

Config via env files per environment (server-side, sops-encrypted in repo `deploy/secrets/`); Laravel `config:cache` + Next build-time public vars kept minimal (all secrets server-side).

## 21.3 CI/CD (GitHub Actions)

1. CI (doc T05) on every PR, on `main`, and on release tags `v*`. Required jobs: PHP, JS, E2E, Docker compose config.
2. Deploy is gated on the **same commit**: the Deploy workflow must not build or push images until those CI checks have `conclusion=success` for `github.sha`. A Deploy run that can start from `main` / a tag / `workflow_dispatch` without that gate is prohibited.
3. After the gate: build images (api, web, admin — multi-stage, pinned base digests) → push GHCR → staging deploy job on `main`: `docker compose pull && php artisan migrate --force && compose up -d` with health-gated rollout (Traefik healthchecks; old container kept until new healthy).
4. Release tag → same against production, manual approval gate; automatic `php artisan down` **not** used (migrations additive per T39 rule); `horizon:terminate` for graceful worker swap; post-deploy smoke (`/health`, login probe, queue heartbeat).
5. Rollback = redeploy previous tag (images retained 10 versions); DB rollbacks by restore only (hence additive-migration rule).

## 21.4 Observability & alerting

- **Sentry** (api + web + admin, EU): errors, traces sampled 10 %, release tagging.
- **Uptime Kuma** (external VPS): https checks app/api/portal/admin, keyword check on `/health` (verifies DB+Redis+queue heartbeat timestamps), Stripe webhook freshness.
- **Horizon** dashboard (basic-auth’d) + `queue-monitor` alert job (depth/failed thresholds → email/Telegram).
- Logs: docker json-file with rotation; `dozzle` (auth’d) for live tailing; promote to Loki stack only when multi-node.
- Nightly `billing:verify` (hash chain), `stock:verify-ledger`, backup-success heartbeat → alert on miss.

## 21.5 Backups & DR (implements doc 20.6)

- Postgres: `wal-g` base backup nightly + continuous WAL → Storage Box (age-encrypted); PITR 7 days; weekly logical `pg_dump` retained 8 weeks + monthly 12 months.
- MinIO: versioned buckets; `rclone sync` nightly to Storage Box; archive bucket (`invoices-worm`) with object-lock/deny-delete policy.
- Redis: not backed up (cache/queues only; Horizon jobs re-materialize — automation ledger is in Postgres).
- Restore runbook (`docs/runbook.md`): full-VPS-loss drill = new VPS + compose + restore ≤ 4 h; tested quarterly on staging.

## 21.6 Server hardening

Ubuntu auto-security-updates · SSH keys only, non-root user, fail2ban · UFW: 80/443 + SSH (jump-restricted) only; docker ports bound to internal network, never published except Traefik · Traefik security headers middleware (HSTS preload, etc.) · unattended container base-image rebuild monthly (CI cron) · CrowdSec optional Phase 3.

## 21.7 Domains

`werkstatt-os.de` marketing (separate lightweight site later) · `app.` tenant app · `portal.` customer portal · `station.` kiosk · `admin.` platform · `api.` REST · `go.` QR short-links. Wildcard TLS via DNS-01. Mail: SPF/DKIM/DMARC for Brevo sending domain (`mail.werkstatt-os.de`), DMARC p=quarantine→reject after warm-up; tenant reply-to = workshop address.
