# 06 — Customer Portal

**Purpose:** the workshop's premium digital front door. Absorbs status calls, converts approvals faster, hosts documents, and is the landing surface for every automation message. Runs at `portal.werkstatt-os.de` (Phase 4: tenant subdomain/custom domain white-label).

## 6.1 Access & auth model

- `portal_accounts` (separate Sanctum guard): linked 1:1 to a `customers` row of one tenant; email + optional password; **magic-link login is primary** (6-digit code fallback via SMS). No self-registration wall: accounts are created by workshop invite or lazily on first magic link.
- **Deep-link tokens**: every approval/document email contains a signed, expiring, single-purpose URL (`portal_tokens`: purpose approve_quote/view_invoice/book, subject, expires, used_at). Opening one shows the target directly with a soft "Zugang speichern?" prompt — zero-friction is the point; full login only for the dashboard.
- Same person at two workshops = two accounts (tenant isolation trumps convenience, v1).
- Branding: tenant logo, colors (from company settings), imprint/AGB/Datenschutz links per tenant.

## 6.2 Feature set

| Area | v1 (Phase 2) | Later |
|---|---|---|
| **Dashboard** | vehicles, next due dates, open approvals, active order status | loyalty/subscription status |
| **Approvals** | KVA rendered item-by-item: description (plain German, AI-polished), price, photos/video per finding; approve/decline **per item**; comment field; legally logged (timestamp, IP, account) | counter-question thread |
| **Order status** | timeline: Angenommen → Diagnose → Freigabe → In Arbeit → QS → **Fertig zur Abholung** (push/email on transitions the tenant enables) | live photos stream |
| **Vehicles** | list + detail: service history timeline, mileage, next HU/service, documents (Annahmeprotokoll, HU-Bericht) | add own vehicle (pending tenant confirm) |
| **Invoices** | list, PDF download, payment status; (Phase 3: online payment link) | SEPA/one-click pay |
| **Appointments** | book: service type → duration/slot engine (doc 04/08 resources) → confirm; reschedule/cancel ≥24 h before; ICS file | reminders via WhatsApp |
| **Documents** | all shared media/PDFs per vehicle | |
| **Profile & consent** | contact data edit (syncs to CRM with change log), channel consents (marketing opt-in/out), account deletion request | |
| **Subscriptions** | view own Abo, usage, next payment; **Kündigungsbutton** (§ 312k BGB) | self-service purchase |

## 6.3 Booking engine (shared with automation links)

- Tenant defines bookable services (name, duration, buffer, resource type needed, lead time, price display optional) and opening/slot rules per resource (lifts/mechanics, doc 08 availability feeds in).
- Slot algorithm v1: capacity = configured concurrent slots per interval; no per-mechanic skill matching yet (Phase 3).
- Booking creates `appointments` (status `angefragt` or auto-`bestätigt` per tenant setting) + emits `AppointmentBooked` (→ goal cancellation, doc 05) + confirmation message; writes into Plantafel.
- Public variant (no login) reachable from vehicle-QR mini page and website embed snippet: same engine, customer matched/created by phone+plate confirmation flow with double-opt-in email.

## 6.4 Non-goals v1

Native apps (PWA suffices), chat/messaging inbox (communications stay email/SMS), multi-workshop wallet, payments (Phase 3 via Stripe payment links).

## 6.5 Acceptance highlights

- Approval link from email: open → decide per item → workshop board reflects it, all < 10 s round trip, no login friction.
- Every approval stores an immutable snapshot of what was shown (items, prices, texts) — legal evidence.
- Booking honors lead time/capacity; double-booking impossible under concurrent requests (DB constraint on resource+slot).
- Portal pages meet mobile Lighthouse ≥ 90 performance; all texts German (translations-ready).
- Tenant can disable portal features individually (approvals only, no booking, etc.) via settings + feature flags.
