# 15 — Frontend Architecture (Next.js 16)

Next.js 16 App Router · React 19 · TypeScript strict · Tailwind CSS v4 · shadcn/ui · TanStack Query v5 · Zustand · next-intl (de default).

## 15.1 Monorepo layout

```
apps/
├─ web/            # tenant app + customer portal + kiosk (one Next app, three route groups)
│  └─ src/
│     ├─ app/
│     │  ├─ (auth)/login, invite/[token], forgot/…
│     │  ├─ (app)/                       # authenticated tenant shell (sidebar layout)
│     │  │  ├─ dashboard/
│     │  │  ├─ kunden/            page + [id]/(uebersicht|fahrzeuge|auftraege|rechnungen|kommunikation|dokumente)
│     │  │  ├─ fahrzeuge/[id]/
│     │  │  ├─ auftraege/         board/ · plantafel/ · [id]/ · neu/
│     │  │  ├─ annahme/           # Dialogannahme wizard (mobile-first)
│     │  │  ├─ termine/
│     │  │  ├─ angebote/ rechnungen/ zahlungen/
│     │  │  ├─ lager/             artikel/ · bewegungen/ · reifenhotel/ · inventur/ · lieferanten/
│     │  │  ├─ automationen/      uebersicht/ · regeln/[id]/ · protokoll/ (ledger)
│     │  │  ├─ abos/
│     │  │  ├─ team/              mitarbeiter/ · zeiten/ · abwesenheiten/
│     │  │  ├─ berichte/
│     │  │  ├─ scan/              # QR scanner (mobile bottom-nav target)
│     │  │  └─ einstellungen/     werkstatt/ · rollen/ · vorlagen/ · buchung/ · integrationen/ · abrechnung/
│     │  ├─ (portal)/portal/…     # customer portal (own minimal layout, portal guard)
│     │  ├─ (station)/station/    # kiosk fullscreen (token auth, no app chrome)
│     │  └─ q/[token]/            # QR resolver landing (route handler → redirect/mini page)
│     ├─ components/              # app-specific composites (feature folders mirror app/)
│     ├─ lib/                     # api client, auth, query keys, utils, zod schemas
│     ├─ stores/                  # zustand: ui.ts, scanner.ts, annahme-draft.ts, timer.ts
│     └─ messages/de.json         # next-intl
├─ admin/          # super-admin Next app (separate deploy, platform guard)
packages/
├─ ui/             # shared shadcn-based component library + tailwind preset + tokens
├─ api-client/     # generated from OpenAPI (orval) → typed fetchers + TanStack Query hooks
└─ config/         # eslint, tsconfig, tailwind preset shared
```

pnpm workspaces + Turborepo (`build`, `lint`, `typecheck`, `test` pipelines).

## 15.2 Data layer

- **All server state via TanStack Query** with generated hooks from `packages/api-client` (orval reads Scramble's OpenAPI → zero hand-written fetch types; regenerated in CI when spec changes).
- Query keys convention `[domain, entity, params]`; central invalidation map (e.g. mutation `workOrders.updateStatus` invalidates `['work-orders']`, `['dashboard']`). Optimistic updates only for: board drag, task check, timer start/stop.
- Auth/CSRF: cookie-based (Sanctum); `apiFetch` wrapper handles `X-XSRF-TOKEN`, 401 → redirect login, 423 → suspended screen, RFC 7807 parsing into form errors.
- **Bootstrap:** `GET /api/v1/me` → `{user, company, permissions[], features[], limits, running_timer}` cached as `['me']`; refreshed on focus. Gate components read from it (no extra roundtrips).
- Polling defaults: board/plantafel 15 s, dashboard 60 s, notifications 30 s (SSE/websockets later behind flag).
- **Rendering strategy:** the tenant app is a client-side SPA on Next (all `(app)` pages `"use client"` with prefetch in route loaders where useful). RSC/SSR used for: portal pages (fast first paint on phones), QR mini pages, auth pages. Keeps auth simple (cookies work server-side via same-origin rewrite `app.werkstatt-os.de/api/* → api.werkstatt-os.de`).

## 15.3 Permission & feature gating

```tsx
// usePermission / useFeature read the /me payload
<Can permission="invoices.manage" fallback={null}><InvoiceActions/></Can>
<FeatureGate feature="tire_hotel" fallback={<UpsellCard feature="tire_hotel"/>}>…</FeatureGate>
```

- Route-level: `(app)/layout.tsx` guards auth; per-page `requiredPermission` map checked in a client guard → 403 page. Nav items filter themselves by permission+feature (single source `navigation.ts`).
- `UpsellCard` renders for plan-gated features (marketing moment, links to plan settings) vs. `null` for permission-denied.
- Backend re-checks everything; UI gating is UX only (doc 12).

## 15.4 State (Zustand — UI state only)

`ui` (sidebar, density, active location) · `scanner` (camera session, last scan, offline queue) · `annahmeDraft` (wizard persistence via `persist` middleware → survives reload/offline) · `timer` (running work timer mirror for global header widget) · `commandPalette`. Server data never lives in Zustand.

## 15.5 Forms & validation

react-hook-form + zod resolvers; zod schemas colocated in `lib/schemas` and kept 1:1 with API FormRequests (generated types anchor them). Money inputs via dedicated `<MoneyInput/>` (cents ↔ display, de-DE format), Kennzeichen input with auto-format, date handling `date-fns` + `de` locale, all timestamps displayed Europe/Berlin.

## 15.6 Mobile & PWA

- PWA manifest + service worker (`@serwist/next`): installable, offline shell for `(app)` mobile routes; **offline queues** for scanner actions, time events and Annahme photos (IndexedDB, background sync with original timestamps; conflict = server wins + toast).
- Camera: `<CameraCapture/>` component (getUserMedia, fallback `<input capture>`); client-side compression (~1600 px webp) before upload; uploads resumable-lite (retry with backoff).
- Bottom tab bar on <md: Start · Aufträge · **Scan** · Termine · Mehr. Kiosk `(station)` locks fullscreen, big-button UI, no navigation.

## 15.7 Key screen implementations (notes)

- **Board:** `@dnd-kit` columns by status; card = plate, customer, model, badges (approval pending, QC), assignee avatars; drag → status mutation (guard illegal transitions client-side from the same status map the API exposes).
- **Plantafel:** custom CSS-grid week/day view (resources × time), dnd to schedule; virtualized rows; conflicts highlighted.
- **Command palette (⌘K):** global search endpoint (customers, vehicles by plate, orders, invoices, parts) + quick actions ("Neuer Auftrag", "Annahme starten").
- **Annahme wizard:** stepper with local draft; SVG damage map component (`<VehicleDamageMap/>` with pointer events → normalized coords); signature canvas (`signature_pad`).
- **Automation builder:** trigger/condition/step cards with zod-driven config forms per action type; dry-run preview modal (calls `/automation/rules/preview`).
- **Portal approval page:** server-rendered, zero-JS-critical (works on ancient phones), progressive enhancement for comments.

## 15.8 Quality gates

- TypeScript strict, no `any` in `lib`/`packages`; ESLint (typescript, react-hooks, tailwind plugins).
- Playwright E2E against seeded demo tenant: login, create customer→vehicle→order→annahme→KVA→approve (portal)→invoice; mobile viewport suite for scanner/annahme/kiosk.
- Storybook for `packages/ui` (visual reference; chromatic optional).
- Web vitals budgets: app LCP < 2.5 s (mid-tier Android, Fast 3G portal pages), bundle: route JS < 250 kB gz for portal, < 450 kB app shell.
