# 08 — Employee Management & Time Tracking (Zeiterfassung)

## 8.1 Employee management

**Purpose:** staff master data, qualifications that gate work assignment, availability that feeds the Plantafel, and documents with expiry alerts.

### Data
- `users` (login) ↔ `employee_profiles` (1:1, users can exist without profile — e.g. Steuerberater read account; profiles without login possible for pure badge workers): personal data, role(s), employment (start date, weekly hours, hourly cost rate **and** billing rate), badge QR token, PIN (kiosk fallback), color (Plantafel).
- **Skills & certifications** (`employee_qualifications`): type from catalog — Kfz-Meister, AU-Berechtigung, **Klimaschein** (Sachkunde Kat. I — legally required for AC refrigerant work), **Hochvolt-Qualifikation** (levels 1–3 — required for EV work), Schweißschein, Führerscheinklassen (test drives!) — with issued/expiry dates + document scan. Expiry alerts 60/14 days (internal notification action).
- Assignment guardrail (Phase 3): scheduling an EV job to a mechanic without HV cert → warning.
- `availabilities`: weekly pattern + absence records (Urlaub, Krank, Schule) with approval flow lite (request → owner approves). Feeds slot capacity (doc 06) and Plantafel overlays.
- `employee_documents`: contracts, certificates (private media, owner-only permission).

### Events
`EmployeeCreated`, `QualificationExpiring`, `AbsenceApproved`.

## 8.2 Time tracking

**Purpose:** legally compliant working-time records (BAG ruling 13.09.2022 — systematic recording is mandatory; a genuine selling point) **plus** order-level productivity costing.

### Two record kinds, one table
`time_entries`: employee, kind (`attendance` | `work`), work_order_id (nullable, only for `work`), started_at, ended_at (nullable while running), source (`mobile`, `kiosk`, `manual`, `auto`), edited flags + audit (who corrected what — corrections stored as adjustments, never silent overwrite).

- **Attendance** (Kommen/Pause/Gehen): pairs built from clock events; breaks tracked as gaps of kind `break`.
- **Work time**: timers bound to work orders (and optionally a specific item). Multiple mechanics may run timers on one order; one mechanic = max one running work timer (starting a new one stops the old — "task switching" UX).

### Capture methods
1. **Mobile (PWA):** big Start/Stop on order view (after QR scan); running timer visible globally in app header with quick-stop.
2. **QR kiosk station:** wall tablet at `station.werkstatt-os.de` in kiosk mode. Pairing: owner generates 8-char code in settings → device stores station token (revocable). Flow: employee scans badge (or PIN) → giant buttons Kommen / Pause / Gehen / **Auftrag starten** (chains an order-QR scan) → confirmation beep, auto-reset 5 s. Offline tolerance: events queue in localStorage, sync with original timestamps.
3. **Manual/corrections:** office/owner with `time.admin`; employee can request corrections (note attached).

### Rules & compliance
- ArbZG plausibility warnings (not hard blocks): >6 h without 30 min break, >10 h/day, Sunday work — flagged on timesheet for owner review.
- Timesheet month view per employee: attendance vs. target (weekly hours), overtime saldo, absence overlay; **CSV/PDF export for payroll** (DATEV Lohn import format Phase 3).
- Retention: records kept ≥2 years (ArbZG §16) — no auto-purge before.

### Productivity & costing (feeds reports, doc 01 KPIs)
- Order costing: Σ(work seconds × employee cost rate) vs. invoiced labor → per-order margin.
- KPIs: Produktivität (work h / attendance h), Auslastung (billed h / work h), per mechanic + shop; Meister dashboard widget.
- `WorkOrderCompleted` snapshots actual minutes into items (`labor_minutes_actual`) for estimate-vs-actual learning (AI estimate assistant input, doc 11).

### Events
`ClockedIn/Out`, `BreakStarted/Ended`, `WorkTimerStarted/Stopped`, `TimesheetAnomalyDetected`.

## 8.3 Acceptance highlights

- Kiosk badge scan → clocked in < 2 s, works after 8 h offline (queued events keep true timestamps).
- One running work timer per employee enforced server-side (constraint + test).
- Correcting an entry keeps the original visible in audit trail (GoBD-style honesty; owner-only view).
- Month export matches sum of entries to the minute; break warnings appear for a seeded >6 h no-break day.
- Deleting/deactivating an employee keeps historical entries and costing intact (soft delete).
