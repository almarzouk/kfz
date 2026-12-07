# 07 — Automotive Subscription System (Werkstatt-Abos)

**Purpose:** recurring revenue *for the workshop* (distinct from our SaaS billing, doc 17): Ölwechsel-Abo, Reifenservice-Abo, Wäsche-Abo, Inspektions-Abo. Differentiator almost no small-shop software offers.

## 7.1 Model

- `subscription_products` (per tenant): name, description, price_cents, billing interval (monthly/yearly), included entitlements (list of `{service_type, qty per period, fair-use note}`), terms text, active flag, `cancellation_notice_days` (default 30, monthly cancellable recommended default).
- `customer_subscriptions`: customer, vehicle (optional binding), product snapshot (price/entitlements copied at sale — product edits don't mutate running contracts), status (`active`, `paused`, `past_due`, `cancelled`, `ended`), started_at, current_period_start/end, cancel_at, payment method ref.
- `subscription_redemptions`: subscription, entitlement key, work_order_item_id, redeemed_at — consumption tracking; work-order UI shows "Im Abo enthalten → 0,00 €" line item with strike-through value.
- `subscription_invoices`/payments: generated per period (doc 10 billing documents with type `subscription_invoice`), payment via SEPA mandate.

## 7.2 Payments

- v1 (Phase 2): **Stripe Billing connected per tenant?** No — too heavy. v1 = **SEPA-Lastschrift via GoCardless or Stripe on OUR platform account is out**; instead: subscription engine generates the periodic invoice + SEPA XML export (pain.008) for the tenant's own bank, or manual/standing-order marking. Pragmatic, zero PSP onboarding.
- Phase 3/4: Stripe Connect (Standard accounts) per tenant → automatic card/SEPA collection, dunning webhooks. Architecture keeps a `payment_provider` abstraction so v1 "manual/SEPA-export" and later "stripe_connect" coexist.

## 7.3 Lifecycle & automation hooks

- Sale: office picks product + customer (+ vehicle), captures mandate data (IBAN, mandate reference, signature via portal link) → active.
- Renewal job (daily): rolls periods, creates period invoice, emits `SubscriptionRenewed` / `SubscriptionPaymentDue`.
- Dunning: unpaid period → `past_due` → recipe-driven reminders → auto-pause after X days (tenant setting).
- Cancellation: in-house or **portal Kündigungsbutton (§312k BGB — legally required for consumer online contracts)**; confirmation email with end date; `SubscriptionCancelled` event → win-back recipe (Phase 3).
- Usage: redeeming more than entitled prompts upsell dialog; unused entitlements policy per product (expire/carry-over flag).
- Reminders: "Ihr Abo enthält noch 1 Wäsche diesen Monat" (engagement recipe, Phase 3).

## 7.4 Example products (seed templates)

| Product | Price | Entitlements |
|---|---|---|
| Ölwechsel-Abo | 19 €/Monat | 1× Ölwechsel inkl. Standardöl ≤5 L pro 12 Monate, Prioritätstermin |
| Reifen-Rundum | 12 €/Monat | 2× Radwechsel/Jahr, Einlagerung, 1× Auswuchten |
| Glanz-Abo (Autopflege) | 29 €/Monat | 2× Außenwäsche/Monat, 1× Innenreinigung/Quartal |
| Sorglos-Inspektion | 24 €/Monat | jährliche Inspektion nach Herstellervorgabe, HU-Organisation |

## 7.5 Reporting

MRR per tenant (their Abo revenue), active subs, churn, redemption rates, profitability hint (redeemed value vs. price).

## 7.6 Acceptance highlights

- Product edits never change running contracts (snapshot proven by test).
- Period roll is idempotent (re-running the daily job creates no duplicate invoices).
- Kündigungsbutton flow produces confirmation with correct end date per notice period.
- Redemption in work order marks the item 0,00 € with reference; over-redemption blocked with clear message.
