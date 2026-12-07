# Feature Specification: Observability Baseline (R1)

**Feature Branch**: `001-observability-baseline`

**Created**: 2026-09-15

**Status**: Draft

**Input**: Roadmap unit R1 — "Observability baseline". Source of truth: approved codebase audit (2026-09-15), Constitution v1.0.0 (Principle XI), and the approved remediation roadmap.

## Context

WerkstattOS currently has no production error reporting. The error-tracking dependency is installed
and environment variables exist, but the integration is never registered, so no exception from the
API or either frontend reaches anyone. Several known defects in the system fail silently by design —
stock consumption that records success while moving nothing, a gateway that substitutes a fake
implementation when misconfigured, a tenant scope that returns unfiltered rows rather than raising.

R1 exists because blindness is what allows that class of defect to survive contact with real
workshops. It is sequenced first among the remediation units so that every later fix lands on a
system that can report its own failures.

## Clarifications

### Session 2026-09-15

Three decisions were deferred from specification because each has legal or operational consequence
and no safe default. All three are now resolved and binding for planning.

- **C1 — Personal data in error events**: use the tracker's **EU data region**, disable default PII
  capture, and apply a **scrubber that strips request bodies and known personal-data fields before
  send**. Events carry only an opaque user identifier and the tenant identifier. A processor
  agreement (AVV) with the tracker vendor is required, and the arrangement MUST be documented in the
  project's data-protection documentation. *Rationale: keeps personal data in the EU and avoids an
  Art. 44 third-country transfer assessment, without introducing self-hosted infrastructure.*

- **C2 — Behaviour on production misconfiguration**: the application **MUST refuse to boot** in a
  production environment when a production-critical channel is missing or set to a non-production
  value, and the failure MUST name the offending setting. *Rationale: a misconfigured deployment can
  then never serve traffic. The availability risk is already mitigated by the health-gated rollout
  delivered in R0, which keeps the previous container serving until the new one is healthy.*

- **C3 — Scope**: production-critical channels are **SMS, payment (Stripe), mail, PDF rendering, and
  object storage** — all five outbound dependencies. Error reporting covers **both the tenant
  application and the admin application**. *Note: the admin application is presently an empty
  scaffold and is rebuilt in a later roadmap unit; instrumenting it now was chosen deliberately so
  it is covered from its first real commit.*


## User Scenarios & Testing *(mandatory)*

### User Story 1 - An engineer learns about a production failure without a customer reporting it (Priority: P1)

Today, when a request fails in production, nothing is recorded anywhere an engineer will see. The
workshop experiences a broken screen, may or may not call support, and the team learns about it days
later without the information needed to reproduce it. After this change, an unhandled failure
produces an alert carrying enough context — which workshop, which user, which request, which release
— to reproduce and fix it without contacting the customer.

**Why this priority**: This is the core of the unit and the reason R1 is sequenced before every
other remediation. Without it, the remaining units are repaired blind.

**Independent Test**: Deploy with reporting configured, trigger a deliberate unhandled exception on
a non-production environment, and confirm the event arrives with tenant, user, request and release
context attached. Delivers value on its own even if nothing else in this spec ships.

**Acceptance Scenarios**:

1. **Given** the error tracker is configured, **When** an unhandled exception occurs during an API
   request, **Then** an event is delivered containing the tenant identifier, the authenticated user
   identifier, the request method and route pattern, and the deployed release identifier.
2. **Given** the error tracker is configured, **When** a queued job or scheduled command throws an
   unhandled exception, **Then** an event is delivered identifying the job or command and its tenant
   context.
3. **Given** a request fails validation, is unauthenticated, is unauthorized, targets a missing
   record, hits a disabled feature, or exceeds a plan limit, **When** the response is returned,
   **Then** no error event is delivered, because these are expected outcomes and not failures.
4. **Given** the error tracker is not configured in a local development environment, **When** an
   exception occurs, **Then** the application continues to function normally and no delivery is
   attempted.
5. **Given** an exception occurs, **When** the event is assembled, **Then** it contains no
   credentials, tokens, passwords, or authorization headers.

---

### User Story 2 - An operator is stopped by a misconfiguration instead of discovering it in production (Priority: P2)

A production deployment that omits or mistypes a channel setting currently starts successfully and
silently substitutes a non-functional implementation. Messages are accepted by the application and
never sent; nobody is told. After this change, a production environment missing a required setting
announces the problem immediately and unmistakably, rather than appearing healthy while doing
nothing.

**Why this priority**: This is the failure mode that hides other failures. It ranks below US1 only
because US1 is what surfaces it.

**Independent Test**: Start the application in a production-like environment with a required channel
setting removed, and confirm the configured failure behaviour occurs and is visible.

**Acceptance Scenarios**:

1. **Given** a production environment, **When** the application starts with a required
   production channel setting absent or set to a non-production value, **Then** the configured
   failure behaviour occurs and the reason names the specific setting.
2. **Given** a production environment, **When** a request would resolve a production-critical
   dependency to a fake or null implementation, **Then** that substitution does not occur silently.
3. **Given** a non-production environment, **When** the same settings are absent, **Then** the
   application starts normally with fake implementations, because that is the intended development
   behaviour.

---

### User Story 3 - A degraded code path leaves a diagnosable trace (Priority: P3)

Several paths in the system take a fallback branch when something is missing — a lookup returns
nothing, an optional dependency is absent, a step is skipped. Today these branches are silent, so
the system reports success while having done less than it claims. After this change, every such
branch records what it skipped and for which workshop and record, so the gap is discoverable.

**Why this priority**: It converts existing silent corruption into something searchable, but it
depends on US1 being in place to be useful at scale.

**Independent Test**: Exercise a known fallback branch and confirm a warning-or-above record is
produced naming the tenant and the affected record.

**Acceptance Scenarios**:

1. **Given** a code path that degrades behaviour rather than failing, **When** that branch is taken,
   **Then** a record at warning severity or above is produced identifying the tenant and the
   affected entity.
2. **Given** such a record is produced, **When** an engineer searches by tenant identifier, **Then**
   all degraded-path records for that workshop are retrievable.

---

### User Story 4 - Frontend failures are visible (Priority: P3)

Errors that occur in the browser — a render failure, an unhandled rejection, a failed request that
leaves the screen blank — are currently invisible to the team. After this change they are reported
with the same release and environment context as the API.

**Why this priority**: Valuable, but the majority of user-visible breakage in this product
originates server-side, and the frontend resilience work that pairs with it is a separate later unit.

**Independent Test**: Trigger a deliberate client-side error in a deployed non-production build and
confirm the event arrives tagged with the correct environment and release.

**Acceptance Scenarios**:

1. **Given** reporting is configured for a frontend application, **When** an unhandled client-side
   error or promise rejection occurs, **Then** an event is delivered tagged with environment and
   release.
2. **Given** a user is authenticated, **When** a client-side error is reported, **Then** the event
   carries the tenant identifier without carrying personal data beyond an opaque user identifier.

---

### Edge Cases

- **Tracker unreachable or rate-limited**: delivery failure MUST NOT affect the user-facing
  response, add perceptible latency, or raise a secondary exception.
- **Tenant context unavailable**: an exception raised before tenant context is established (during
  authentication, on a public endpoint, in a console command) MUST still be reported, with the
  tenant field explicitly marked absent rather than omitted or guessed.
- **Exception storm**: a repeated failure MUST NOT produce unbounded delivery volume; a rate or
  sampling ceiling applies.
- **Personal data inside exception payloads**: exception messages and request bodies routinely carry
  customer names, addresses and vehicle identifiers. These MUST be handled per the data-handling
  decision recorded in Assumptions.
- **Startup validation in a container orchestrator**: if the chosen failure behaviour prevents boot,
  a misconfigured deployment MUST fail visibly rather than entering a silent restart loop.
- **Test and CI environments**: reporting MUST be inert so that suites neither deliver events nor
  slow down.

## Requirements *(mandatory)*

### Functional Requirements

**Error reporting — API**

- **FR-001**: The system MUST report unhandled exceptions from API requests to an error tracker.
- **FR-002**: Reported events MUST carry tenant identifier, authenticated user identifier, request
  method, route pattern, and release identifier.
- **FR-003**: The release identifier MUST correspond to the deployed commit, so that an event maps
  to the exact verified revision that produced it.
- **FR-004**: The system MUST report unhandled exceptions from queued jobs and scheduled commands,
  identifying the job or command and its tenant context.
- **FR-005**: The system MUST NOT report expected application outcomes as errors: validation
  failures, authentication failures, authorization failures, missing records, disabled features, and
  plan-limit responses.
- **FR-006**: Reported events MUST NOT contain credentials, tokens, passwords, session identifiers,
  or authorization headers.
- **FR-007**: Events MUST be delivered to the tracker's EU data region, default personal-data
  capture MUST be disabled, and a scrubber MUST strip request bodies and known personal-data fields
  before send. The arrangement MUST be documented in the project's data-protection documentation.
  *(per C1)*
- **FR-008**: Reporting MUST be inert in automated test runs — no delivery, no added runtime.
- **FR-009**: Failure to deliver an event MUST NOT alter the user-facing response, add perceptible
  latency, or raise a secondary exception.
- **FR-010**: Event volume MUST be bounded so a repeating failure cannot produce unbounded delivery.
- **FR-011**: Events MUST be separable by environment, so non-production noise is distinguishable
  from production incidents.

**Fail-loud configuration**

- **FR-012**: The system MUST validate, at startup in production, that each of the five
  production-critical channels — SMS, payment, mail, PDF rendering, object storage — is configured
  with a real implementation. *(per C3)*
- **FR-013**: When that validation fails in a production environment, the application MUST refuse
  to boot, and the failure MUST name the specific missing or invalid setting. *(per C2)*
- **FR-014**: The system MUST NOT silently resolve a production-critical dependency to a fake or
  null implementation in a production environment.
- **FR-015**: Non-production environments MUST retain existing fake-implementation behaviour without
  additional configuration.

**Degraded-path visibility**

- **FR-016**: Every code path that degrades behaviour instead of failing MUST record the event at
  warning severity or above.
- **FR-017**: Such records MUST identify the tenant and the affected entity, so the gap is
  attributable and searchable.

**Frontend reporting**

- **FR-018**: Both the tenant application and the admin application MUST report unhandled errors
  and unhandled promise rejections to the error tracker. *(per C3)*
- **FR-019**: Frontend events MUST be tagged with environment and release, and MUST carry no
  personal data beyond an opaque user identifier and the tenant identifier.

### Key Entities

- **Error event**: a single reported failure. Carries environment, release, tenant, user, request or
  job identity, severity, and the failure itself.
- **Production-critical channel**: a configured outbound dependency whose silent absence would cause
  the application to appear healthy while failing to perform a contracted action.
- **Degraded path**: a branch that completes with reduced effect rather than raising.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of deliberately triggered unhandled API exceptions in a verification environment
  produce a retrievable event within 60 seconds.
- **SC-002**: 100% of those events carry tenant, user, request and release context; an event missing
  any of these fails verification.
- **SC-003**: 0 events are produced across a full pass of the expected-outcome scenarios in FR-005.
- **SC-004**: 0 credentials, tokens, or authorization headers appear in any event produced during
  verification, confirmed by inspecting a captured payload.
- **SC-005**: A production-like start with any one of the five required channel settings removed
  fails to boot in 100% of attempts, and the failure message names the offending setting.
- **SC-006**: A production-like start with all settings present succeeds in 100% of attempts.
- **SC-007**: Every degraded path identified in the audit produces a warning-or-above record naming
  tenant and entity when exercised.
- **SC-008**: A deliberate client-side error in each in-scope frontend produces a retrievable event
  tagged with environment and release.
- **SC-009**: The full automated test suite produces 0 delivered events and shows no measurable
  runtime increase attributable to reporting.
- **SC-010**: Given an event, an engineer can identify the exact deployed revision that produced it
  without consulting another system.

## Out of Scope

Explicitly excluded from R1, to keep the unit shippable and to avoid absorbing later roadmap units:

- **Fixing the silent failures themselves.** R1 makes them visible; repairing them belongs to R6
  (working time), R8 (stock consumption), and R2 (tenant scope). R1 MUST NOT change the behaviour of
  those paths beyond adding records.
- **Deep queue dashboards, backlog alerting, and throughput metrics.** R1 covers job *failure*
  reporting only.
- **Health-check dependency verification and post-deploy health gating** — Constitution XI's
  remaining obligation, addressed by R11 (deploy and migration safety).
- **Performance tracing, profiling, and session replay.**
- **Uptime and synthetic monitoring**, which already exist separately.
- **Frontend resilience work** — loading, empty and error states — which is R16.
- **Any change to tenant isolation**, which is R2.

## Assumptions

- The existing installed error-tracking dependency and its existing environment variables are reused.
  No new monitoring infrastructure, vendor, or self-hosted service is introduced. *(Directed by the
  product owner.)*
- The existing logging configuration and its channels are reused as the destination for
  degraded-path records; no new log aggregation system is introduced.
- The release identifier is the deployed commit revision, which the deployment pipeline already pins
  and passes to the running containers as of R0.
- "Production-critical channels" are SMS, payment, mail, PDF rendering and object storage, per C3.
- Both frontends are in scope per C3, despite the admin application currently being a scaffold.
- Tenant identifier is a non-personal opaque company identifier and is safe to attach to events.
- R0 is complete, so deployments are gated on the verified commit and a release identifier is
  meaningful.

## Dependencies

- **R0 (complete)**: supplies the verified commit identity that FR-003 and SC-010 depend on.
- No other roadmap unit is a prerequisite. R1 deliberately precedes R2.
