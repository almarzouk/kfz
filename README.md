# WerkstattOS — AI-Powered Automotive Workshop Operating System

**Product plan, business strategy, technical architecture and development specification.**

> **Naming:** `WerkstattOS` is the **product codename**, not the brand. The **brand name is TBD** — the codename appears in docs, the repo and internal identifiers only, never in database values, API contracts or hardcoded UI strings. All user-visible naming resolves at runtime from branding config (see *Renaming rules* below), so the brand can change later **without refactoring**. Domains in these docs (`werkstatt-os.de`, `app.` …) are placeholders following the same rule.
>
> Promise: **„Deine Werkstatt läuft. Automatisch."** — *Your workshop runs automatically. Customers come back automatically. Your team works more efficiently.*
>
> End state: not just an ERP — **a self-driving customer retention and workshop management platform**: the system automatically creates recurring revenue opportunities for workshops and **proves the financial value of automation in euros**.

A multi-tenant B2B SaaS for small and medium German KFZ-Werkstätten (1–20 employees), combining ERP + CRM + customer portal + a customer-lifecycle automation engine + AI assistant. First regional focus: **Emsland / Niedersachsen**, then DACH/EU.

**Stack:** Next.js 16 (App Router, TypeScript, Tailwind, shadcn/ui, TanStack Query, Zustand) · Laravel 12 REST API (Sanctum, Events, Jobs, Queues, Notifications) · PostgreSQL 17 · Redis · Docker Compose on a Linux VPS (Hetzner).

---

## Development

```bash
# Prerequisites: Node 20+, pnpm 9+, PHP 8.4+, Composer 2
corepack prepare pnpm@9.15.9 --activate

# Install JS dependencies
pnpm install

# Install PHP dependencies
cd api && composer install && cd ..

# Build all apps/packages
pnpm build

# Run dev servers (separate terminals)
make dev                                # Docker + API + probes
pnpm --filter @werkstattos/web dev      # http://localhost:3000
pnpm --filter @werkstattos/admin dev    # http://localhost:3001
pnpm --filter @werkstattos/ui storybook # http://localhost:6006

# API quality gates
cd api && composer quality
```

Monorepo layout: `apps/web` (tenant app), `apps/admin` (platform admin), `packages/{ui,api-client,config}`, `api/` (Laravel). Work through tasks in [docs/19-implementation-plan.md](docs/19-implementation-plan.md) in order.

## Document index

| # | Document | Contents |
|---|----------|----------|
| 01 | [Product strategy](docs/01-product-strategy.md) | Vision, USP, positioning, why workshops pay monthly, differentiation |
| 02 | [Market analysis](docs/02-market-analysis.md) | German KFZ market, competitors, weaknesses, opportunity, pricing context |
| 03 | [Personas](docs/03-personas.md) | Owner, Meister, mechanic, office, customer — needs & success metrics |
| 04 | [Core ERP modules](docs/04-erp-modules.md) | CRM, vehicles, work orders, digital reception (Dialogannahme), QR system |
| 05 | [Automation engine](docs/05-automation-engine.md) | **The heart of the product** — triggers, actions, recipes, execution architecture |
| 06 | [Customer portal](docs/06-customer-portal.md) | Portal auth, approvals, history, booking |
| 07 | [Subscriptions](docs/07-subscriptions.md) | Workshop→customer service subscriptions (Ölwechsel-Abo etc.) |
| 08 | [Employees & time tracking](docs/08-employees-time.md) | Profiles, skills/certs, Zeiterfassung, productivity KPIs |
| 09 | [Inventory](docs/09-inventory.md) | Parts, stock ledger, suppliers, Reifenhotel (tire storage) |
| 10 | [Offers & billing](docs/10-billing.md) | KVA → invoice, GoBD, E-Rechnung (XRechnung/ZUGFeRD), dunning, DATEV |
| 11 | [AI features](docs/11-ai-features.md) | Value/priority/implementation per feature, Claude API integration, quotas |
| 12 | [Platform admin](docs/12-platform-admin.md) | Super-admin portal, dynamic RBAC, feature flags, audit logs |
| 13 | [Database schema](docs/13-database-schema.md) | Full PostgreSQL schema, multi-tenant strategy, RLS, indexes, ERD |
| 14 | [Backend architecture](docs/14-backend-laravel.md) | Laravel 12 structure, tenancy, events, jobs, policies, API conventions |
| 15 | [Frontend architecture](docs/15-frontend-nextjs.md) | Next.js 16 app structure, auth, permission-based UI, feature flags |
| 16 | [UI/UX design](docs/16-ui-ux.md) | Design system, navigation, key screens, mobile-first rules |
| 17 | [SaaS pricing](docs/17-pricing.md) | Starter/Professional/Enterprise, limits, add-ons, founding offer |
| 18 | [Roadmap](docs/18-roadmap.md) | Phase 1 MVP → Phase 4 scale, success criteria per phase |
| 19 | [Implementation plan](docs/19-implementation-plan.md) | ~60 ordered tasks with goal, dependencies, files, acceptance criteria |
| 20 | [Security & GDPR](docs/20-security-gdpr.md) | AuthN/Z, tenant isolation, DSGVO/AVV, consents, retention, files |
| 21 | [Deployment](docs/21-deployment.md) | Docker Compose production topology, CI/CD, backups, monitoring |
| — | [Operations runbook](docs/runbook.md) | Deploy, rollback, restore drill, incidents |
| 22 | [Customer intelligence](docs/22-customer-intelligence.md) | Customer 360, health scoring, churn risk, segments, next-best-action |

## How to work on this repo

1. Keep this repo as the project root; the application code will live in `apps/web`, `apps/admin`, `api/` (see doc 14/15 for exact layout).
2. Work through [docs/19-implementation-plan.md](docs/19-implementation-plan.md) task by task, in order. Each task lists **Goal / Depends on / Files / Acceptance criteria**; read the referenced spec docs before starting.
3. The **decision register** below is binding for all tasks. If a doc and the register conflict, the register wins.
4. Definition of done for every task: acceptance criteria met · Pest/Playwright tests written where the task says so · `larastan` + `pint` + `eslint` + `tsc` clean · tenant-isolation tests still green.

## Decision register (binding defaults)

| Topic | Decision |
|---|---|
| Tenancy | Single Postgres DB, shared schema, `company_id` on every tenant table, Eloquent global scope **plus** Postgres row-level security as second layer |
| IDs | UUID v7 primary keys everywhere (`HasVersion7Uuids`) |
| Money | Integer cents (`bigint`), currency fixed to EUR in v1; VAT rates 19/7/0 as `numeric(4,2)` |
| Auth (tenant app) | Sanctum SPA cookie auth, subdomains `app.` + `api.` + `portal.` on one apex domain |
| Auth (portal) | Separate guard + `portal_accounts` table, magic-link first, optional password |
| Auth (super admin) | Separate guard + `platform_admins` table, TOTP mandatory, `admin.` subdomain app |
| Permissions | `spatie/laravel-permission` v6 with teams (= `company_id`), permission registry seeded from code |
| Feature flags | Laravel Pennant + `plan_features` entitlements; resolution: kill-switch → tenant override → plan default → global default |
| Queues | Redis + Horizon; queues: `default`, `notifications`, `automations`, `ai`, `media` |
| Email | Brevo (EU) SMTP/API for transactional mail |
| SMS | seven.io (German provider); WhatsApp via 360dialog in Phase 2 |
| PDF | Gotenberg (Chromium) container; ZUGFeRD XML via `horstoeko/zugferd` |
| SaaS billing | Stripe Billing via Laravel Cashier (card + SEPA) |
| Files | MinIO (S3 API), private buckets, `spatie/laravel-medialibrary`, signed URLs |
| AI | Anthropic Claude API, default model `claude-opus-4-8`, provider-abstracted `AiService`, per-tenant metering |
| i18n | UI German-first (`de` default), translation keys in English, `next-intl` |
| API style | REST `/api/v1`, JSON:API-ish resources, RFC 7807 errors, OpenAPI via `dedoc/scramble` |
| Hosting | Hetzner VPS (Falkenstein/Nürnberg), Docker Compose, Traefik TLS |
| Product naming | `WerkstattOS` = codename only, brand TBD; user-visible name/domain/emails from branding config + env (`PRODUCT_NAME`, `APP_DOMAIN`); never in schema, routes, class names or literal UI strings |
| Messaging channels | Channel-agnostic `NotificationChannelInterface` + per-tenant `notification_channels` registry; Phase 1 ships Email — SMS/WhatsApp/Push plug in with zero business-logic change |
| Revenue attribution | `revenue_attributions` ledger (source-typed, unique per invoice+source) is the truth; rule/campaign stats are rollups; every € claim traceable to a paid invoice |
| Booking | Materialized `availability_slots` (rolling 6 weeks) + `booking_requests` state machine; atomic capacity decrement |
| Customer intelligence | Nightly `intelligence:recompute` + incremental listeners upsert `customer_metrics` / `customer_health_scores`; churn-risk transitions emit an automation trigger |

### Renaming rules (codename → brand, binding)

1. **Code/DB:** namespaces, packages, tables, columns and enum values never contain the product name (`App\…`, not `WerkstattOS\…`); the repo may keep the codename.
2. **Config:** `PRODUCT_NAME`, `PRODUCT_LEGAL_NAME`, `APP_DOMAIN` feed `config/branding.php` (API: mail from-names, PDF footers, AVV/legal texts) and `NEXT_PUBLIC_PRODUCT_NAME` → `lib/branding.ts` (frontends: titles, meta, imprint).
3. **Templates:** email/PDF/portal templates reference `{{product.name}}` / branding config — never a literal.
4. **Assets:** logos/favicons live in one theme folder per app; swap = replace files.
5. **Rebrand checklist** = set env vars + swap assets + update DNS. Zero code changes — enforced by a CI grep for the codename outside docs/branding/asset paths.
