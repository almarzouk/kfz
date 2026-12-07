# 17 — SaaS Pricing Model

Per-workshop (tenant) tiering — not per-seat as primary axis (owners hate seat math; generous user caps instead). Monthly, cancellable monthly; annual = 2 months free. All prices net (zzgl. USt.), self-service checkout via Stripe (card/SEPA), 14-day trial without payment method.

## 17.1 Tiers

| | **Starter** 99 €/mo | **Professional** 199 €/mo ⭐ | **Enterprise** 349 €/mo |
|---|---|---|---|
| Annual (–2 mo) | 990 €/yr | 1.990 €/yr | 3.490 €/yr |
| Target | 1–3 people, digitize basics | 3–12 people, full retention machine | 10–20+, multi-location, API |
| **Users** | 3 | 10 | 25 incl. (+12 €/user) |
| **Locations** | 1 | 1 | up to 3 |
| Vehicles/customers | unlimited (fair use) | unlimited | unlimited |
| CRM + Fahrzeuge + Aufträge + Board | ✔ | ✔ | ✔ |
| Dialogannahme + PDF | ✔ | ✔ | ✔ |
| QR system (Fahrzeug/Auftrag/Lager/Badge) | ✔ | ✔ | ✔ |
| Zeiterfassung + Kiosk | ✔ | ✔ | ✔ |
| Rechnungen + E-Rechnung (ZUGFeRD/XRechnung) | ✔ | ✔ | ✔ |
| DATEV-Export | ✔ | ✔ | ✔ |
| **Automation** | Recipes only (HU, Öl, Radschrauben, Zahlungserinnerung), **150 sends/mo**, email only | Full builder, all recipes, **1.000 sends/mo**, email+SMS+WhatsApp | Builder, **5.000 sends/mo**, all channels, webhooks |
| **Customer portal** | – (approval deep links only) | ✔ full portal + online booking | ✔ + white-label domain |
| Plantafel | – | ✔ | ✔ |
| Lager + Reifenhotel | Lager basic | ✔ full | ✔ full |
| Werkstatt-Abos (customer subscriptions) | – | ✔ | ✔ |
| **AI assistant** | – | **300 actions/mo** (F1/F3/F6) | **1.500 actions/mo** (all features) |
| Advanced reports | – | ✔ | ✔ + export API |
| Custom roles | defaults only | ✔ | ✔ |
| API access | – | – | ✔ |
| Support | E-Mail | E-Mail + Telefon | Priorität + Onboarding-Manager |

Notes: "sends" = automation-triggered messages (manual messages unmetered). SMS/WhatsApp carry usage pricing on top: SMS 0,09 €, WhatsApp 0,08 € + Meta conversation fees — billed monthly as metered Stripe line (cost ~50–60 % of that → margin covers infra). AI action = one accepted generation; overage packs 10 €/200 actions.

## 17.2 Enforcement

Plan limits live in `plans.limits` (+ per-tenant `limits_override`); middleware/services check counters from `usage_metrics`. Soft-warn at 80 %, hard-stop + upsell dialog at 100 % (automation sends queue-pause rather than drop, owner notified). Feature availability via plan_features matrix (doc 12). Downgrade rules: blocked while over new limits (guided cleanup), data never deleted.

## 17.3 Launch offers

- **Founding-Werkstatt (Emsland, first 25):** Professional at –50 % for 12 months + free data import + on-site onboarding. In exchange: reference/logo permission + monthly feedback call.
- Migration credit: 3 months –25 % when switching from a paid competitor (proof).
- Innung/partner referral: 1 month free both sides.

## 17.4 Unit economics sanity

Professional tenant: infra+messaging+AI COGS ≈ 15–30 €/mo → ~85 % gross margin. Break-even ops (2 founders + 1 dev + hosting ≈ 25 k€/mo all-in) ≈ **140–160 Professional tenants**. CAC via founder sales ≈ 300–600 € → payback < 4 months. Churn target < 1,5 %/mo after month 3 (automation ROI widget is the retention weapon).
