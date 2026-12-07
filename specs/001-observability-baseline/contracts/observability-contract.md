# Contract: Observability Baseline (R1)

The guarantees R1 must uphold, written as assertable rules. Each maps to a requirement in `spec.md`
and is exercised by a task in `tasks.md`. This is the checklist a reviewer verifies against.

## C-1 Reporting is registered

- **C-1.1** An unhandled exception raised during an API request results in exactly one captured
  event. *(FR-001)*
- **C-1.2** An unhandled exception in a queued job results in one captured event tagged with the job
  class. *(FR-004)*
- **C-1.3** An unhandled exception in a scheduled command results in one captured event tagged with
  the command. *(FR-004)*
- **C-1.4** Registration is active in the same code path production uses — not behind a
  test-only or environment-only branch. *(D7)*

## C-2 Events carry required context

- **C-2.1** Every captured event carries non-empty `environment`, `release`, and `tags.company_id`.
  *(FR-002, FR-011)*
- **C-2.2** `tags.company_id` equals the acting tenant when tenant context exists, and the literal
  `none` when it does not — never absent, never guessed. *(spec Edge Cases)*
- **C-2.3** `release` equals the deployed revision identifier, so an event maps to one commit.
  *(FR-003, SC-010)*
- **C-2.4** For HTTP events, `tags.route` is the route *pattern*, not a URL containing identifiers.

## C-3 Expected outcomes are never reported

- **C-3.1** Each of these produces **zero** events: validation failure, authentication failure,
  authorization failure, permission failure, missing model, missing route, disabled feature,
  plan-limit exceeded. *(FR-005, SC-003)*
- **C-3.2** `TenantContextMissing` **is** reported — it is a defect, not an expected outcome. *(D4)*

## C-4 No secrets or personal data leave the system

- **C-4.1** A captured event contains no `Authorization`, `Cookie`, `Set-Cookie`, or `X-XSRF-TOKEN`
  header. *(FR-006, SC-004)*
- **C-4.2** A captured event contains no request body under any key. *(D5)*
- **C-4.3** Given a crafted payload containing each denylisted key, none survives into the event.
- **C-4.4** `send_default_pii` resolves to `false`. *(C1)*
- **C-4.5** The configured DSN targets the EU data region in production. *(C1 — verified by
  inspection of the deployment secret, not by code)*

## C-5 Reporting never degrades the request

- **C-5.1** A tracker that is unreachable, erroring, or rate-limiting does not change the HTTP
  status or body returned to the caller. *(FR-009)*
- **C-5.2** A delivery failure does not raise a secondary exception.
- **C-5.3** With no DSN configured, the application functions normally and attempts no delivery.
  *(spec US1/AC4)*
- **C-5.4** Event volume is bounded: a configurable sample rate is applied, so a repeating failure
  cannot produce unbounded delivery. *(FR-010)*

## C-6 Production misconfiguration refuses to boot

- **C-6.1** In a production environment, with any one of the five critical channels invalid, boot
  fails. *(FR-012, FR-013, SC-005)*
- **C-6.2** The failure message names the channel and the offending config key. *(FR-013)*
- **C-6.3** In a production environment with all five valid, boot succeeds. *(SC-006)*
- **C-6.4** In a non-production environment, missing channels do **not** prevent boot and fake
  implementations remain available. *(FR-015)*
- **C-6.5** In production, resolving a production-critical dependency never returns a fake or null
  implementation. *(FR-014)*

## C-7 Degraded paths are traceable

- **C-7.1** Each instrumented degraded path emits one warning-or-above record when taken.
  *(FR-016, SC-007)*
- **C-7.2** Each record carries tenant and affected entity. *(FR-017)*
- **C-7.3** Instrumentation changes no control flow — the same inputs produce the same outputs and
  the same persisted state as before R1. *(spec Out of Scope)*

## C-8 Frontends report

- **C-8.1** An unhandled error in `apps/web` produces an event tagged with environment and release.
  *(FR-018)*
- **C-8.2** An unhandled promise rejection in `apps/web` produces an event.
- **C-8.3** The same holds for `apps/admin`. *(C3)*
- **C-8.4** Frontend events carry no personal data beyond opaque user and tenant identifiers.
  *(FR-019)*

## C-9 Tests stay inert and fast

- **C-9.1** A full suite run delivers zero events. *(FR-008)*
- **C-9.2** No measurable runtime increase is attributable to reporting. *(SC-009)*

## C-10 Scope is respected

- **C-10.1** No route is added or changed; response shapes are unchanged. *(Constitution VII)*
- **C-10.2** No change to tenant-scoping behaviour. *(R2 owns that; Constitution I)*
- **C-10.3** No new static-analysis suppressions are added. *(Constitution XIII)*
- **C-10.4** No new infrastructure, service, or vendor beyond the already-installed tracker.
