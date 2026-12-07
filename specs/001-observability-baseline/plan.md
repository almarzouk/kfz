# Implementation Plan: Observability Baseline (R1)

**Branch**: `001-observability-baseline` | **Date**: 2026-09-15 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/001-observability-baseline/spec.md`

## Summary

Register the already-installed error tracker, make production misconfiguration fail at boot instead
of degrading silently, and give degraded code paths a searchable trace. No new monitoring
infrastructure is introduced: the plan reuses `sentry/sentry-laravel` (installed, `4.27.0`, present
in `vendor/`), the existing `SENTRY_LARAVEL_DSN` / `SENTRY_TRACES_SAMPLE_RATE` environment
variables, the existing `config/logging.php` channels, and the release identity that R0 already pins
to the verified commit.

**Correction to the audit's stated mechanism.** The audit reported that `ProblemJsonRenderer`
suppresses the default report path. Verified against the code, that is not the cause:
`ProblemJsonRenderer::render()` returns `null` for non-problem+json requests
(`app/Exceptions/ProblemJsonRenderer.php:20-22`), and in Laravel 12 a `render` callback does not
affect the *reporting* pipeline at all — `Integration::handles()` registers a separate `reportable`
callback (`vendor/sentry/sentry-laravel/src/Sentry/Laravel/Integration.php:58-62`). The actual cause
is simply that Sentry is never registered anywhere. Same net effect, smaller fix: the existing
renderer is left untouched.

## Technical Context

**Language/Version**: PHP 8.4 (API), TypeScript 5 / Node 20 (frontends)

**Primary Dependencies**: Laravel 12; `sentry/sentry-laravel ^4.27` (installed, unregistered);
`@sentry/nextjs` (to be added) for Next.js 16 apps

**Storage**: No new persistence. Error events leave the system; degraded-path records use existing
log channels.

**Testing**: Pest (API), Vitest (frontends). Reporting inert under test.

**Target Platform**: Linux containers, Docker Compose on a single VPS

**Project Type**: Monorepo — Laravel API + two Next.js applications

**Performance Goals**: Event delivery MUST NOT add perceptible request latency; delivery is
asynchronous and failure-tolerant (FR-009).

**Constraints**: EU data region mandatory (C1). No new infrastructure (product-owner directive).
R1 MUST NOT alter the behaviour of the silent-failure paths it instruments — only add records.

**Scale/Scope**: 5 production-critical channels, 2 frontends, ~4 known degraded paths.

## Constitution Check

*GATE: evaluated before Phase 0 and re-evaluated after Phase 1 design.*

| Principle | Obligation for R1 | Verdict |
|---|---|---|
| **XI. Production Is Observable** | This unit implements it: reporting registered and verified; fail-loud config; degraded branches log with tenant + entity | **Satisfied** — R1 is the implementation |
| **I. Tenant Isolation** | Attaching tenant identity to the error scope MUST NOT establish, retain, or leak tenant context; scope MUST be cleared per request/job | **Constrained** — see Risk R-1 |
| **VI. Auditability** | Log records are diagnostics, not audit records; MUST NOT be presented as the audit trail | **Satisfied** — separate channel, no `AuditLog` writes |
| **IX. Production Parity** | R1 adds no DB-enforced behaviour; parity harness is R3's deliverable and MUST NOT regress | **Satisfied** — R1 tests are config/unit level |
| **VII. API Contracts** | R1 adds no routes and changes no response shape | **Satisfied** — `ProblemJsonRenderer` untouched |
| **X. Frontend & Backend Ship Together** | Frontend reporting ships in the same unit as API reporting | **Satisfied** — both in scope per C3 |
| **XII. Backward Compatibility** | Config keys are additive; no persisted enum or contract change | **Satisfied** |
| **XIII. Code Quality** | No new static-analysis suppressions; declared dependency finally used | **Satisfied** — reduces the "declared but unused" gap |

**Gate result: PASS.** No violations requiring justification; Complexity Tracking is therefore empty.

### Risks carried

- **R-1 (tenant scope leak)**: Sentry scope is process-global. In a queue worker, a scope set for one
  job could bleed into the next. Mitigation: set tenant tags inside a scoped callback or clear on job
  completion, and assert isolation in a test. This is *adjacent to* R2 but does not depend on it —
  R1 must not itself introduce a leak.
- **R-2 (boot refusal)**: C2 makes production refuse to boot on misconfiguration. If the validator is
  wrong, it takes the application down. Mitigation: validation runs only when
  `app()->environment('production')`, is covered by tests for both directions, and R0's health-gated
  rollout keeps the previous container serving until the new one is healthy.
- **R-3 (PII leakage)**: exception messages routinely embed customer data. Mitigation: `before_send`
  scrubber plus `send_default_pii => false`, with a test asserting a crafted event is stripped.

## Project Structure

### Documentation (this feature)

```text
specs/001-observability-baseline/
├── spec.md
├── plan.md               # this file
├── research.md           # Phase 0 — decisions and rejected alternatives
├── data-model.md         # Phase 1 — event and config shapes (no DB entities)
├── quickstart.md         # Phase 1 — how to verify R1 end to end
├── contracts/
│   └── observability-contract.md
├── checklists/
│   └── requirements.md
└── tasks.md              # Phase 2 — /speckit-tasks output
```

### Source Code (repository root)

```text
api/
├── bootstrap/app.php                                   # register Integration::handles()
├── config/
│   ├── sentry.php                                      # NEW — published + configured
│   └── observability.php                               # NEW — critical-channel registry
├── app/
│   ├── Providers/AppServiceProvider.php                # boot-time validation; gateway bindings
│   └── Support/Observability/
│       ├── ScrubSentryEvent.php                        # NEW — before_send scrubber
│       ├── SentryContext.php                           # NEW — tenant/user/release tagging
│       ├── ValidateProductionConfiguration.php         # NEW — fail-loud validator
│       └── DegradedPath.php                            # NEW — uniform warning recorder
├── app/Http/Middleware/AddSentryContext.php            # NEW — per-request scope tagging
└── tests/
    ├── Unit/Observability/                             # scrubber, validator, degraded recorder
    └── Feature/Observability/                          # registration, ignore list, scope isolation

apps/web/
├── instrumentation.ts / instrumentation-client.ts      # NEW — @sentry/nextjs init
├── sentry.server.config.ts                             # NEW
└── next.config.ts                                      # release + env wiring

apps/admin/                                             # same three files as apps/web

docker/production/
├── compose.prod.yml                                    # pass SENTRY_RELEASE / DSN to containers
└── .env.example (api/.env.example)                      # document new keys

docs/20-security-gdpr.md                                # record the EU-region + AVV arrangement
```

**Structure Decision**: No new packages or services. Backend observability concerns are grouped
under `api/app/Support/Observability/` because they are cross-cutting infrastructure rather than
domain logic (Constitution XIII keeps domain rules in `app/Domain/`). Frontend wiring follows the
framework's standard instrumentation hooks rather than a custom abstraction.

## Phase 0 — Research

Output: [research.md](./research.md). Resolves how to register the SDK on Laravel 12, how to obtain
an EU-region DSN, how release identity flows from R0's pinned commit into a running container, how
to suppress expected exceptions, and how to keep reporting inert in tests. No open unknowns remain.

## Phase 1 — Design

Outputs: [data-model.md](./data-model.md) (error-event shape, critical-channel registry shape),
[contracts/observability-contract.md](./contracts/observability-contract.md) (the guarantees R1 must
uphold, stated as assertable rules), [quickstart.md](./quickstart.md) (end-to-end verification
procedure a reviewer can run).

**Post-design Constitution re-check: PASS.** The design adds no route, no persisted entity, and no
change to tenant-scoping behaviour. The one principle under tension (I) is handled by R-1's
mitigation and is covered by an explicit test rather than left to review.

## Complexity Tracking

No constitution violations. Section intentionally empty.
