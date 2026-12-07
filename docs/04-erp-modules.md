# 04 — Core ERP Modules

Covers: CRM · Vehicle Management · Workshop Order Management · Digital Vehicle Reception (Dialogannahme) · QR Code System.
Every module lists: purpose, data, flows, screens, emitted domain events (consumed by the automation engine, doc 05), and acceptance-level behaviors. Tables/columns detailed in doc 13.

---

## 4.1 CRM Module

**Purpose:** one customer file per person/company, with every interaction, document and vehicle attached — the substrate the automation engine works on. CRM stores facts; the **Customer Intelligence layer (doc 22)** sits on top and turns them into LTV, health scores, churn risk and recommended actions shown throughout this module's UI.

### Data
- `customers`: type (`private`|`business`), salutation/Sie-Du preference, name/company + contact person, address, email(s), phone(s) incl. mobile flag (SMS/WhatsApp capability), preferred channel, tags (JSONB, e.g. `stammkunde`, `firmenkunde`, `zahlt-spät`), notes, source (walk-in, referral, web), `archived_at`.
- `customer_consents`: per channel (`email_marketing`, `sms`, `whatsapp`, `phone`) — status, timestamp, source (portal, verbal-confirmed, import), proof text. **Transactional service messages ride on contract basis; marketing needs consent** (details doc 20).
- `communications`: outbound/inbound log entries (channel, direction, subject, body/preview, related work order/invoice, sent_by user or `system/automation`), forming the timeline.
- `notes` (pinned-capable), `media` (documents: Vollmacht, contracts…), computed activity: last service date, lifetime revenue, open balance.

### Flows
1. **Create in ≤10 seconds** during a phone call: name + mobile number suffices; everything else optional, completable later. Duplicate detection on phone/email/name+zip (warn, allow merge).
2. **Merge duplicates**: pick survivor, re-attach vehicles/orders/invoices, keep audit entry.
3. **CSV import** (onboarding): mapping UI, dry-run preview, dedupe report; supports generic CSV + templates for common exports.
4. **Timeline**: unified, filterable stream (services, invoices, messages, notes, portal events, automation sends).
5. **GDPR ops**: export person data (JSON+PDF), anonymize (respects invoice retention — doc 20).

### Screens
Customer list (virtualized table; search name/phone/email/Kennzeichen; filters: tags, last-visit>x, consent status) · Customer detail (header card + tabs: Übersicht/Fahrzeuge/Aufträge/Rechnungen/Kommunikation/Dokumente/Einstellungen) · merge dialog · import wizard.

### Events emitted
`CustomerCreated`, `CustomerUpdated`, `ConsentChanged`, `CommunicationLogged`.

### Acceptance highlights
- Global search finds a customer by partial Kennzeichen (`EL-KA 12`) in <300 ms on 50k vehicles.
- Deleting is archiving; hard delete only via GDPR anonymize path.
- Every outbound message (manual or automated) appears exactly once in the timeline with channel + status (queued/sent/delivered/failed).

---

## 4.2 Vehicle Management

**Purpose:** the vehicle is the pivot of the domain — service history, due dates and QR identity hang off it. A customer has many vehicles; a vehicle can change owners (ownership history kept).

### Data
- `vehicles`: `customer_id`, Kennzeichen (normalized uppercase, umlaut-safe), FIN/VIN (17 chars, checksum-validated, unique per tenant, nullable), **HSN/TSN** (→ lookup), brand, model, variant, `first_registration` (EZ), fuel type (incl. EV/hybrid), engine code, power kW, transmission, color, `next_hu_at`, tire sizes (front/rear), oil spec (e.g. `5W-30 VW 504 00`), battery install date, notes, `status` (active/sold/scrapped).
- `mileage_logs`: km + date + source (reception, invoice, portal, manual) → enables km/day forecasting for the automation engine.
- `vehicle_documents`: Fahrzeugschein photo, HU-Bericht, Gutachten… (private media).
- `kba_types` (reference table, tenant-independent): HSN+TSN → brand/model/engine data for autofill; shipped as seed, updatable.

### Flows
1. **Fast create from Fahrzeugschein**: enter HSN/TSN (field positions 2.1/2.2 — the UI shows a Schein-graphic) → autofill brand/model/engine; scan/photo of Schein attached. Phase 3: AI photo→fields extraction (doc 11).
2. **Timeline**: aggregated, chronological — service records, work orders, invoices, mileage points, documents, upcoming due dates ("HU fällig in 2 Monaten" pinned at top). Example rendering: `15.07.2026 Ölwechsel (5W-30, 143.210 km) · 03.02.2026 Bremsen vorne · 10/2025 Reifenwechsel + Einlagerung · 06/2025 HU bestanden`.
3. **Ownership transfer**: reassign to another customer; history rows keep pointing at the vehicle, marked with owner-at-time.
4. **Due-date panel**: next HU (from Schein/last HU), next service (computed by engine), tire season status, battery age.

### Events
`VehicleCreated`, `VehicleUpdated`, `MileageLogged`, `VehicleOwnershipTransferred`.

### Acceptance highlights
- Kennzeichen uniqueness soft-enforced per tenant (warn on duplicate active vehicle).
- HSN/TSN entry of `0603` + `BJM` fills VW Golf VII 1.6 TDI-class data in one keystroke-tab flow.
- Timeline virtualizes at 500+ entries; every entry deep-links to its source record.

---

## 4.3 Workshop Order Management

**Purpose:** a single pipeline object (`work_orders`) carries a job from first contact to paid invoice + follow-up. This is the operational backbone; state changes emit the events that drive automation, time tracking and billing.

### Status machine

```
anfrage → termin_geplant → fahrzeug_angenommen → diagnose → kva_versendet
   → freigabe_erhalten (item-level, partial allowed) → in_arbeit → qualitaetskontrolle
   → fertig_zur_abholung → abgeschlossen
Side exits: storniert (any pre-invoice state) · abgelehnt (KVA declined)
```

Rules:
- Transitions are whitelisted (map in `WorkOrderStatus` enum); illegal jumps 422. Skips allowed forward for walk-ins (e.g. anfrage → fahrzeug_angenommen).
- Each transition writes `work_order_status_events` (from, to, user, timestamp, note) → SLA metrics (time-in-status).
- `freigabe_erhalten` is **per item**: each `work_order_item` has `approval_status` (pending/approved/declined/not_required); order-level status flips when all decided. Declined items stay visible (upsell memory + automation trigger `quote.item_declined`).
- Guardrail: KVA total overrun >15 % during `in_arbeit` prompts "Nachtrag erstellen & Freigabe einholen" (legal expectation for Kostenvoranschlag overruns).

### Data
- `work_orders`: number (per-tenant sequence `A-2026-00123`), customer, vehicle, status, priority, `scheduled_at`/`due_at`, assigned users, assigned resource (lift), source (phone/portal/walk-in/automation), customer wishes ("Anruf vor Zusatzarbeiten"), internal notes, totals (denormalized), links: inspection report, quote(s), invoice(s).
- `work_order_items`: type (`labor`|`part`|`fee`|`text`), title, description, qty, unit, unit_price_cents, vat_rate, part_id (nullable), labor minutes est/actual, approval fields, position order.
- `work_order_tasks`: checklist per item or free ("Probefahrt", "Radschrauben 120 Nm"), assignable, done_by/at.
- `work_order_media`: photos/videos with kind (`finding`|`before`|`after`|`damage`), caption, taken_by, shareable-with-customer flag.
- `comments`: internal thread (mentions later).

### Flows
1. **Board (Kanban)** by status + **Plantafel** (calendar-resource view: columns = mechanics or lifts, drag to schedule/assign). Same data, two projections.
2. **Mechanic flow (mobile):** scan order QR → task list → start timer → photo findings → mark tasks done → set `qualitaetskontrolle`.
3. **QC flow:** Meister checklist (test drive, fluid levels, DTC cleared, Radschrauben torqued — configurable template) → sign-off → `fertig_zur_abholung` → automation notifies customer.
4. **Diagnosis → KVA:** findings (text/photos/AI-drafted) → items with prices → send as quote (doc 10) via portal/email link → approvals stream back item-by-item.
5. **Completion:** invoice generated from approved items + actual parts/time (doc 10); pickup with signature optional; `abgeschlossen` emits `WorkOrderCompleted` **with structured service records** (4.3.1).

#### 4.3.1 Service records — the automation feed
On completion (or manual entry for history/imports), normalized `service_records` rows are written: `vehicle_id`, `service_type` (taxonomy: `oil_change`, `inspection`, `hu_au`, `brake_service`, `brake_fluid`, `tire_change`, `tire_storage_swap`, `battery`, `ac_service`, `wash`, …), date, mileage, details JSONB (oil spec, tire DOT…), source work_order/invoice. Mapping UI lets the tenant tag which catalog items produce which service type; sensible defaults shipped. **No service record → no future automation**, so the completion screen shows detected service types for confirmation (one tap).

### Events
`WorkOrderCreated`, `WorkOrderStatusChanged(from,to)`, `WorkOrderCompleted`, `QuoteSent`, `QuoteItemApproved/Declined`, `ServiceRecorded(service_type)`, `MediaAdded`.

### Acceptance highlights
- Board updates live (poll 15 s MVP; websockets later behind flag).
- Item-level approval reflected in order detail within 5 s of portal action.
- Every completed order without detected service types shows a non-blocking "Servicearten bestätigen" nudge; ≥90 % of completions produce ≥1 service record (tracked metric).

---

## 4.4 Digital Vehicle Reception (Dialogannahme)

**Purpose:** mobile-first guided intake at the car, replacing paper Annahmeprotokolle; output = professional PDF + structured data + legal protection (pre-existing damage).

### Wizard steps (tablet/phone, ≤5 min target)
1. **Identify**: scan vehicle QR / search Kennzeichen / create new customer+vehicle inline.
2. **Master data confirm**: phone, email (chance to capture consent + portal invite).
3. **Mileage & fuel**: km (validated ≥ last log), fuel/charge slider 0–100 %.
4. **Warning lights**: icon grid (MIL, ABS, airbag, oil, battery…), multi-select.
5. **Walkaround photos**: guided 6-shot (front, back, left, right, dash/km, interior) + freeform.
6. **Damage marking**: top-view SVG car schema; tap → marker with type (Kratzer/Delle/Steinschlag/Rost) + severity + optional close-up photo. Stored as normalized coordinates JSONB.
7. **Tires/quick checks** (configurable checklist): tread depths per wheel (mm), pads visual, wipers, lights.
8. **Valuables & extras**: "Wertsachen entfernt bestätigt", loaner car handover (km/fuel of Ersatzwagen) optional.
9. **Wishes & symptoms**: free text + voice memo (Phase 3: AI transcript), callback preference.
10. **Signature**: canvas; legal text ("Vorschäden anerkannt, Auftragserteilung gem. AGB").

### Output
- `inspection_reports` row + items + media, linked to work order (creates one if none).
- **PDF handover document** (Gotenberg template: logo, data, damage schema render, photos contact sheet, signature) → stored, emailed to customer, visible in portal.
- Emits `InspectionCompleted`, `MileageLogged`; tread depths < threshold can trigger recipe `tires_low_tread` (upsell task).

### Acceptance highlights
- Fully usable on 6" phone; camera capture inline (no gallery detour required); resumable draft if interrupted (Zustand-persisted local draft).
- PDF < 5 MB, generated < 10 s, damage markers rendered at correct positions.
- Works with gloves: all controls ≥ 44 px, steps navigable via big next/back.

---

## 4.5 QR Code System

**Purpose:** physical→digital bridge; every core object has a scannable identity. QR = URL `https://go.werkstatt-os.de/q/{token}` with `qr_tokens` resolving server-side (revocable, auditable, role-aware) — never raw IDs in the code.

### Token design
`qr_tokens`: id, company_id, subject (morph: vehicle/work_order/part/stock_location/employee/tire_storage), purpose, token (22-char base62, unique), created_by, expires_at (nullable), revoked_at, last_used_at, use_count. Resolver returns a redirect based on **who scans** (authenticated app user vs anonymous) and purpose.

### Variants

| QR on | Who scans | Lands on | Notes |
|---|---|---|---|
| **Vehicle** (windshield sticker/keytag) | staff (logged in) | vehicle detail + "Auftrag starten" | full history |
| | anonymous | tenant-branded mini page: workshop contact + "Termin buchen" (no vehicle data unless portal-logged-in owner) | privacy-safe default; tenant can disable |
| **Work order** (printed job sheet) | mechanic | mobile order view: tasks, start/stop timer, photos, status buttons | assigned check → else read-only |
| **Part / shelf** (label sheets 70×36) | staff | part card: stock per location, price, min-stock; actions: `entnehmen für Auftrag…` (scan order next), correction | consumption books stock movement |
| **Employee badge** (card) | kiosk station | clock action screen: Kommen/Pause/Gehen (+ "Auftrag starten" by chaining an order scan) | station device token auth, doc 08 |
| **Tire storage** (label on Radsatz) | staff | storage record: location, DOT, tread, photos, "einlagern/auslagern" | doc 09 |

### Printing
Label PDFs generated server-side: single sticker, A4 sheets (Avery layouts), badge card. Tenant logo + short code printed beside QR for manual fallback.

### Scanner UX
In-app scanner (getUserMedia + `zxing`/`barcode-detector`), accessible from bottom nav "Scan" on mobile; also works by pointing any phone camera at the code (deep link into PWA / login wall).

### Acceptance highlights
- Scan→screen < 2 s on mid-range Android over LTE.
- Revoking a token (e.g. lost badge) invalidates instantly; audit log entry.
- Anonymous vehicle scan never leaks personal data (verified by test).
