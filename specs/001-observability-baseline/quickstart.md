# Quickstart: Verifying Observability Baseline (R1)

How a reviewer confirms R1 actually works. Run top to bottom; each step names the contract rule it
proves. Steps 1–5 need no tracker account.

## Prerequisites

- Owner actions from `research.md` complete for the production check only (steps 6–7): EU-region
  project created, AVV signed, secrets set. Steps 1–5 run locally with no DSN.

## 1. Reporting is registered (C-1)

```bash
cd api && ./vendor/bin/pest tests/Feature/Observability
```

Expect: registration, queue, and console capture tests pass. These use an in-memory `before_send`
spy — no network.

## 2. Nothing is reported that shouldn't be (C-3)

```bash
cd api && ./vendor/bin/pest tests/Feature/Observability/IgnoredExceptionsTest.php
```

Expect: zero captured events across all eight expected-outcome cases; `TenantContextMissing` **is**
captured.

## 3. Scrubbing works (C-4)

```bash
cd api && ./vendor/bin/pest tests/Unit/Observability/ScrubSentryEventTest.php
```

Expect: a crafted event carrying an `Authorization` header, a request body, and every denylisted key
emerges with all of them removed and `company_id` / `release` intact.

## 4. Misconfiguration refuses to boot (C-6)

```bash
cd api && ./vendor/bin/pest tests/Feature/Observability/ProductionConfigurationTest.php
```

Expect: five failing cases (one per channel) each raising with the channel and key named; one
all-valid case booting cleanly; one non-production case booting with fakes.

Manual confirmation of the real boot path:

```bash
cd api && APP_ENV=production SMS_DRIVER=fake php artisan about
```

Expect: non-zero exit, message naming `sms` and `sms.driver`. **Do not run against a live database.**

## 5. Suite stays inert (C-9)

```bash
cd api && composer quality
```

Expect: green, zero delivered events, no new PHPStan suppressions (C-10.3).

## 6. End-to-end API capture (C-1, C-2) — needs a DSN

On staging, with `SENTRY_LARAVEL_DSN` and `SENTRY_RELEASE` set:

```bash
curl -i https://<staging-api>/api/v1/_diagnostics/boom
```

> The probe route is added **only** under the existing `local`/`testing` environment guard pattern
> already used at `api/routes/api.php:281,307`, plus staging. It MUST NOT exist in production.

Expect within 60 seconds (SC-001): one event, carrying `environment=staging`, `release` equal to the
deployed commit SHA, `tags.company_id`, `tags.route`. Confirm by opening the event and checking that
`release` matches the `IMAGE_TAG` the deploy exported (SC-010).

## 7. End-to-end frontend capture (C-8) — needs a DSN

In a deployed staging build of each app, trigger the deliberate error control, then confirm one
event per app tagged with matching `environment` and `release`.

## 8. Degraded paths (C-7)

```bash
cd api && ./vendor/bin/pest tests/Unit/Observability/DegradedPathTest.php
```

Then confirm C-7.3 — behaviour unchanged — by running the inventory and tenancy suites:

```bash
cd api && ./vendor/bin/pest tests/Feature/Inventory tests/Tenancy
```

Expect: green with no assertion changes. If any inventory or tenancy test needed editing to pass,
R1 has changed behaviour it was not allowed to change — stop and review.

## Reviewer sign-off

R1 is done when every rule in `contracts/observability-contract.md` is either proven by a step above
or explicitly waived in writing with a reason.
