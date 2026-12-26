# 16 — UI/UX Design

Professional German B2B SaaS: calm, dense-but-legible, fast. The office works keyboard-first on desktop; the shop floor works gloves-first on phones; customers get a consumer-grade portal. One design system serves all three.

## 16.1 Design tokens (`packages/config/tailwind.preset.css`, components in `packages/ui`)

The look is a workshop hall: light concrete, graphite steel, safety orange, plain white plates.

- **Base:** concrete `#e4e8e6` as the floor, graphite `#262c2f` for the shell, white plates without border or shadow. The usual Tailwind scale names (`slate`, `emerald`, `amber`, ...) stay and carry the new values.
- **Brand:** safety orange `#ff5f0a`, always with dark text on it. Links and small text use the darker `#b83d00`. The portal takes the workshop's own colour via CSS variables; orange is the default.
- **Status colours say where the order is, nowhere else:** blue `#2f7cb0` planned, orange in the hall, yellow `#f2b600` waiting for the customer, green `#1f8f5f` ready, grey done, red cancelled or overdue. Same on lifts, board, Plantafel, badges and portal.
- **Type:** Chivo variable (self-hosted) with tabular figures for money, plates and times.
- **Drawn parts:** `packages/ui/src/workshop` holds the lift, the cars seen from the front (body, colour and plate come from the vehicle), licence plate, HU sticker and tool icons. `packages/ui/src/viz` holds the charts (`Trend`, `Split`, `RankBars`, `Panel` with table view).
- Spacing 4-pt grid; small radii (2 to 5 px), no shadows on plates.
- German UI throughout, **Sie-Form** in product copy; dates `15.07.2026`, money `1.234,56 €` (right-aligned, tabular).

## 16.2 Interaction principles

1. **Minimal clicks:** every core object creatable from ⌘K and from context (+ buttons); "Neuer Auftrag" ≤ 3 fields to save (customer, vehicle, title) — everything else inline-editable after.
2. **Keyboard-first office:** palette, `n` new, `/` search, arrow/enter table navigation, form autofocus order tuned for phone-call data entry.
3. **Gloves-first floor:** touch targets ≥ 44 px (kiosk ≥ 64 px), high contrast (AA minimum, floor screens AAA where possible), one-hand reach — primary actions bottom half on mobile.
4. **Status is ambient:** color-coded badges everywhere; dashboard answers "what needs me now?" (approvals waiting, overdue invoices, today's Termine, unassigned orders) before any report.
5. **Empty states teach:** each module's empty state = 1 illustration + 1 sentence + primary CTA + "Beispieldaten ansehen" (loads demo view) — onboarding lives in the product.
6. **Undo over confirm** for reversible actions (toast with Rückgängig); hard confirms (typed word) only for destructive/legal (finalize invoice = explicit, cancel order, delete).
7. **Latency honesty:** skeletons < 300 ms, optimistic where safe, background job progress (PDF, import) via toast → notification center.

## 16.3 Navigation map

- **Desktop:** the crane beam on top carries the three areas (Büro, Werkstatt, Betrieb), search, timer, notifications and account. Below it hang the pages of the current area. ⌘K opens the tool wall: search plus every page.
- **Phone:** the same beam plus a bar at the bottom with four pages and "Mehr" (opens the tool wall).
- **Portal:** same beam with the workshop's name: Übersicht · Fahrzeuge · Rechnungen · Termine · Profil.
- **Admin app:** Dashboard · Tenants · Users · Pläne & Flags · Audit · System.

## 16.4 Key screens (wireframe-level definition)

- **Dashboard:** the hall. Every lift with the car that stands on it at the chosen minute; a trolley on the crane rail sets the time, "Tag abspielen" runs the day, a click on a lift opens its schedule. Day, time and lift are in the URL. When the workshop is closed the next working day is shown and said so. Below: the yard (open orders per step), key figures, then trends and rankings. Owner, office and service desk get the panels in a different order; mechanics start on Aufträge with the hall, the board and their hours.
- **Auftrag detail:** header (plate • model • customer, status stepper, primary action per status) · left: items table with approval badges + totals · right rail: timeline (status events, comments, media), Kunde/Fahrzeug cards, time entries · sticky footer actions (KVA senden / Rechnung erstellen …).
- **Board:** columns horizontally scrollable ≥ lg; swimlane filter (mechanic, resource); WIP counts per column.
- **Plantafel:** seven days, one row per lift, drag by mouse or keyboard, absences, orders without a date below as cars at the gate.
- **Annahme wizard:** full-screen steps, progress dots, photo tiles grid, damage map with pinch-zoom, big signature pane (landscape prompt).
- **Rechnung editor:** document preview-right/live (like modern invoice tools), items-left; finalize dialog shows number to be assigned + legal checklist (Leistungsdatum gesetzt ✓).
- **Automation ledger:** filter bar (rule, status, customer) + table with reason chips; row expands to rendered message.
- **Portal approval:** hero = vehicle + workshop branding; items as cards (photo, plain-language description, price, ✔/✕ buttons); sticky summary bar (Gesamt approved) + submit.

## 16.5 Accessibility & i18n

WCAG 2.1 AA: focus-visible everywhere, full keyboard paths, aria on custom widgets (board dnd has list-fallback), contrast checked incl. status palette; reduced-motion respected. next-intl with `de` complete; keys English; number/date/currency via `Intl` (`de-DE`). Turkish/Russian portal translations Phase 4 (customer demographics).

## 16.6 Print & PDF templates (Gotenberg, shared CSS)

Annahmeprotokoll · KVA/Angebot · Rechnung (+ZUGFeRD) · Mahnung · Arbeitskarte (job sheet with QR, big plate, tasks checklist) · Etiketten (labels A4/single) · Inventurliste · Zeiten-Monatsreport. One print stylesheet family: tenant logo header, DIN-5008-ish letter layout, footer with Pflichtangaben (Steuernummer, Bank, HRB where set).
