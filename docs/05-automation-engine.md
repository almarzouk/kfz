# 05 — Customer Lifecycle Automation Engine

**The heart of the product.** Every service creates future automated actions; the engine turns the tenant's customer file into recurring revenue and proves it with attribution.

Design goals: (1) works out of the box via **recipes** — zero configuration for the median tenant; (2) fully inspectable — every planned/sent action visible and cancellable; (3) safe — consent-aware, quiet hours, caps, idempotent; (4) extensible — a Zapier-like builder for power users, same engine underneath.

---

## 5.1 Concept model

```
automation_rules (per tenant; recipes = pre-seeded rules)
 ├─ trigger      what starts it (event / schedule / date-reached)
 ├─ conditions   filters (consent, vehicle attrs, customer tags, …)
 ├─ steps[]      timed actions relative to the anchor date
 ├─ goal         what "success" means → cancels remaining steps
 └─ attribution  window for counting bookings/revenue

automation_executions (materialized planned actions — the ledger)
 one row per (rule, subject, occurrence, step): planned_at → sent/skipped/failed/cancelled
```

**Two lanes feed the ledger:**

- **Event lane (real-time):** domain events (doc 04/10 emitters) → `RuleEngine` listener matches active rules with `trigger.type == event.*` → evaluates conditions → materializes `automation_executions` rows (immediately-due steps dispatch now; future steps stored with `planned_at`).
- **Time lane (scheduler):** `automation:tick` (every 15 min, Horizon-queued):
  1. dispatches due `automation_executions` (`planned_at <= now`, status `planned`) — respecting quiet hours & caps;
  2. scans `service_schedules` (§5.2) and date fields (`vehicles.next_hu_at`, forecasted service dates) to materialize upcoming occurrences for schedule-type rules (rolling 90-day horizon);
  3. re-evaluates goals → cancels obsolete steps.

**Idempotency:** unique key `(rule_id, subject_type, subject_id, occurrence_key, step_index)`; occurrence_key example `hu:2027-03` or `oil:svc-record-uuid`. Re-runs can never double-send.

**Goal-based cancellation (the "magic"):** e.g. oil rule goal = `appointment.booked with service_type in (oil_change, inspection) within occurrence window`. When `AppointmentBooked` fires, engine marks matching pending executions `cancelled(reason: goal_met)` and stamps the occurrence `converted` → attribution.

**Attribution:** occurrence marked converted links to the appointment/work order; when its invoice is paid, revenue lands in `automation_attributions` → dashboard "Automatisierung hat X € gebracht" (strategy doc 01 north star).

## 5.2 Service schedules (due-date brain)

`service_schedules`: per (vehicle, service_type) — `last_done_at`, `last_done_km`, `interval_months`, `interval_km`, `next_due_at` (computed), `next_due_km`, `source` (default policy / manufacturer override / manual), `forecast_confidence`.

- Recomputed on every `ServiceRecorded` + nightly. Time-based: `last_done_at + interval`. Km-based: forecast via average km/day from `mileage_logs` (fallback 35 km/day); `next_due_at = min(time_due, km_forecast_due)`.
- Default intervals shipped (tenant-overridable globally and per vehicle): oil 12 mo/15,000 km · inspection 12 mo/15–30k per spec · brake fluid 24 mo · AC service 24 mo · battery check at 48 mo age · HU from `next_hu_at` (24 mo cycle; new cars first HU at 36 mo).
- Example from the brief: oil change recorded 15.07.2026 → `next_due_at = 15.07.2027`; reminders at T-30d and T-7d, overdue follow-up at T+14d.

## 5.3 Trigger catalog (v1)

| Type | Key | Payload subject |
|---|---|---|
| Event | `work_order.completed` | work order |
| Event | `service.recorded` (filter by service_type) | service record |
| Event | `invoice.created` / `invoice.paid` / `invoice.overdue` | invoice |
| Event | `quote.sent` / `quote.item_declined` / `quote.no_response_after` | quote |
| Event | `appointment.booked` / `appointment.missed` (no-show) | appointment |
| Event | `customer.created` | customer |
| Event | `inventory.below_minimum` | part |
| Schedule | `schedule.service_due` (service_type, offsets[]) | vehicle occurrence |
| Schedule | `schedule.hu_due` (offsets[]) | vehicle occurrence |
| Schedule | `schedule.date_reached` (customer/vehicle date field, e.g. inactivity > N months, battery age, birthday) | customer/vehicle |
| Schedule | `schedule.season` (cron-like: e.g. Oct 1 / Apr 1 campaign) | segment |

## 5.4 Action catalog (v1)

| Action | Params | Notes |
|---|---|---|
| `message.send` | channel (email/sms/whatsapp), template_id, fallback_channel | consent-checked; renders template w/ placeholders; logs to `communications` + portal inbox |
| `task.create` | title, assign_to (role/user), due offset | e.g. "Kunde anrufen: KVA offen" |
| `appointment.suggest` | service_type, duration | sends booking link with prefilled service |
| `notification.internal` | users/roles, text | bell + email to staff |
| `document.generate` | template | e.g. seasonal price list PDF (Phase 3) |
| `webhook.call` | url, secret | Enterprise/API plan, Phase 4 |
| `tag.apply` / `tag.remove` | tag | segment building |

## 5.5 Rule JSON (storage format = builder output)

```json
{
  "name": "Ölservice-Erinnerung",
  "trigger": { "type": "schedule.service_due", "service_type": "oil_change",
               "offsets_days": [-30, -7, 14] },
  "conditions": [
    { "field": "vehicle.status", "op": "eq", "value": "active" },
    { "field": "customer.reachable_via", "op": "any", "value": ["email", "sms"] }
  ],
  "steps": [
    { "offset_days": -30, "action": "message.send",
      "params": { "channel": "email", "template": "oil_reminder_30", "fallback_channel": null } },
    { "offset_days": -7, "action": "message.send",
      "params": { "channel": "sms", "template": "oil_reminder_7", "fallback_channel": "email" } },
    { "offset_days": 14, "action": "task.create",
      "params": { "title": "Anrufen: Ölservice überfällig – {{vehicle.plate}}", "assign_role": "office" } }
  ],
  "goal": { "type": "appointment.booked", "service_types": ["oil_change", "inspection"],
            "window": "occurrence", "cancels_pending": true },
  "attribution_days": 30,
  "channel_policy": { "quiet_hours": "20:00-08:00", "max_msgs_per_customer_per_week": 2 }
}
```

Condition DSL: `field op value`, ops `eq/neq/gt/gte/lt/lte/in/any/contains/exists`; fields whitelisted per subject type (server-validated). AND of all conditions v1; OR-groups Phase 3.

## 5.6 Recipe library (seeded per tenant, toggle on/off)

German default templates included (all placeholders resolved from tenant branding + subject):

| # | Recipe | Trigger & steps (defaults) |
|---|---|---|
| R1 | **Ölservice** | service_due(oil): T-30 email · T-7 SMS · T+14 office task. Goal: booking |
| R2 | **Radschrauben-Nachkontrolle** | service.recorded(tire_change): **T+3 message** „Bitte nach 50–100 km Radschrauben nachziehen lassen — dauert 5 Min, ohne Termin." + workshop hours + booking link |
| R3 | **HU/TÜV** | schedule.hu_due: T-90 email · T-30 email+SMS · T-7 SMS · T+7 overdue („Fahren ohne HU kann Bußgeld kosten") |
| R4 | **Inspektion** | service_due(inspection, time+km forecast): T-21 email · T-3 SMS |
| R5 | **Saison Reifenwechsel Herbst** | season(Oct 1) to segment `summer_tires_mounted OR tire_hotel_customer`: campaign email w/ slot link; SMS T+10 to non-openers (Phase 3) |
| R6 | **Saison Reifenwechsel Frühjahr** | season(week before Easter): analog |
| R7 | **Bremsflüssigkeit** | service_due(brake_fluid, 24 mo): T-14 email |
| R8 | **Klimaservice** | service_due(ac_service, 24 mo, send window Apr–Jun): T-0 email |
| R9 | **Batterie-Check** | vehicle battery age ≥ 4 y, campaign Oct: email |
| R10 | **KVA-Nachfass** | quote.no_response_after 3d: reminder email · 7d: office call task |
| R11 | **Zahlungserinnerung** | invoice.overdue +3d friendly email · +14d Mahnung task (doc 10 owns fees) |
| R12 | **Google-Bewertung** | invoice.paid & order completed: T+3 review request email (suppressed if complaint tag) |
| R13 | **Inaktive Kunden** | last service > 18 mo: „Wir vermissen Sie" + incentive placeholder |
| R14 | **No-Show** | appointment.missed: same-day friendly re-book message |
| R15 | **Willkommen** | customer.created via first invoice: welcome + portal invite |
| R16 | **Wartungs-/Batterie-Upsell aus Annahme** | inspection finding (tread < 3 mm etc.): internal task + optional customer info |

Templates: subject + body with `{{customer.name}} {{vehicle.plate}} {{vehicle.model}} {{due_date}} {{booking_link}} {{workshop.*}}`; per-tenant editable copies; Sie-Form default.

## 5.7 Builder UI (Phase 2)

- Vertical step editor (not free-form node graph — simpler, covers 100 % of the model): Trigger card → condition rows → timeline of steps → goal card.
- **Dry-run preview**: "Would affect 37 vehicles in the next 30 days" with sample list + rendered sample message. Mandatory screen before activation.
- **Test send** to own address. Versioning: editing an active rule creates new version; in-flight occurrences finish on old version.
- Recipes = same editor, pre-filled, flagged `is_recipe` with "reset to default".

## 5.8 Safety rails

- **Consent gate** per channel at send time (not plan time) — skip with reason `no_consent`, visible in ledger. Marketing-classified rules (R5, R6, R9, R12, R13) require marketing consent; service-relationship messages (R1–R4, R7, R8, R10, R11, R14, R15) run under legitimate interest/contract with opt-out honored (doc 20 legal mapping).
- **Quiet hours** default 20:00–08:00 + Sundays for SMS/WhatsApp (queued to next window).
- **Rate cap** per customer (default 2 msgs/week, tenant-configurable) with priority ranking (HU > payment > marketing).
- **Plan caps** (doc 17): monthly automation sends metered; hard stop + owner notification at limit.
- **Kill switches**: per rule (pause), per tenant (owner), global (super admin flag `automation_engine`).
- **Failure handling**: channel send failures retry 3× exponential; then `failed` + fallback channel if configured; daily digest of failures to owner.

## 5.9 Observability (tenant-facing)

- **Automation ledger** screen: filterable table of executions (planned/sent/skipped(why)/failed/cancelled(goal met)) — answers "why did/didn't my customer get a message?" in one place.
- Per-rule stats: sent, delivered, booked (goal conversions), attributed revenue, unsubscribes.
- Dashboard widget: monthly attributed revenue + next 7 days planned sends.

## 5.10 Acceptance highlights

- Recording an oil change dated 15.07.2026 creates schedule `next_due_at = 15.07.2027` and, within one tick, three planned executions (2027-06-15 email, 2027-07-08 SMS, 2027-07-29 task).
- Booking an oil appointment on 2027-06-20 cancels the two later steps within one tick and marks the occurrence converted; paying the resulting invoice adds its net amount to attribution.
- Completing a tire change at 14:00 sends R2 exactly once at T+3d 10:00 (quiet-hours-shifted), even if the order is edited/re-completed.
- Disabling SMS consent skips (not fails) SMS steps with visible reason.
- Engine processes 10k due executions per tick without duplicate sends (unique-key protected, proven by concurrency test).
