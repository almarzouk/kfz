---
description: "Task list for R1 — Observability Baseline"
---

# Tasks: Observability Baseline (R1)

**Input**: Design documents in `/specs/001-observability-baseline/`

**Prerequisites**: [spec.md](./spec.md), [plan.md](./plan.md), [research.md](./research.md),
[data-model.md](./data-model.md), [contracts/observability-contract.md](./contracts/observability-contract.md)

**Tests**: Included. Constitution IX makes tests mandatory for this change class, and the spec
requires concrete verification.

## Format: `[ID] [P?] [Story] Description`

- **[P]** — may run in parallel (different files, no shared dependency)
- **[Story]** — the user story the task serves (US1–US4)
- Every task names exact file paths.
- Every task carries **AC:** acceptance criteria referencing a contract rule in
  `contracts/observability-contract.md`.

## Scope guard for the implementer

R1 adds observability. It MUST NOT change the behaviour of anything it observes.

- Do **not** make `BelongsToCompany` fail closed — that is R2.
- Do **not** fix the stock-consumption fallback — that is R8.
- Do **not** add routes (except the environment-guarded diagnostic probe in T031).
- Do **not** modify `ProblemJsonRenderer`.
- If a pre-existing test must be edited to make a task pass, **stop** — behaviour has changed.

## Owner prerequisites (not implementation tasks)

Blocking for production verification only (T034–T036); all other tasks proceed without them.

- **O1** Create the tracker project in the **EU data region**; obtain the DSN. *(C-4.5)*
- **O2** Execute the processor agreement (AVV) with the vendor.
- **O3** Set `SENTRY_LARAVEL_DSN`, `SENTRY_RELEASE`, `NEXT_PUBLIC_SENTRY_DSN` in deployment secrets.

---

## Phase 1: Setup

- [X] **T001** Publish the tracker config to `api/config/sentry.php` via
  `php artisan vendor:publish --provider="Sentry\Laravel\ServiceProvider"`. Do not hand-write it.
  **AC:** file exists and is tracked by git; `composer quality` still green.

- [X] **T002** [P] Add new environment keys to `api/.env.example` beneath the existing
  `SENTRY_LARAVEL_DSN` / `SENTRY_TRACES_SAMPLE_RATE` at lines 62–63: `SENTRY_RELEASE=` and
  `SENTRY_SAMPLE_RATE=1.0`. Add a comment noting the DSN must be EU-region in production.
  **AC:** keys present, existing two unchanged.

- [X] **T003** [P] Add `SENTRY_LARAVEL_DSN=""` to `api/phpunit.xml` `<env>` block (alongside the
  existing `DB_CONNECTION` at line 29) so the suite is inert.
  **AC:** C-9.1 — a suite run attempts no delivery.

---

## Phase 2: Foundational (blocking — no user story can proceed until done)

- [X] **T004** Create `api/config/observability.php` declaring the five critical channels per
  `data-model.md` §2 and `research.md` D9. Each entry: `key`, `label`, `config_key`, `invalid[]`,
  `requires[]`. Seed: `sms` (`sms.driver`, invalid `["fake"]`), `payment`
  (`billing.stripe.fake` truthy is invalid), `mail` (`mail.default`, invalid `["log","array"]`),
  `pdf` (Gotenberg base URL non-empty), `storage` (S3/MinIO disk configured).
  **AC:** config is pure data — no conditionals, no closures. Loading it has no side effects.

- [X] **T005** Configure `api/config/sentry.php`: `dsn` from `SENTRY_LARAVEL_DSN`; `environment`
  from `APP_ENV`; `release` from `SENTRY_RELEASE`; `send_default_pii => false`;
  `sample_rate` from `SENTRY_SAMPLE_RATE`; `traces_sample_rate` from the existing var;
  `ignore_exceptions` set to the eight classes listed in `research.md` D4;
  `before_send` pointing at `App\Support\Observability\ScrubSentryEvent`.
  **AC:** C-4.4 `send_default_pii` resolves false; C-3.2 `TenantContextMissing` is **not** in the
  ignore list; C-5.4 a sample rate is applied so event volume is bounded.

**Checkpoint:** configuration exists; user stories may begin.

---

## Phase 3: User Story 1 — Engineer learns about production failures (P1) 🎯 MVP

**Goal**: unhandled API, queue and console exceptions reach the tracker with tenant, user, request
and release context, and expected outcomes do not.

- [X] **T006** [US1] Register the SDK: add `\Sentry\Laravel\Integration::handles($exceptions);` as
  the **first** statement inside the existing `->withExceptions(function (Exceptions $exceptions) {...})`
  closure in `api/bootstrap/app.php:59-62`. Leave the existing `$exceptions->render(...)`
  registration for `ProblemJsonRenderer` exactly as-is.
  **AC:** C-1.1, C-1.4 — registration is in the production code path, not behind an environment
  branch; `ProblemJsonRenderer` is byte-unchanged.

- [X] **T007** [P] [US1] Create `api/app/Support/Observability/ScrubSentryEvent.php` — an invokable
  `__invoke(\Sentry\Event $event, ?\Sentry\EventHint $hint): ?\Sentry\Event` that removes: the
  entire request body/payload; the `Authorization`, `Cookie`, `Set-Cookie`, `X-XSRF-TOKEN` headers;
  and any key matching the denylist in `research.md` D5. It MUST preserve `company_id`, `user.id`,
  `route`, `release`, `environment`.
  **AC:** C-4.1, C-4.2, C-4.3.

- [X] **T008** [P] [US1] Create `api/app/Support/Observability/SentryContext.php` exposing a method
  that reads `CurrentTenant` and applies scope tags `company_id` (literal `none` when unset),
  `route`, `http.method`, and `user.id`. It MUST only **read** `CurrentTenant` — never call `set()`
  or `applyDatabaseContext()`.
  **AC:** C-2.1, C-2.2; static analysis shows no call to a tenant mutator from this class.

- [X] **T009** [US1] Create `api/app/Http/Middleware/AddSentryContext.php` applying `SentryContext`
  per request, and register it so it runs **after** `SetTenantContext` in the priority list in
  `api/bootstrap/app.php:56-57`. Clear or scope the tags at request end.
  **AC:** C-2.1, C-2.4 — `route` is the pattern (e.g. `api/v1/customers/{customer}`), not a URL
  containing identifiers.

- [X] **T010** [US1] Apply tenant tagging to queued jobs and scheduled commands, scoped so tags
  cannot bleed between jobs on the same worker (plan Risk R-1). Prefer a scoped callback or an
  explicit clear on `JobProcessed`/`JobFailed`.
  **AC:** C-1.2, C-1.3, and the isolation assertion in T014.

- [X] **T011** [P] [US1] Wire release identity: add `SENTRY_RELEASE` to the API service environment
  in `docker/production/compose.prod.yml`, sourced from the `IMAGE_TAG` the deploy script already
  exports (`.github/workflows/deploy.yml:131,155`).
  **AC:** C-2.3, SC-010 — a deployed container reports a release equal to the verified commit.

### Tests for US1

- [X] **T012** [P] [US1] `api/tests/Unit/Observability/ScrubSentryEventTest.php` — craft an event
  carrying an `Authorization` header, a populated request body, and one key per denylist entry;
  assert each is absent afterwards and that `company_id`, `release`, `route` survive.
  **AC:** C-4.1–C-4.3.

- [X] **T013** [P] [US1] `api/tests/Feature/Observability/ReportingRegisteredTest.php` — using an
  in-memory `before_send` spy (per `research.md` D7, no network), assert one event is captured for
  an unhandled API exception, one for a failing queued job, one for a failing console command, and
  that each carries `environment`, `release`, `company_id`.
  **AC:** C-1.1–C-1.3, C-2.1.

- [X] **T014** [P] [US1] `api/tests/Feature/Observability/ScopeIsolationTest.php` — process two
  queued jobs for **different** tenants on one worker; assert the second event's `company_id` is the
  second tenant's and never the first's.
  **AC:** plan Risk R-1; Constitution I.

- [X] **T015** [P] [US1] `api/tests/Feature/Observability/IgnoredExceptionsTest.php` — assert
  **zero** events for all eight expected outcomes in `research.md` D4, and assert exactly one event
  for `TenantContextMissing`.
  **AC:** C-3.1, C-3.2, SC-003.

- [X] **T016** [P] [US1] `api/tests/Feature/Observability/DeliveryFailureTest.php` — force the
  transport to throw; assert the HTTP response status and body are unchanged and no secondary
  exception escapes. Also assert that with an empty DSN the app behaves normally.
  **AC:** C-5.1, C-5.2, C-5.3.

**Checkpoint:** US1 is independently shippable. Production failures are now visible.

---

## Phase 4: User Story 2 — Misconfiguration is caught at boot (P2)

**Goal**: a production environment missing a critical channel refuses to start and names the cause.

- [X] **T017** [US2] Create `api/app/Support/Observability/ValidateProductionConfiguration.php`
  that iterates `config('observability.critical_channels')` and, for each, asserts the value at
  `config_key` is not in `invalid[]` and every path in `requires[]` is non-empty. On failure throw a
  dedicated exception naming the channel `label` and the offending `config_key`.
  **AC:** C-6.2 — the message contains both the label and the key.

- [X] **T018** [US2] Invoke the validator from `api/app/Providers/AppServiceProvider.php` `boot()`,
  guarded by `app()->environment('production')`.
  **AC:** C-6.1, C-6.3, C-6.4 — production fails, production-valid boots, non-production unaffected.

- [X] **T019** [US2] Harden the gateway bindings in `AppServiceProvider::register()` so a
  production environment can never resolve a fake. In `SmsGateway` (lines 48-54) and
  `StripeBillingGateway` (lines 40-46), throw in production rather than returning the fake.
  Preserve today's non-production behaviour exactly.
  **AC:** C-6.5, FR-015 — non-production still resolves fakes with no extra configuration.

### Tests for US2

- [X] **T020** [P] [US2] `api/tests/Feature/Observability/ProductionConfigurationTest.php` —
  five cases, one per channel, each invalid in turn under `APP_ENV=production`, asserting boot fails
  and the message names that channel and key; one all-valid case asserting success; one
  non-production case asserting fakes remain and boot succeeds.
  **AC:** C-6.1–C-6.4, SC-005, SC-006.

- [X] **T021** [P] [US2] `api/tests/Feature/Observability/GatewayResolutionTest.php` — assert
  resolving `SmsGateway` and `StripeBillingGateway` in production with invalid config throws, and in
  testing returns the fake.
  **AC:** C-6.5.

**Checkpoint:** US2 shippable. Silent misconfiguration is now impossible in production.

---

## Phase 5: User Story 3 — Degraded paths leave a trace (P3)

**Goal**: existing fallback branches become searchable. **No control flow changes.**

- [X] **T022** [US3] Create `api/app/Support/Observability/DegradedPath.php` — a small recorder
  emitting a warning-or-above log with the fields in `data-model.md` §3 (`event`, `company_id`,
  `entity_type`, `entity_id`, `reason`). It MUST write to the log stack, never to `AuditLog`.
  **AC:** C-7.2; Constitution VI — no `AuditLog` write.

- [X] **T023** [US3] Instrument the stock-consumption skip in
  `api/app/Domain/Inventory/Actions/ConsumeWorkOrderParts.php` at the `if ($locationId === null) { continue; }`
  branch. Emit `inventory.consumption_skipped` with the work order item and reason
  `no_stock_location`. **Leave the `continue` in place** — repairing this is R8.
  **AC:** C-7.1, C-7.3 — inventory tests pass unedited.

- [X] **T024** [P] [US3] Instrument the unfiltered-scope branch in
  `api/app/Models/Concerns/BelongsToCompany.php:15-17`. Emit `tenancy.scope_unscoped` with the model
  class and reason `no_tenant_context`. **Do not change the `return`** — making this fail closed is
  R2. Guard against log flooding (once per request, or rate-limited).
  **AC:** C-7.1, C-7.3 — `tests/Tenancy` passes unedited; C-10.2.

- [X] **T025** [P] [US3] Instrument non-production fake-gateway resolution in `AppServiceProvider`
  so local and staging runs record which channel is faked.
  **AC:** C-7.1.

### Tests for US3

- [X] **T026** [P] [US3] `api/tests/Unit/Observability/DegradedPathTest.php` — assert the record
  carries all five fields and defaults `company_id` to `none` when tenant context is absent.
  **AC:** C-7.2.

- [X] **T027** [P] [US3] `api/tests/Feature/Observability/DegradedPathInstrumentationTest.php` —
  for each instrumented branch, assert exactly one record is emitted when taken and **zero** when
  not; assert returned values and persisted state are identical to pre-instrumentation behaviour.
  **AC:** C-7.1, C-7.3, SC-007.

**Checkpoint:** US3 shippable. Silent degradation is now searchable by tenant.

---

## Phase 6: User Story 4 — Frontend failures are visible (P3)

**Goal**: both frontends report unhandled errors and rejections with environment and release.

- [X] **T028** [P] [US4] Add `@sentry/nextjs` to `apps/web` and initialise it through the framework
  instrumentation hooks (client, server, and edge as applicable). Configure `dsn` from
  `NEXT_PUBLIC_SENTRY_DSN`, `release` from `NEXT_PUBLIC_SENTRY_RELEASE`, `environment` from the
  deploy environment, and `sendDefaultPii: false`.
  **AC:** C-8.1, C-8.2, C-8.4.

- [X] **T029** [P] [US4] Same for `apps/admin` (per C3, despite it currently being a scaffold).
  **AC:** C-8.3.

- [X] **T030** [US4] Pass `NEXT_PUBLIC_SENTRY_DSN` and `NEXT_PUBLIC_SENTRY_RELEASE` as Docker build
  args for both apps, alongside the existing `NEXT_PUBLIC_API_URL` build args at
  `.github/workflows/deploy.yml:91-92` and `:105-106`, sourcing release from
  `needs.build.outputs.image_tag`.
  **AC:** C-8.1 — a deployed build reports a release matching the verified commit.

- [X] **T031** [P] [US4] Add a deliberate error trigger for verification, guarded to non-production
  only, following the existing environment-guard pattern at `api/routes/api.php:281,307`. Covers
  both the API probe used in `quickstart.md` step 6 and a frontend control.
  **AC:** the trigger is absent from a production build — assert this in T032.

### Tests for US4

- [X] **T032** [P] [US4] Frontend unit tests (Vitest) in each app asserting the client initialises
  only when a DSN is present, that `sendDefaultPii` is false, and that the diagnostic trigger from
  T031 is not reachable in a production build.
  **AC:** C-8.4, and the T031 production-absence criterion.

---

## Phase 7: Documentation & final verification

- [X] **T033** [P] Record the data-protection arrangement in `docs/20-security-gdpr.md`: EU data
  region, processor agreement (AVV), `send_default_pii=false`, the scrubber denylist, and what is
  deliberately retained (opaque tenant and user identifiers).
  **AC:** FR-007, C-4.5.

- [X] **T034** Run `quickstart.md` steps 1–5 (no DSN required). All green.
  **AC:** C-1.1–C-1.4, C-3.1, C-3.2, C-4.1–C-4.4, C-5.1, C-5.2, C-5.3, C-5.4, C-6.1–C-6.5, C-9.1.

- [ ] **T035** BLOCKED_EXTERNAL — After owner prerequisites O1–O3, run `quickstart.md` steps 6–7 on staging. Confirm an
  API event and one event per frontend, each within 60 seconds and carrying a `release` equal to the
  deployed commit.
  **AC:** SC-001, SC-002, SC-008, SC-010.

- [X] **T036** Run `quickstart.md` step 8 and confirm the inventory and tenancy suites pass
  **without edits**.
  **AC:** C-7.3, C-10.1, C-10.2 — R1 changed nothing it was only meant to observe.

- [X] **T037** Confirm `cd api && composer quality` is green with **no new PHPStan baseline
  entries**. Compare the baseline entry count before and after; it MUST NOT increase.
  **AC:** C-10.3; Constitution XIII.

- [X] **T038** Final review gate — confirm the two properties no automated test can assert:
  (a) suite wall-clock time shows no measurable increase attributable to reporting, by comparing a
  run before and after this feature; (b) no new service, vendor, container, or hosted dependency was
  introduced — the only runtime addition is the already-installed tracker package plus
  `@sentry/nextjs`.
  **AC:** C-9.2, C-10.4.

---

## Dependencies

```
Phase 1 (T001–T003)
      ↓
Phase 2 (T004–T005)          ← blocking for everything
      ↓
  ┌───┴─────────────┬──────────────┬──────────────┐
US1 (T006–T016)   US2 (T017–T021)  US3 (T022–T027)  US4 (T028–T032)
  └───┬─────────────┴──────────────┴──────────────┘
      ↓
Phase 7 (T033–T038)
```

- **T006 blocks T012–T016** — nothing can be captured before registration.
- **T007 and T008 block T009 and T010** — middleware and queue hooks consume both.
- **T022 blocks T023–T025** — the recorder must exist first.
- **T017 blocks T018 and T019.**
- **US1–US4 are independent of one another** once Phase 2 is complete and may proceed in parallel.
- **T035 is blocked by owner prerequisites O1–O3**, not by code.

## Parallel execution notes

Tasks marked **[P]** touch distinct files. Safe parallel batches:

- **Batch A** (after T005): T007, T008, T011
- **Batch B** (after T006): T012, T013, T014, T015, T016
- **Batch C** (after T022): T024, T025 — but **not** T023, which shares a domain with T024's test
- **Batch D** (any time after Phase 2): T028, T029, T033

## Definition of done

R1 is complete when every rule in `contracts/observability-contract.md` is proven by a task above,
`composer quality` is green with no new suppressions, the inventory and tenancy suites pass
unedited, and `quickstart.md` has been executed end to end.
