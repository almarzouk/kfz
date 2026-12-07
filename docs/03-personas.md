# 03 — User Roles & Personas

Five product roles. Workshop roles are *defaults* created per tenant and fully editable through the dynamic RBAC system (doc 12); the personas below drive UI priorities and permission defaults.

---

## P1 — Workshop Owner · „Thomas Albers" (52)

Owner + Kfz-Meister of a 6-person freie Werkstatt in Haren (Ems). 30 km customer radius, ~900 customers in a folder of index cards and an old invoicing tool. Works the floor half the day, does paperwork evenings. Buys the software; his trust decides everything.

- **Goals:** more revenue from existing customers; know how the business is doing without asking the Steuerberater; less evening paperwork; be less replaceable-by-himself (vacation-proof business).
- **Pains:** customers silently drift to ATU; invoices written days late; no idea which mechanic is productive; TÜV reminders = postcard stack that never gets sent; scared of E-Rechnung rules.
- **Uses:** dashboard (daily, phone + office PC), reports, pricing/settings, approving big automations. Rarely deep in CRM.
- **Key features:** revenue/automation-ROI dashboard, überfällige Rechnungen widget, employee utilization, monthly DATEV export, plan/limits management.
- **Success metric:** "Automation brought back X € this month" > subscription cost; office time reduced ≥5 h/week.
- **Permissions default:** everything (`*`), including billing & settings.

## P2 — Meister / Workshop Manager · „Kerstin Brand" (41)

Employed Meisterin running the floor at a 12-person shop in Lingen. Distributes work, checks quality, orders parts, talks to difficult customers.

- **Goals:** every car ready when promised; no mechanic idle or double-booked; nothing leaves without QC; KVAs out fast.
- **Pains:** paper Laufzettel get lost/greasy; status = walking through the hall asking; approval delays stall lifts; parts arrive late because ordering happens at 17:00.
- **Uses:** Plantafel/board (all day, wall tablet + desktop), work order details, diagnosis → KVA creation, QC checklist, parts availability.
- **Key features:** drag&drop Plantafel per mechanic/lift, status board, item-level approval tracking ("waiting on customer 2h 14min"), low-stock alerts, AI-KVA draft from diagnosis notes.
- **Success metric:** average lead time reception→pickup ↓; % orders with QC done = 100; approval turnaround < 4h.
- **Permissions default:** all operational modules; no company settings, no SaaS billing, reports limited.

## P3 — Mechanic · „Marcel Wieking" (24)

Geselle, phone-native, hates typing. Gloves, grease, noise, sunlight glare.

- **Goals:** know what to do next; get info without walking to the office; document without paperwork; clock time painlessly.
- **Pains:** unreadable paper notes; "geh mal fragen, was mit dem Passat ist"; blamed for pre-existing damage; end-of-week hour guessing.
- **Uses (phone/PWA only):** scan work order QR → task list; start/stop timer; photos/videos of findings; check part location by scanning shelf; badge in/out at QR station.
- **Key features:** ≤2-tap flows, big touch targets, camera-first documentation, voice note → AI text (Phase 3), offline-tolerant photo/time queue.
- **Success metric:** ≥80 % of his orders have photos + tracked time; zero paper.
- **Permissions default:** assigned work orders (read/update status/photos/time), vehicle read, inventory read/consume. No prices/invoices/customer contact data beyond name.

## P4 — Office / Service Assistant · „Sandra Terhorst" (38)

Front desk at a 9-person shop in Meppen: phone, appointments, invoices, coffee, chaos.

- **Goals:** empty her head into the system (nothing forgotten); write offers/invoices fast; answer "was macht mein Auto?" without shouting into the hall; keep receivables tight.
- **Pains:** double data entry (calendar → invoice tool → letter); customers call for status; dunning is awkward; end-of-month invoice marathon.
- **Uses (desktop, keyboard-first):** customer/vehicle CRM, appointment calendar, KVA/invoice editor, payment tracking + dunning, message center (email/SMS/WhatsApp threads), CSV imports.
- **Key features:** global ⌘K search (Kennzeichen!), one-click KVA→invoice, invoice email/E-Rechnung dispatch, dunning suggestions, communication timeline per customer, AI reply drafts.
- **Success metric:** invoice sent same day as pickup ≥90 %; status calls ↓ by half (portal absorbs them).
- **Permissions default:** CRM, vehicles, appointments, billing, communications, portal management. No employee/time admin, no settings.

## P5 — Customer · „Julia Menke" (34)

Commuter from Papenburg, VW Passat, zero car knowledge, high smartphone expectations (banking, DM-appointments, everything digital). Chose the workshop because her father went there.

- **Goals:** car works; understand what she pays for; not be ripped off; minimal phone calls.
- **Pains:** approval calls at work; invoices she can't decode; forgetting TÜV; never knowing if the car is ready.
- **Uses (phone, no app install — web portal via magic link):** approve/decline KVA positions with photos; see status ("In Arbeit → Fertig"); download invoices; book appointments; see service history & upcoming services; manage reminders/consent.
- **Key features:** photo-backed approvals with plain-German explanations (AI-polished), booking with live slots, vehicle timeline, document archive.
- **Success metric:** ≥60 % of KVAs approved digitally < 4 h; ≥30 % of reminder recipients book online.
- **Permissions:** portal guard only — sees exclusively her own customer/vehicle data of that tenant.

---

## Platform-side roles (not personas, defined for completeness)

| Role | Scope |
|---|---|
| Super Admin | Everything platform-wide (tenants, plans, flags, admins) |
| Support Admin | Tenant read + impersonation (audited), user unlock/reset; no plans/flags |
| Billing Admin | Subscriptions, invoices, Stripe; no tenant data access |
| Technical Admin | Flags, system health, queues; no tenant business data |

## Role → default permission matrix (seed data)

Permissions are `resource.action` strings (full registry in doc 12). ✔ = granted by default seed.

| Permission group | Owner | Manager/Meister | Mechanic | Office |
|---|---|---|---|---|
| dashboard.view | ✔ | ✔ | – | ✔ |
| customers.view / create / update | ✔ | ✔ | name only | ✔ |
| customers.delete / export | ✔ | – | – | – |
| vehicles.manage | ✔ | ✔ | view | ✔ |
| appointments.manage | ✔ | ✔ | view own | ✔ |
| work_orders.view / update_status | ✔ | ✔ | assigned only | ✔ |
| work_orders.create / assign / approve_qc | ✔ | ✔ | – | create |
| work_orders.pricing | ✔ | ✔ | – | ✔ |
| inspections.perform (Dialogannahme) | ✔ | ✔ | ✔ | ✔ |
| quotes.manage / invoices.manage | ✔ | quotes | – | ✔ |
| payments.manage / dunning | ✔ | – | – | ✔ |
| inventory.view / consume | ✔ | ✔ | ✔ | ✔ |
| inventory.manage / purchase | ✔ | ✔ | – | – |
| tire_storage.manage | ✔ | ✔ | view | ✔ |
| automation.view | ✔ | ✔ | – | ✔ |
| automation.manage | ✔ | – | – | – |
| subscriptions_customers.manage | ✔ | – | – | ✔ |
| employees.manage / time.admin | ✔ | view | – | – |
| time.track (self) | ✔ | ✔ | ✔ | ✔ |
| reports.view | ✔ | operational | – | receivables |
| settings.manage / billing_saas.manage | ✔ | – | – | – |
| portal.manage (invite customers) | ✔ | ✔ | – | ✔ |
| ai.use | ✔ | ✔ | ✔ | ✔ |
