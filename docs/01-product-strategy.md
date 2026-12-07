# 01 — Product Strategy

## 1. Vision

**WerkstattOS (codename — brand TBD) is the operating system for independent German car workshops.** It does not just document work that already happened (like classic Werkstattsoftware) — it actively runs the business: it brings customers back on its own, moves every repair through a defined pipeline, tracks every hour and every part, and turns each completed service into the next booked appointment. The end state is **a self-driving customer retention and workshop management platform**: it understands each customer (doc 22), acts on that understanding automatically (doc 05), and proves the resulting revenue in euros (doc 05 §5.9).

Long-term picture (5 years): every small workshop in Germany can run with the software sophistication of a franchise chain — automated retention, a premium digital customer experience, live business KPIs — for the price of one hour of billed labor per month.

**North-star metric:** *automation-attributed revenue per tenant per month* — euros of revenue from appointments that were booked via an automated reminder/campaign. This number is shown to the workshop owner on their dashboard ("Die Automatisierung hat diesen Monat 2.340 € Umsatz zurückgeholt") and is our single most important churn defense: as long as the number is a multiple of the subscription price, cancelling is irrational.

## 2. The core insight

A workshop's biggest untapped asset is its **existing customer file**. Industry rule-of-thumb: an active customer is worth ~300–600 €/year in workshop revenue (inspection, oil, brakes, tires, HU). Independent workshops lose customers not to bad work but to **silence** — nobody reminds the customer that the HU is due, that the oil interval passed, that winter tires should go on. Chains (ATU, pitstop, Vergölst) and Vertragswerkstätten have CRM machines for this; the 1–20-employee freie Werkstatt has a paper calendar and good intentions.

Every module in WerkstattOS exists to feed this loop:

```
Service performed → recorded structured (vehicle, type, date, km)
      → future due-date computed → automated reminder sequence
      → online booking → new work order → service performed → …
```

## 3. Unique Selling Proposition

> **"Die einzige Werkstattsoftware, die dir aktiv Umsatz bringt, statt nur Rechnungen zu schreiben."**
> The only workshop software that actively generates revenue instead of just writing invoices.

Four pillars, in priority order:

1. **Customer Lifecycle Automation** — the Zapier-like engine (doc 05). Oil-change, HU/TÜV, seasonal tire, brake-fluid, inactivity reminders run out of the box with German templates. Measurable: attributed bookings and revenue.
2. **Premium customer experience** — customer portal with photo-documented repair approvals, digital vehicle handover PDF, online booking, invoices. The workshop looks like a brand, not a shed. (This is a selling point *to the workshop's customers*, which makes it a selling point to the workshop.)
3. **Shop-floor-first operations** — QR codes on vehicles, work orders, parts and employee badges; mobile-first Dialogannahme with damage marking and signature; time tracking that satisfies the BAG "Stechuhr" ruling. Built for dirty hands and phones, not for a Windows PC in the office.
4. **Modern SaaS delivery** — browser-based, no installation, no "Update-CD", monthly cancellable, live dashboards, AI assistance for writing repair descriptions and estimates.

## 4. Positioning statement

> For **independent KFZ-Werkstätten, Reifenservice and Autopflege businesses with 1–20 employees** who lose revenue to forgotten service intervals and drown in paperwork, **WerkstattOS** is a **workshop operating system** that automates customer retention and the entire repair workflow. Unlike **Werbas, Loco-Soft and other desktop-era DMS**, it is cloud- and mobile-first, includes a customer portal, and pays for itself with measurable, automation-attributed revenue.

Positioning axes:

| Axis | Incumbent DMS | Chains' internal tools | **WerkstattOS** |
|---|---|---|---|
| Deployment | Windows/on-prem, per-seat licenses | proprietary | Cloud SaaS, per-workshop tiers |
| Focus | documentation & invoicing | retention marketing | **retention + operations, one system** |
| Mobile / shop floor | weak | n/a | **first-class (QR, PWA)** |
| Customer-facing | none / PDF by email | apps | **portal + approvals + booking** |
| Automation | none / mail-merge letters | central CRM teams | **self-service automation builder + recipes** |

## 5. Why workshops will pay monthly

The pitch is ROI arithmetic, not features:

- **Retention:** one automation-recovered customer visit ≈ 250–450 € revenue (≈ 100–200 € gross margin). If reminders bring back **2–3 extra visits per month** — conservative for a file of 800+ customers — the Professional plan (199 €) returns 3–6× its cost. The dashboard proves it monthly.
- **Time:** Dialogannahme + auto-generated KVA/invoice texts + DATEV export save the office 30–60 min/day. At 35 €/h internal cost, that alone is 250–500 €/month.
- **Approval speed:** photo-based digital approvals ("Bremsen vorne 4 mm — hier freigeben") convert extra work that phone-tag loses. Industry experience with Dialogannahme tools: +10–20 % Auftragswert. Even +5 % on 30 k€ monthly revenue = 1.500 €.
- **Compliance dragnet:** E-Rechnung readiness (receiving mandatory since 2025, issuing phases in 2027/2028), GoBD-safe invoice archive, BAG-compliant Zeiterfassung — things owners know they must solve anyway.
- **Low switching pain in, high switching pain out (fairly):** CSV import from old systems at onboarding; full data export anytime (trust builder) — but once the automation engine owns the service calendar and the customer portal owns the customer relationship, the product is structurally sticky.

Objection handling built into the product: 14-day trial with a **seeded demo tenant**, guided onboarding that imports the customer file and activates two recipes (HU + oil) in the first session, and the "recovered revenue" widget visible from week one (projected, then actual).

## 6. How this is different from existing workshop software

| Weakness of current software | WerkstattOS answer |
|---|---|
| Installed Windows software, per-PC licenses, updates via support call | Browser + PWA, continuous deployment, nothing to install |
| Built around the invoice, not the customer | Built around the vehicle/customer lifecycle; invoice is the *end* of a pipeline |
| No customer-facing layer | Portal, magic-link approvals, booking, review requests |
| Reminders = printed letters/mail-merge, if at all | Multi-step, multi-channel (email/SMS/WhatsApp) sequences with goal-based cancellation ("stop reminding once booked") |
| Mechanics never touch the system; paper Laufzettel | QR-driven mobile flows: scan order → see tasks → photos → timer |
| Pricing opaque, setup fees, year contracts | Public pricing, monthly cancellable, self-service signup |
| Reports = printouts | Live dashboards incl. automation ROI, mechanic productivity, aging receivables |
| AI: none | Repair-text writer, estimate assistant, comms drafting (doc 11) |

What we deliberately **do not** compete on in v1 (incumbents' moats): deep TecDoc/DAT/Audatex integrations, insurance claim handling (Schadenabwicklung), OE service-plan data, dealer (Autohaus) features. These are roadmap Phase 4 integrations, not MVP. We win the 1–20-employee segment where those moats matter least and where incumbents are overkill and overpriced.

## 7. Product principles (bind design & engineering decisions)

1. **Every service creates the next appointment.** Any feature that records work must emit structured data the automation engine can act on.
2. **Show the money.** Every automation, reminder and campaign reports attributed bookings/revenue.
3. **Two-tap shop floor.** Any mechanic action reachable in ≤2 taps from a QR scan.
4. **German reality first.** HU/AU, HSN/TSN, GoBD, E-Rechnung, DATEV, §7 UWG consent, Sie-Form defaults — correctness here is a feature, not a chore.
5. **No dead-end data.** Everything importable (CSV in) and exportable (full ZIP out). Trust beats lock-in.
6. **Feature-flag everything non-core.** New modules ship dark, enabled per plan/tenant (doc 12).
