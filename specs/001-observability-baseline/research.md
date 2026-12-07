# Phase 0 Research: Observability Baseline (R1)

All questions below were resolved against the installed code, not documentation from memory.
No `NEEDS CLARIFICATION` items remain.

## D1 — How is the SDK registered on Laravel 12?

**Decision**: add `\Sentry\Laravel\Integration::handles($exceptions);` inside the existing
`->withExceptions(...)` closure in `api/bootstrap/app.php`.

**Evidence**: `vendor/sentry/sentry-laravel/src/Sentry/Laravel/Integration.php:58-62` —
`handles()` registers `$exceptions->reportable(...)`, which is the *reporting* pipeline.

**Consequence**: the existing `$exceptions->render(...)` registration for `ProblemJsonRenderer` is
the *rendering* pipeline and is unrelated. It is left untouched, and the audit's claim that it
suppresses reporting is superseded (see plan Summary).

**Rejected**: writing a custom `report()` handler — reimplements what the package provides and would
need maintaining against SDK changes.

## D2 — How is the EU data region selected?

**Decision**: region is a property of the **DSN**, issued by the vendor when the project is created
in the EU region (`…ingest.de.sentry.io/…`). No code change selects it.

**Consequence**: this is an account/provisioning action, not an implementation task — it must be
done before the DSN is set in production, and it must be recorded in `docs/20-security-gdpr.md`
together with the processor agreement (AVV). A task exists for the documentation; provisioning the
EU project and signing the AVV are owner actions and are called out as prerequisites.

**Rejected**: self-hosting — explicitly excluded by the "no new infrastructure" directive.

## D3 — Where does the release identifier come from?

**Decision**: `SENTRY_RELEASE` environment variable, populated from the image tag the deployment
already computes.

**Evidence**: R0 pins staging to `${{ github.sha }}` and production to the release tag
(`.github/workflows/deploy.yml:130,154`), and exports `IMAGE_TAG` into the deploy script
(`:131,155`). Passing that same value through `compose.prod.yml` into the containers gives an
identifier that maps an event to the exact verified revision, satisfying FR-003 and SC-010.

**Rejected**: deriving the release inside the container via `git describe` — the production image
contains no git metadata.

## D4 — How are expected outcomes kept out of the tracker (FR-005)?

**Decision**: `ignore_exceptions` in `config/sentry.php`, listing the exception classes that
represent expected outcomes.

**Evidence**: supported key, documented at `vendor/sentry/sentry-laravel/config/sentry.php:56-57`;
underlying support confirmed via `Options::setIgnoreExceptions()`.

**Classes to ignore** (each traced to an existing branch in `ProblemJsonRenderer`):
`Illuminate\Validation\ValidationException`, `Illuminate\Auth\AuthenticationException`,
`Illuminate\Auth\Access\AuthorizationException`, `Spatie\Permission\Exceptions\UnauthorizedException`,
`Symfony\Component\HttpKernel\Exception\NotFoundHttpException`,
`Illuminate\Database\Eloquent\ModelNotFoundException`, `App\Exceptions\FeatureDisabledException`,
`App\Exceptions\UsageLimitExceededException`.

**Explicitly NOT ignored**: `App\Support\Tenancy\Exceptions\TenantContextMissing` — a missing tenant
context is a defect, not an expected outcome, and R2 depends on seeing it.

**Rejected**: filtering by HTTP status in `before_send` — status is assigned during rendering, which
runs independently of reporting, so it is not reliably available.

## D5 — How is personal data stripped (C1, FR-006, FR-007)?

**Decision**: two layers. `send_default_pii => false` stops the SDK attaching user IP, cookies and
request bodies by default. A `before_send` callable then removes anything remaining.

**Evidence**: `before_send` is wrapped and honoured at
`vendor/sentry/sentry-laravel/src/Sentry/Laravel/ServiceProvider.php:335`; `send_default_pii` is a
supported key; `Options::setBeforeSendCallback()` confirmed.

**Scrubber removes**: request body/payload entirely; `Authorization`, `Cookie`, `Set-Cookie`,
`X-XSRF-TOKEN` headers; any key matching a denylist (`password`, `token`, `secret`, `api_key`,
`dsn`, `iban`, `bic`, `vin`, `email`, `phone`, `first_name`, `last_name`, `street`, `address`).

**Retained deliberately**: opaque `company_id` and `user_id`, route pattern, HTTP method, release,
environment. These are non-personal and are required by FR-002.

**Rejected**: relying on `send_default_pii => false` alone — it does not cover data embedded in
exception *messages* or in custom context.

## D6 — How does tenant context reach the event without leaking (R-1)?

**Decision**: tag the Sentry scope from `CurrentTenant` at two points — an HTTP middleware ordered
after `SetTenantContext`, and a queue job-processing hook — and clear the scope when the
request/job ends.

**Constraint**: the tagger MUST only *read* `CurrentTenant`; it MUST NOT call `set()` or
`applyDatabaseContext()`. Where tenant context is absent (public endpoints, console commands,
pre-authentication failures), the tag is written as the literal `none` rather than omitted, so
"no tenant" is distinguishable from "tagging broken" (spec Edge Cases).

**Rejected**: reading the tenant inside `before_send` — by then the worker may have moved on, which
is exactly the leak R-1 warns about.

## D7 — How is reporting kept inert in tests (FR-008, SC-009)?

**Decision**: leave `SENTRY_LARAVEL_DSN` empty in `api/phpunit.xml`. With no DSN the SDK does not
transmit. Tests that need to assert *what would have been sent* capture events via an in-memory
`before_send` spy rather than a network call.

**Rejected**: conditionally skipping registration in the testing environment — that would leave the
registration itself untested, which is the exact defect R1 exists to fix.

## D8 — How do the frontends report?

**Decision**: `@sentry/nextjs`, initialised through the framework's standard instrumentation hooks,
in both `apps/web` and `apps/admin` (per C3).

**Configuration**: DSN from `NEXT_PUBLIC_SENTRY_DSN`, release from `NEXT_PUBLIC_SENTRY_RELEASE`
(same value as the API's `SENTRY_RELEASE`, passed as a Docker build argument alongside the existing
`NEXT_PUBLIC_API_URL` build args at `.github/workflows/deploy.yml:91-92,105-106`),
`sendDefaultPii: false`.

**Rejected**: a hand-rolled `window.onerror` reporter — misses unhandled promise rejections, React
error boundaries and source-map symbolication, for no saving.

## D9 — Which channels are production-critical, and how is each detected (C3)?

| Channel | Silent-fake evidence today | Production expectation |
|---|---|---|
| SMS | `config/sms.php:4` defaults to `fake`; `AppServiceProvider:48-54` binds `FakeSmsGateway` unless driver is `seven_io` | driver is `seven_io` and credentials present |
| Payment | `AppServiceProvider:40-46` binds `FakeStripeBillingGateway` when `billing.stripe.fake` | fake flag off and Stripe key present |
| Mail | `config/mail.php:17` default mailer is `log` | mailer is not `log` or `array` |
| PDF rendering | Gotenberg base URL configurable | URL configured |
| Object storage | S3/MinIO disk configuration | disk configured with credentials |

**Decision**: express this as a declarative registry in `config/observability.php` so the validator
iterates data rather than hard-coding conditionals, and so adding a channel later is a config edit.

## D10 — Which degraded paths are instrumented in R1?

Only paths that already exist and already degrade. R1 adds records and changes **no** behaviour
(spec Out of Scope).

| Path | Evidence | Record |
|---|---|---|
| Work-order parts consumption skipped when no stock location resolves | `app/Domain/.../ConsumeWorkOrderParts.php:39-44` — falls back to `null`, `continue`s, yet completion still stamps consumed | warning: tenant, work order, item |
| SMS resolved to fake outside production | `AppServiceProvider:48-54` | warning at resolution in non-production; boot failure in production |
| Payment gateway resolved to fake outside production | `AppServiceProvider:40-46` | as above |
| Tenant scope applied with no context | `app/Models/Concerns/BelongsToCompany.php:15-17` — returns unfiltered | warning only. **Behaviour is NOT changed here**; making it fail closed is R2's task |

## Prerequisites outside the codebase

These are owner actions that must complete before production configuration is valid. They are not
implementation tasks and cannot be done by a coding agent:

1. Create the tracker project in the **EU region** and obtain the DSN.
2. Execute the processor agreement (**AVV**) with the vendor.
3. Set `SENTRY_LARAVEL_DSN`, `NEXT_PUBLIC_SENTRY_DSN` and `SENTRY_RELEASE` in the deployment secrets.
