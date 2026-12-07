# 22 — Customer Intelligence Layer (Customer 360)

**Purpose:** the layer *above* CRM and automation. CRM stores customers; this layer **understands** them — computing per-customer value, behavior, health and churn risk, and turning that into recommended actions the automation engine can execute. Closing the loop: intelligence finds the risk → automation acts → attribution (doc 05 §5.9) proves the recovered euros.

All intelligence data is **derived** — computed from orders, invoices, service schedules and communications; never hand-edited, always rebuildable.

## 22.1 Data products

| Table | Contains | Nature |
|---|---|---|
| `customer_metrics` | facts: LTV, visits, averages, next expected service | upserted (one row per customer) |
| `customer_health_scores` | judgment: score, engagement level, churn risk, reasons, recommended action | upserted; transitions emit events |
| `customer_segments` (+`_members`) | groupings: system + custom segments over customers/metrics/health | dynamic membership, materialized nightly |

Compute paths: nightly `intelligence:recompute` (chunked, per tenant) **plus** incremental listeners (`InvoicePaid`, `WorkOrderCompleted`, `AppointmentBooked`, `ConsentChanged`) touching affected customers so the 360 view is never a day stale on the numbers that just changed.

## 22.2 Metric definitions (`customer_metrics`)

| Metric | Definition |
|---|---|
| **Lifetime value / total revenue** | Σ net totals of finalized invoices (credit notes subtracted, cancelled excluded) |
| **Visits** | count of distinct completed work orders (walk-in counter sales counted via direct invoices) |
| **First / last visit** | min/max completion dates |
| **Average invoice value** | LTV ÷ invoice count |
| **Most used services** | top service_types from `service_records` with counts |
| **Vehicle ownership** | active vehicles count; full ownership history from `vehicles` + transfer stamps (doc 04) |
| **Next expected service** | earliest `next_due_at` across the customer's active vehicles' `service_schedules` (+ type) |
| **Open balance** | unpaid finalized invoice remainder |

## 22.3 Health scoring (`customer_health_scores`)

**Score 0–100**, weighted (defaults; tenant-tunable later):

| Component | Weight | Signal |
|---|---|---|
| Recency | 40 | time since last visit relative to the customer's expected cadence (median own interval, fallback 12 months) |
| Frequency | 20 | visits/year vs. tenant median |
| Monetary | 15 | LTV percentile **within the tenant** (never cross-tenant) |
| Due-date response | 15 | overdue schedules; reminders sent but not converted |
| Relationship | 10 | portal account, marketing consent, active Abo, Reifenhotel set |

**Engagement level** (from recency vs. cadence): `new` → `active` → `cooling` (1–1.5× cadence) → `at_risk` (>1.5× or unanswered due dates) → `lost` (>24 months).

**Churn risk** (rule layer on top, explainable): **high** = no visit > 14 months **and** (due service unanswered **or** ≥3 reminders ignored) · **medium** = cooling + ≥1 ignored reminder or overdue HU · **low** otherwise. Every level carries machine-readable `reasons` (`no_visit_14m`, `hu_overdue_ignored`, `reminders_ignored_3`, `balance_overdue`, `subscription_cancelled`, …) rendered as German chips in the UI.

**Recommended action** (next-best-action mapping, executable one-click):

| Situation | Action |
|---|---|
| risk high + due service | enroll in recipe **R17 Churn-Rettung** ("Send service campaign") |
| risk high + LTV > 1.000 € | + personal call task for office/Meister |
| medium + seasonal segment | include in next seasonal campaign (R5/R6) |
| open balance overdue | dunning task (doc 10) |
| active + due soon | nothing — standard reminders already running (shown as "covered") |

## 22.4 Worked example (canonical fixture, evaluated 15.09.2027)

```
Kunde:               Max Müller
Lifetime Value:      4.850 €        (12 Rechnungen · Ø 404 €)
Besuche:             12             (letzter: 15.07.2026)
Top-Services:        Ölwechsel (5) · Inspektion (4) · Reifenwechsel (3)
Fahrzeuge:           VW Passat (aktiv) · Golf VI (verkauft 2024)
Nächster erwarteter Service: Ölwechsel — 15.07.2027 (überfällig)

Engagement:          at_risk        Score: 31/100
Risiko:              HOCH
Gründe:              Kein Besuch seit 14 Monaten · Ölservice überfällig, 3 Erinnerungen ohne Reaktion
Empfohlene Aktion:   Service-Kampagne senden (R17 Churn-Rettung)  [Ausführen]
```

Stored as: `customer_health_scores {score: 31, engagement: 'at_risk', churn_risk: 'high', reasons: [{code:'no_visit_14m'},{code:'reminders_ignored_3', service_type:'oil_change'}], recommended_action: {type:'run_recipe', recipe_key:'churn_rescue'}}`.

## 22.5 Customer 360 UI

- **Customer detail header strip** (Übersicht tab becomes the 360 view): LTV · Besuche · Ø-Rechnung · letzter Besuch · „Nächster Service"-chip · Engagement badge · **Risiko badge** with reasons popover and the recommended-action button (executes directly: enrolls occurrence / creates task / adds to campaign — result visible in the automation ledger).
- **Churn radar** (`kunden/risiko`): ranked list by *gefährdeter Umsatz* (LTV × risk weight), reason chips, filters (segment, risk, LTV), bulk "Kampagne senden", CSV export.
- **Dashboard widget** (owner): „Gefährdeter Umsatz: 12.400 € (8 Kunden)" → deep-links to the radar.
- Permission `customers.view` + feature flag `customer_intelligence` (plan-gated, doc 17).

## 22.6 Segments

- **System segments** (seeded, read-only definitions): Aktive Stammkunden · Abwanderungsrisiko (churn high/medium) · Reifenhotel-Kunden · Firmenkunden · Neukunden (90 Tage) · Inaktiv > 18 Monate.
- **Custom segments:** built with the same condition DSL as automation rules (doc 05 §5.5) over customer/metrics/health fields — one DSL, one evaluator.
- Uses: campaign targeting (R5/R6, one-off blasts), churn-radar filters, exports; membership materialized nightly into `customer_segment_members` with counts shown live in the editor (dry-run reuse).

## 22.7 Events & jobs

- Events: `ChurnRiskChanged(customer, from, to, reasons)` → automation trigger `intelligence.churn_risk_changed` (doc 05 catalog); `CustomerMetricsRecomputed` (internal).
- Jobs: nightly `intelligence:recompute` (upserts, chunk 500, per-tenant queue fairness) · nightly segment materializer · incremental listeners as in §22.1. Transitions fire **once** per actual change (previous value compared), never per recompute.

## 22.8 Privacy notes

Tenant-scoped percentiles only — no cross-tenant signals ever. Derived scores are included in GDPR exports (transparency, labeled "berechnete Werte") and deleted on anonymization. Scoring is deterministic and explainable by design (reason codes) — no opaque ML in v1; a learned model is a Phase 4+ option behind the same interface.

## 22.9 Acceptance highlights

- §22.4 fixture reproduces exactly (frozen clock test): metrics, score band, risk, reasons, action.
- Recompute idempotent; 10k-customer tenant completes < 5 min (seeded perf test); incremental listener updates the touched customer within one queue cycle.
- `ChurnRiskChanged` emitted exactly once per transition (repeat recompute emits nothing).
- Recommended-action button creates the R17 occurrence and it appears in the automation ledger; resulting booking → attribution row (full-loop E2E with docs 05/06).
- Segment membership matches a truth-table fixture for the DSL; system segments cannot be edited (403).
