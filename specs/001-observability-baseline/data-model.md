# Phase 1 Data Model: Observability Baseline (R1)

R1 introduces **no database entities, no migrations, and no persisted state**. The "model" here is
the shape of the artifacts the feature produces and consumes. Recorded so that tests can assert
against a fixed contract rather than incidental output.

## 1. Error event (outbound, produced)

Delivered to the tracker. Fields marked **required** are asserted by SC-002; an event missing any of
them fails verification.

| Field | Required | Source | Notes |
|---|---|---|---|
| `environment` | yes | `APP_ENV` | separates production from staging (FR-011) |
| `release` | yes | `SENTRY_RELEASE` | the deployed commit/tag pinned by R0 (FR-003) |
| `tags.company_id` | yes | `CurrentTenant` (read-only) | opaque; literal `none` when absent (FR-002) |
| `user.id` | yes when authenticated | auth guard | opaque identifier only — no name, no email |
| `tags.route` | yes for HTTP | route pattern, not the resolved URL | pattern avoids embedding record identifiers |
| `tags.http.method` | yes for HTTP | request | |
| `tags.job` / `tags.command` | yes for queue/console | job or command class | FR-004 |
| `exception` | yes | thrown object | message passes through the scrubber |
| `request.data` | **never** | — | removed entirely by the scrubber (D5) |
| `request.headers.Authorization`, `Cookie`, `Set-Cookie`, `X-XSRF-TOKEN` | **never** | — | removed (FR-006) |
| any key on the PII denylist | **never** | — | removed (D5) |

## 2. Critical-channel registry (inbound, consumed)

Declarative configuration read by the boot-time validator, so channels are data rather than
conditionals. Lives in `api/config/observability.php`.

```
critical_channels: [
  {
    key:          string   # stable identifier, e.g. "sms"
    label:        string   # human name used in the failure message
    config_key:   string   # dotted config path inspected, e.g. "sms.driver"
    invalid:      string[] # values that indicate a non-production implementation
    requires:     string[] # additional config paths that must be non-empty
  },
  ...
]
```

**Seeded entries** (per C3 and D9): `sms`, `payment`, `mail`, `pdf`, `storage`.

**Validation rule**: for each entry, in a production environment, the value at `config_key` MUST NOT
appear in `invalid`, and every path in `requires` MUST be non-empty. First failure raises and names
`label` and the offending `config_key`.

## 3. Degraded-path record (outbound, produced)

Written to the existing log stack — **not** to `AuditLog`, which is reserved for auditable business
mutations (Constitution VI).

| Field | Required | Notes |
|---|---|---|
| severity | yes | `warning` or above (FR-016) |
| `event` | yes | stable slug, e.g. `inventory.consumption_skipped` — searchable |
| `company_id` | yes | tenant attribution (FR-017); literal `none` when unavailable |
| `entity_type` / `entity_id` | yes | the affected record (FR-017) |
| `reason` | yes | short machine-stable cause, e.g. `no_stock_location` |

**Invariant**: emitting a degraded-path record MUST NOT change control flow. R1 instruments these
branches; repairing them belongs to R2, R6 and R8.

## 4. Configuration keys introduced

| Key | Where | Purpose |
|---|---|---|
| `SENTRY_LARAVEL_DSN` | already in `api/.env.example:62` | reused unchanged |
| `SENTRY_TRACES_SAMPLE_RATE` | already in `api/.env.example:63` | reused unchanged |
| `SENTRY_RELEASE` | **new** — api env + `compose.prod.yml` | release identity (D3) |
| `SENTRY_SAMPLE_RATE` | **new** — api env | bounds event volume (FR-010) |
| `NEXT_PUBLIC_SENTRY_DSN` | **new** — both frontends | frontend reporting (D8) |
| `NEXT_PUBLIC_SENTRY_RELEASE` | **new** — both frontends, build arg | frontend release tagging |

All are additive; absent values leave reporting inert, which is the required local/test behaviour.
