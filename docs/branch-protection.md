# Branch protection (GitHub)

Configure on the **`main`** branch under **Settings → Branches → Branch protection rules**.

## Required settings

| Setting | Value |
|---------|--------|
| Require a pull request before merging | ✅ (1 approval recommended) |
| Require status checks to pass | ✅ |
| Require branches to be up to date | ✅ |
| Required status checks | `PHP (pint, phpstan, pest)`, `JS (lint, typecheck, build, test)`, `E2E (Playwright)`, `Docker compose config` |
| Do not allow bypassing | ✅ (except admins if desired) |

## CI workflow

All checks run via [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) on every push and pull request to `main`.

- **PHP:** Pint, Larastan level 8, Pest (Postgres 17 + Redis 7 service containers)
- **JS:** ESLint, TypeScript, Turborepo build, Vitest
- **E2E:** Playwright (`E2E (Playwright)`)
- **Docker:** `docker compose -f docker-compose.dev.yml config` validation

Target runtime: **under 10 minutes** per workflow run.

## Local parity

```bash
# PHP (requires local Postgres/Redis or `make up`)
cd api && composer quality

# JS
pnpm lint && pnpm typecheck && pnpm build && pnpm test
```
