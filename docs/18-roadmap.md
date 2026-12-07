# 18 — Development Roadmap

Assumption: 1–2 full-time developers + founder doing sales/onboarding. Phases gate on **outcomes, not dates**; durations are planning estimates. Task-level breakdown in doc 19 (task IDs referenced).

## Phase 1 — Sellable MVP (months 1–4) · Tasks T01–T39

**Goal:** a 3-person Werkstatt runs its day fully on WerkstattOS and pays for it.

Scope: monorepo/Docker/CI foundations · auth + tenancy + RBAC defaults · CRM + import · vehicles + HSN/TSN + timeline · work orders (board, items, status machine) + appointments basic · Dialogannahme + PDF · QR core (vehicle/order/part labels + scanner) · time tracking (mobile + kiosk) · invoicing (KVA→invoice, PDF, payments, numbering, immutability) · **hardcoded starter recipes** (R1 Öl, R2 Radschrauben, R3 HU, R11 Zahlungserinnerung — engine internals per doc 05 but no builder UI) · email channel · owner dashboard v1 · Stripe SaaS billing + trial · seeded demo tenant.

Explicitly out: portal (approval via signed link pages only), SMS/WhatsApp, inventory beyond basic parts list, subscriptions, AI, admin portal beyond essentials, ZUGFeRD (PDF invoice only if time presses — but target in-phase).

**Exit criteria:** 5 design-partner workshops live ≥ 4 weeks; ≥ 80 % of their orders fully digital; first automation-attributed bookings recorded; NPS from partners ≥ +30; billing collects real money.

## Phase 2 — Automation & portal (months 5–8) · T40–T55

**Goal:** the retention promise is fully real and visible.

Scope: automation builder UI + full recipe library + ledger/attribution dashboard · SMS (seven.io) + quiet hours/caps/consents UX · customer portal (approvals, history, documents, booking) + magic links · online booking public page · full inventory (ledger, goods-in, purchase suggestions, Inventur) + **Reifenhotel** · customer subscriptions v1 (SEPA export) · ZUGFeRD/XRechnung + DATEV export polish · review-request recipe · Plantafel.

**Exit criteria:** 25 paying tenants; automation-attributed revenue ≥ 3× subscription for the median active tenant; portal approval rate ≥ 50 % of KVAs at portal-enabled tenants; churn < 2 %/mo.

## Phase 3 — AI & depth (months 9–12) · T56–T65

**Goal:** "modern" becomes "magic"; office time measurably drops.

Scope: AI F1 report writer → F6 Schein-scan → F3 comms → F2 estimate assistant (doc 11 order) · WhatsApp channel · voice memo transcription · advanced reports (productivity, margins, cohorts) · payment links (Stripe) on invoices · win-back/engagement recipes · admin portal full (impersonation, health scores) · performance hardening (10k-vehicle tenants).

**Exit criteria:** 60–80 tenants; AI weekly-active in ≥ 50 % of Pro tenants; support load < 0.5 tickets/tenant/mo; infra cost < 15 % of MRR.

## Phase 4 — Scale Germany (months 13+) · T66+

**Goal:** repeatable growth beyond the founder's driving radius.

Scope: self-service onboarding polish + in-product tours · multi-location · public API + webhooks (Enterprise) · integrations: TecDoc catalog, supplier ordering (TecCom/WM/PV), DATEV Unternehmen Online push, Stripe Connect for Abos · white-label portal domains · marketplace/booking-widget partnerships · SOC2-lite security documentation, AVV automation · partner/reseller program (Innungen, Steuerberater) · EU prep (AT/CH first: minor legal/i18n deltas).

**Exit criteria:** 200+ tenants, ≥ 30 % acquired without founder involvement; net revenue retention > 100 %.

## Cross-phase workstreams (always on)

Security & GDPR checklist per release (doc 20) · tenancy test suite green · backup/restore drill quarterly · pricing/packaging review each phase gate · design-partner council monthly.

## Top build-order rationale (why this sequence)

1. Invoicing before portal: money in beats delight.
2. Recipes before builder: retention value ships months earlier; builder is UI over the same engine.
3. Kiosk time tracking early: daily-habit feature → daily logins → retention of *our* product.
4. Inventory after orders: consumption needs order flow to matter.
5. AI after data: F1/F2 quality depends on months of structured orders/times.
