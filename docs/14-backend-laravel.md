# 14 — Backend Architecture (Laravel 12)

PHP 8.4 · Laravel 12 · REST `/api/v1` · Sanctum SPA auth · Horizon queues · Postgres 17.

## 14.1 Repository layout (inside `api/`)

```
api/
├─ app/
│  ├─ Console/Commands/            # automation:tick, stock:rebuild, permissions:sync, tenants:usage-rollup
│  ├─ Domain/                      # modular monolith: one folder per bounded context
│  │  ├─ Crm/          {Models, Actions, Services, Events, Listeners, Policies, Http/{Controllers,Requests,Resources}}
│  │  ├─ Vehicles/     …same shape…
│  │  ├─ WorkOrders/   # + States/ (status machine), QC templates
│  │  ├─ Inspections/  # Dialogannahme + PDF
│  │  ├─ Scheduling/   # appointments, resources, slot engine
│  │  ├─ Inventory/    # parts, ledger, tire storage
│  │  ├─ Billing/      # documents, counters, payments, dunning, DATEV, e-invoice
│  │  ├─ Automation/   # rules, occurrences, executions, RuleEngine, recipes
│  │  ├─ Messaging/    # templates, channels, communications log
│  │  ├─ People/       # employees, qualifications, availability, time entries, kiosk
│  │  ├─ CustomerSubscriptions/
│  │  ├─ Portal/       # portal accounts/tokens/controllers (portal guard)
│  │  ├─ Ai/           # AiService, feature classes, prompts, usage metering
│  │  ├─ Qr/           # tokens, resolver, label PDFs
│  │  └─ Platform/     # tenants admin, plans, flags, impersonation, metrics (platform guard)
│  ├─ Http/
│  │  ├─ Controllers/  # only cross-domain: AuthController, MeController, SearchController, HealthController
│  │  └─ Middleware/   # SetTenantContext, EnsureFeatureEnabled, EnsureTenantActive, KioskAuth, PlatformGuard…
│  ├─ Models/Concerns/ # BelongsToCompany, HasUuidV7, Auditable
│  ├─ Support/         # Tenancy/CurrentTenant, Money, Sequences, Pdf/GotenbergClient
│  └─ Providers/       # DomainServiceProvider registers per-domain event↔listener maps
├─ config/  database/  routes/{api.php, portal.php, platform.php, kiosk.php}
├─ resources/{views/pdf, ai/prompts}
└─ tests/{Unit, Feature, Tenancy}
```

Rules: controllers thin (validate → Action → Resource); business writes live in **Actions** (single `handle()`, transactional); **Services** hold multi-action orchestration (RuleEngine, SlotEngine, DocumentFinalizer); domains talk to each other via events or explicit service interfaces, never reach into another domain's models for writes.

## 14.2 Tenancy core

```php
// app/Models/Concerns/BelongsToCompany.php
trait BelongsToCompany {
    protected static function bootBelongsToCompany(): void {
        static::addGlobalScope('company', fn (Builder $q) =>
            CurrentTenant::checkSet() && $q->where($q->getModel()->getTable().'.company_id', CurrentTenant::id()));
        static::creating(function ($model) {
            $model->company_id ??= CurrentTenant::id()
                ?? throw new TenantContextMissing($model::class);
        });
    }
}
```

- `CurrentTenant` = request-scoped container singleton (id + Company cache). **Resolution: only from the authenticated principal** (`users.company_id` / portal account / kiosk station / impersonation grant) — never from client input (header/subdomain used only for branding lookups pre-auth).
- `SetTenantContext` middleware (after auth): sets CurrentTenant + `SELECT set_config('app.company_id', $id, false)` for RLS; job middleware `TenantAware` restores context in queued jobs (company_id serialized with every tenant job by a base `TenantJob` class).
- Platform guard requests set `app.is_platform = 1` instead; impersonation sets both + audit context.
- Escape hatch `Model::withoutCompanyScope()` gated to platform code paths (static analysis rule forbids it inside `Domain/*` except Platform).

## 14.3 Auth topology

| Surface | Guard | Mechanism |
|---|---|---|
| Tenant app (`app.`) | `web` (users) | Sanctum SPA cookie (session), CSRF; login rate-limited; optional TOTP for owner role |
| Customer portal (`portal.`) | `portal` | Sanctum SPA cookie + magic-link/`portal_tokens` deep links |
| Super admin (`admin.`) | `platform` | Sanctum SPA cookie + mandatory TOTP |
| Kiosk station | `kiosk` (token) | Long-lived station token (hashed), scoped to clock endpoints |
| Public API (Phase 4) | `api` | Sanctum PATs with abilities |

`SANCTUM_STATEFUL_DOMAINS=app.werkstatt-os.de,portal.…,admin.…`; session cookie domain `.werkstatt-os.de`; strict CORS per app origin. Invitation flow: owner invites email → signed setup link → password + profile. Password policy + breach check (`Password::defaults()`), lockout after 10 failures.

## 14.4 API conventions

- Versioned prefix `/api/v1`; domains register routes in their own files. Route names `v1.customers.index` …
- **Resources:** JSON:API-lite — `data`, `meta.pagination`, explicit `include=` allowlist via `spatie/laravel-query-builder` (filters/sorts allowlisted per endpoint).
- **Errors:** RFC 7807 (`application/problem+json`): `{type, title, status, detail, errors{field:[…]}}`; codes: 401/403 (policy), 404 (scoped — cross-tenant IDs are 404, never 403), 409 (state machine violations), 422 (validation), 423 (tenant suspended), 429.
- **Idempotency:** `Idempotency-Key` header honored on POST money/messaging endpoints (table-backed, 24 h window).
- OpenAPI generated by `dedoc/scramble`, published to `apps/*` codegen (doc 15).
- Pagination: cursor for timelines/ledgers, page for admin tables. Default 25, max 100.

## 14.5 Domain events (the nervous system)

Events are plain classes with tenant id + subject ids (no fat models), dispatched inside the transaction via `DB::afterCommit`. Catalog (emitters in docs 04–10):

`CustomerCreated, ConsentChanged, VehicleCreated, MileageLogged, ServiceRecorded, WorkOrderStatusChanged, WorkOrderCompleted, InspectionCompleted, QuoteSent, QuoteItemApproved, QuoteItemDeclined, AppointmentBooked, AppointmentMissed, InvoiceFinalized, InvoicePaid, InvoiceOverdue, StockBelowMinimum, SubscriptionRenewed, SubscriptionCancelled, ClockedIn/Out, QualificationExpiring, TenantSuspended, …`

Listeners (queued, `automations` queue): `Automation\RuleEngineListener` (subscribes to the whole catalog), `Analytics\UsageMetricsListener`, `Audit\AuditListener`, domain-specific reactors (e.g. `Billing\MarkOverdueScheduler`). Event→listener wiring per domain provider; `php artisan event:list` is the living registry.

## 14.6 Jobs & scheduler

| Schedule | Job/Command | Notes |
|---|---|---|
| every 15 min | `automation:tick` | dispatch due executions, materialize horizons, evaluate goals (doc 05) |
| hourly | `invoices:mark-overdue` | due_date passed → status + event |
| daily 02:00 | `schedules:recompute` (service_schedules), `subscriptions:roll-periods`, `metrics:rollup`, `qualifications:check-expiry` |
| daily 03:00 | `stock:verify-ledger` (drift alert), `media:prune-orphans` |
| weekly | `tenants:health-score`, `audit:partition-maintain` |

Queues (Horizon): `default` · `notifications` (sends; per-tenant rate-limit middleware) · `automations` · `ai` (concurrency-capped) · `media` (PDF/label/image conversions). All tenant jobs extend `TenantJob`; retries with backoff, `failed_jobs` monitored (admin dashboard + Sentry).

## 14.7 Notifications & channels

Laravel Notifications with channels: `mail` (Brevo), `database` (bell), custom `SevenIoSmsChannel`, `WhatsAppChannel` (360dialog, Phase 2), each implementing a common `RecordsCommunication` concern → every send writes `communications` + provider callbacks (webhooks) update delivery status. Template rendering service resolves `message_templates` (tenant copy → recipe default) + placeholder engine (whitelisted variables, doc 05).

## 14.8 Key packages

`laravel/sanctum` · `laravel/horizon` · `laravel/pennant` · `laravel/cashier` (Stripe, platform billing) · `spatie/laravel-permission` (teams) · `spatie/laravel-medialibrary` (S3/MinIO) · `spatie/laravel-query-builder` · `dedoc/scramble` (OpenAPI) · `bacon/bacon-qr-code` · `horstoeko/zugferd` · `maatwebsite/excel` (imports/exports) · `anthropic-ai/sdk` · `sentry/sentry-laravel` · dev: `pestphp/pest`, `larastan/larastan` (level 8), `laravel/pint`.

## 14.9 Policies & validation

- Policy per model; object-level rules (mechanic sees assigned orders; portal accounts pass `portal` policies checking `customer_id`). `Gate::before` for platform admins **only** on platform guard.
- FormRequests per endpoint; cross-field/state validation (status transitions, finalize preconditions) in Actions throwing typed `DomainException` → 409 problem responses.
- Mutation testing not required; **tenancy test kit is**: a Pest helper that, for every registered API route, asserts a tenant-B principal cannot read/write tenant-A fixtures (404) — runs in CI, new routes fail until covered (route allowlist for public endpoints).

## 14.10 Testing strategy

- **Unit:** money/VAT math, sequence generator, slot engine, schedule forecasting, rule-condition evaluator.
- **Feature (Pest):** per endpoint happy + auth + validation; status machine matrix; finalize immutability (DB trigger); automation E2E (record service → tick → executions → goal cancel) with frozen time (`Carbon::setTestNow`) + `Queue::fake` boundaries.
- **Tenancy suite:** as above + RLS smoke test connecting as app role without scope.
- **Contract:** OpenAPI schema snapshot; breaking-change diff gate in CI.
- Coverage goal: Actions/Services ≥ 85 %; controllers exempt (thin).
