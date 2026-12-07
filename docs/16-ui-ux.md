# 16 — UI/UX Design

Professional German B2B SaaS: calm, dense-but-legible, fast. The office works keyboard-first on desktop; the shop floor works gloves-first on phones; customers get a consumer-grade portal. One design system serves all three.

## 16.1 Design tokens (tailwind preset in `packages/ui`)

- **Base:** shadcn/ui with neutral `slate` scale; surfaces white/slate-50, dark mode supported from day one (mechanics in dark halls prefer it).
- **Brand:** primary **petrol/deep teal** (`#0F6B66` family) — trustworthy, workshop-adjacent without being "corporate blue like everyone"; accent **amber** (`#F59E0B`) reserved for attention (pending approvals, warnings). Tenant branding (logo + primary) themable via CSS variables (portal especially).
- **Status colors (system-wide, never repurposed):** Anfrage slate · Termin blue · Angenommen indigo · Diagnose cyan · KVA/wartet amber · Freigabe teal · In Arbeit violet · QS pink · Fertig green · Abgeschlossen slate-dark · Storniert red-muted. Same palette on board, plantafel, timelines, portal.
- **Type:** Inter (UI) + tabular-nums for tables/money; base 14 px desktop, 16 px mobile/kiosk; H-scale 1.25.
- Spacing 4-pt grid; radius `md` (8 px); shadows minimal (borders over shadows — B2B calm).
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

- **Desktop:** left sidebar (collapsible): Dashboard · Aufträge (Board/Plantafel/Liste) · Termine · Kunden · Fahrzeuge · Rechnungen (+Angebote/Zahlungen) · Lager (+Reifenhotel) · Automationen · Abos · Team · Berichte · Einstellungen. Topbar: ⌘K search, Scan (desktop = shows QR for phone continuation), timer widget, notifications, help, user.
- **Mobile app:** bottom tabs Start/Aufträge/Scan/Termine/Mehr; module screens reduced to task flows (mechanic rarely needs more).
- **Portal:** top-logo simple nav: Übersicht · Fahrzeuge · Rechnungen · Termine · Profil.
- **Admin app:** Dashboard · Tenants · Users · Pläne & Flags · Audit · System.

## 16.4 Key screens (wireframe-level definition)

- **Dashboard (owner/office):** 4 KPI cards (Umsatz MTD, offene Freigaben, überfällige Rechnungen €, heutige Termine) · "Automatisierung" card (attributed revenue + next sends) · Heute-Liste (Termine + fertige Fahrzeuge zur Abholung) · Auslastung mini-chart.
- **Auftrag detail:** header (plate • model • customer, status stepper, primary action per status) · left: items table with approval badges + totals · right rail: timeline (status events, comments, media), Kunde/Fahrzeug cards, time entries · sticky footer actions (KVA senden / Rechnung erstellen …).
- **Board:** columns horizontally scrollable ≥ lg; swimlane filter (mechanic, resource); WIP counts per column.
- **Plantafel:** day/week toggle, resources rows, now-line, absence shading (from availabilities), unscheduled tray on the right (drag in).
- **Annahme wizard:** full-screen steps, progress dots, photo tiles grid, damage map with pinch-zoom, big signature pane (landscape prompt).
- **Rechnung editor:** document preview-right/live (like modern invoice tools), items-left; finalize dialog shows number to be assigned + legal checklist (Leistungsdatum gesetzt ✓).
- **Automation ledger:** filter bar (rule, status, customer) + table with reason chips; row expands to rendered message.
- **Portal approval:** hero = vehicle + workshop branding; items as cards (photo, plain-language description, price, ✔/✕ buttons); sticky summary bar (Gesamt approved) + submit.

## 16.5 Accessibility & i18n

WCAG 2.1 AA: focus-visible everywhere, full keyboard paths, aria on custom widgets (board dnd has list-fallback), contrast checked incl. status palette; reduced-motion respected. next-intl with `de` complete; keys English; number/date/currency via `Intl` (`de-DE`). Turkish/Russian portal translations Phase 4 (customer demographics).

## 16.6 Print & PDF templates (Gotenberg, shared CSS)

Annahmeprotokoll · KVA/Angebot · Rechnung (+ZUGFeRD) · Mahnung · Arbeitskarte (job sheet with QR, big plate, tasks checklist) · Etiketten (labels A4/single) · Inventurliste · Zeiten-Monatsreport. One print stylesheet family: tenant logo header, DIN-5008-ish letter layout, footer with Pflichtangaben (Steuernummer, Bank, HRB where set).
