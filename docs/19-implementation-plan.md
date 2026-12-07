# 19 — Development Implementation Plan

Ordered, dependency-aware tasks. Work strictly top-down inside a phase; tasks marked ∥ can run in parallel with their neighbor. Every task: **Goal · Depends · Files/Modules · Acceptance criteria (AC)**. Global definition of done applies on top (README): quality gates green + tenancy suite green + tests listed in AC.

Conventions used below: `api:` = Laravel repo paths under `api/`, `web:` = `apps/web/src`, `admin:` = `apps/admin`, `ui:` = `packages/ui`. Spec references (docs 04–16) are part of the task input — read them before starting a task.

---

## Phase 1 — Sellable MVP (T01–T39)

**T01 · Monorepo scaffold**
Goal: pnpm + Turborepo workspace with `apps/web`, `apps/admin`, `packages/{ui,api-client,config}`, `api/` (Laravel 12 skeleton), root `README`, `.editorconfig`, `.nvmrc`.
Depends: —. Files: repo root, `turbo.json`, `pnpm-workspace.yaml`, `api/composer.json`.
AC: `pnpm install && pnpm build` succeeds; `composer install && php artisan about` runs; Turborepo caches builds.

**T02 · Docker dev environment**
Goal: `docker-compose.dev.yml`: postgres:17, redis:7, minio (+bootstrap bucket), mailpit, gotenberg:8; Laravel runs locally (php artisan serve or FrankenPHP) against them; `make dev` one-shot.
Depends: T01. Files: `docker/`, `Makefile`, `api/.env.example`.
AC: fresh clone → `make dev` → API health endpoint 200, mail visible in Mailpit, file upload lands in MinIO, PDF probe via Gotenberg works.

**T03 · Laravel base & quality tooling**
Goal: base config (Postgres, Redis queues/cache/session, Horizon, Sentry stub), Pint + Larastan lvl 8 + Pest configured, `HasUuidV7` trait, Money value helpers, RFC 7807 exception renderer, `/api/v1/health`.
Depends: T02. Files: `api/app/Models/Concerns/HasUuidV7.php`, `api/app/Support/Money.php`, `api/app/Exceptions/`, `api/config/*`.
AC: `composer quality` (pint --test, larastan, pest) green; problem+json rendered for validation & 404; Horizon dashboard boots locally.

**T04 · Next.js base + UI package**
Goal: `apps/web` Next 16 App Router TS strict, Tailwind v4 + shadcn/ui initialized in `packages/ui` with tokens from doc 16 (status palette, dark mode), next-intl (de), base layouts for `(auth)`/`(app)` shells, ESLint config package.
Depends: T01. Files: `ui:*`, `web:app/(auth)`, `web:app/(app)/layout.tsx`, `web:messages/de.json`.
AC: `pnpm dev` renders shell with sidebar/topbar placeholders in light+dark; `tsc --noEmit` clean; Storybook renders Button/Badge with status variants.

**T05 · CI pipeline**
Goal: GitHub Actions: PHP job (pint, larastan, pest w/ services postgres+redis), JS job (lint, typecheck, build, vitest), docker build check; branch protection doc.
Depends: T03, T04. Files: `.github/workflows/ci.yml`.
AC: PR runs all jobs < 10 min; failing test blocks merge.

**T06 · API auth (Sanctum SPA)**
Goal: cookie-based auth per doc 14.3: login/logout, CSRF, session config for subdomains, rate limiting, password reset + invitation acceptance endpoints, TOTP optional (owner), `users` migration.
Depends: T03. Files: `api:Domain/../AuthController` (cross-domain `app/Http/Controllers/Auth*`), `routes/api.php`, migrations.
AC: Pest: login sets cookie, protected route 401→200, lockout after 10 fails, reset flow via Mailpit, invited user completes setup; CORS/credentials verified from `localhost:3000`.

**T07 · Auth UI + `/me` bootstrap**
Goal: login/forgot/invite pages; `apiFetch` wrapper (CSRF, 401/423 handling); `GET /me` endpoint returning user+company+permissions+features+limits; `['me']` query + `useMe/usePermission/useFeature` hooks; guarded `(app)` layout.
Depends: T04, T06. Files: `web:lib/api.ts`, `web:lib/auth/*`, `api:MeController`.
AC: login redirects to dashboard; refresh keeps session; logout clears; `/me` payload snapshot-tested; suspended tenant (fixture) sees lock screen.

**T08 · Tenancy core + RLS + isolation test kit**
Goal: `companies` migration; `BelongsToCompany` + `CurrentTenant` + `SetTenantContext` (incl. `set_config`) per doc 14.2; `TenantJob` base; RLS migration helper applying policies to registered tables; **tenancy Pest kit** that auto-asserts cross-tenant 404 for every `/api/v1` route.
Depends: T06. Files: `api:Support/Tenancy/*`, `api:app/Models/Concerns/BelongsToCompany.php`, `tests/Tenancy/*`.
AC: two seeded tenants: A's user never reads/writes B's rows (kit green); raw SQL as app role without `app.company_id` returns 0 rows on RLS tables; queued job restores tenant context (test).

**T09 · Tenant signup & onboarding wizard**
Goal: public signup (company+owner) → trial tenant provisioning action (roles seed, settings defaults, counters, recipe placeholders); onboarding wizard UI (Werkstatt-Daten, Logo, Öffnungszeiten, Steuernummer, invite team) with checklist persistence.
Depends: T08, T07. Files: `api:Domain/Platform/Actions/ProvisionTenant.php`, `web:app/(auth)/registrieren`, `web:(app)/onboarding`.
AC: signup → usable tenant in < 5 s; provisioning idempotent (retry-safe test); checklist completion stored; second signup with same email rejected cleanly.

**T10 · Permission registry + enforcement**
Goal: spatie/permission (teams=company_id, guards web/portal/platform); `PermissionRegistry` (all strings from doc 03 matrix + labels); `permissions:sync`; route middleware + base policies wiring; 403 problem responses.
Depends: T08. Files: `api:Support/Authorization/PermissionRegistry.php`, `api:Console/Commands/SyncPermissions.php`, policies per existing domain.
AC: sync idempotent; removing a permission from registry + sync marks orphans (report, not delete); endpoint annotated with `permission:customers.view` rejects user without it (test matrix for 5 default roles).

**T11 · Default roles + frontend gating**
Goal: per-tenant seed of 5 default roles with doc 03 matrix; `<Can>`/`usePermission` + nav filtering from `/me`; 403 page.
Depends: T10, T07. Files: `web:components/auth/Can.tsx`, `web:lib/navigation.ts`.
AC: mechanic fixture sees only permitted nav + gets 403 page on direct URL; owner sees all; snapshot test of nav per role.

**T12 · Feature flags core**
Goal: Pennant setup; `plans` + `plan_features` migrations + seed matrix (doc 17); resolution service (kill-switch→override→plan→default) + `EnsureFeatureEnabled` middleware + flags into `/me`; `<FeatureGate>` + `UpsellCard`.
Depends: T08. Files: `api:Domain/Platform/Features/*`, `web:components/FeatureGate.tsx`.
AC: matrix change reflects without deploy (cache invalidation test); Starter tenant hitting Pro route gets 403-flagged problem + UI shows UpsellCard; kill switch wins over override (unit tests on resolver).

**T13 · Model conventions + audit core + seed harness**
Goal: `Auditable` trait writing `audit_logs` (partitioned migration) per doc 12.4; seeder harness + factories foundation; `usage_metrics` table + `UsageMetricsListener` skeleton.
Depends: T08. Files: `api:app/Models/Concerns/Auditable.php`, `database/factories/*`, migrations.
AC: update on flagged model writes diff row (masked fields test); partitions auto-created for next month (command test); factories create a coherent mini-tenant.

**T14 · Customers module**
Goal: migrations (customers per doc 13.5), CRUD API (+archive, merge action), trgm search endpoint, list UI (virtualized table, filters), detail shell with tabs, quick-create dialog (≤10 s flow), dedupe warning.
Depends: T10–T13. Files: `api:Domain/Crm/*`, `web:(app)/kunden/*`.
AC: search 50k fixture rows < 300 ms (seeded perf test); merge re-parents vehicles/orders (feature test); duplicate phone warns but allows; audit rows on update/delete.

**T15 · Consents + communications timeline**
Goal: `customer_consents` (append-only) + `communications` migrations; consent editor UI with proof note; unified timeline component (communications+notes+audit-lite) on customer detail; `CommunicationLogger` service used by mail sends.
Depends: T14. Files: `api:Domain/Crm/…`, `api:Domain/Messaging/CommunicationLogger.php`, `web:kunden/[id]/kommunikation`.
AC: latest-consent-wins helper unit-tested; every Mailable sent through logger appears once in timeline with status; consent change writes audit + `ConsentChanged` event.

**T16 · CSV import**
Goal: import wizard (upload→mapping→dry-run→commit) for customers+vehicles combined; queued processing with progress; dedupe report; error row download.
Depends: T14, T17-schema (vehicles migration can land here). Files: `api:Domain/Crm/Imports/*`, `web:(app)/einstellungen/import`.
AC: 5k-row file imports < 60 s with progress UI; dry-run mutates nothing (test); malformed rows collected not fatal; re-import same file creates 0 duplicates (external-id/heuristic documented).

**T17 · Vehicles module + KBA + mileage**
Goal: vehicles/mileage_logs/kba_types migrations + seed subset; CRUD API with HSN/TSN autofill endpoint; vehicle form (Schein-graphic hint), plate normalization, VIN checksum validation; mileage log capture; customer↔vehicle transfer action.
Depends: T14. Files: `api:Domain/Vehicles/*`, `web:(app)/fahrzeuge/*`.
AC: entering seeded HSN/TSN autofills brand/model (test); duplicate active plate warns; transfer preserves history ownership stamps; mileage monotonicity warning (not block) tested.

**T18 · Vehicle timeline + documents**
Goal: media integration (medialibrary + MinIO, private) for vehicle documents; aggregated timeline endpoint (service_records placeholder + orders + invoices + mileage + docs) + UI with due-date panel (next_hu editable).
Depends: T17. Files: `api:Domain/Vehicles/TimelineQuery.php`, `web:fahrzeuge/[id]`.
AC: timeline merges sources sorted desc with type icons (snapshot); document upload/download via signed URL only (direct bucket URL 403 test); HU date renders "fällig in X" logic.

**T19 · Work orders core (status machine)**
Goal: migrations (work_orders, items, status_events, assignees, tasks per 13.6); `WorkOrderStatus` transition map + guarded transition action emitting `WorkOrderStatusChanged`; number sequence; CRUD API; detail endpoint with includes.
Depends: T17. Files: `api:Domain/WorkOrders/*`.
AC: full legal-transition matrix unit test (allowed + rejected 409); status events rows complete; number format `A-2026-00001` gapless under parallel creation (lock test).

**T20 · Work order items + pricing**
Goal: item CRUD with types, VAT, discount; totals calculator (per-rate breakdown, cents-safe) denormalized to order; approval_status fields; labor est/actual minutes.
Depends: T19. Files: `api:Domain/WorkOrders/Actions/*`, `api:Support/Money`.
AC: totals property-based tests (rounding per line, 19/7 mixed) match expected德; item reorder persists; approval fields default `not_required` and lock after decision.

**T21 · Board + list UI**
Goal: Kanban board (dnd-kit) per doc 15/16 + list view with filters; order detail page (header/status stepper/items table/right rail skeleton); new-order quick dialog; global search integration for plates.
Depends: T19, T20, T11. Files: `web:(app)/auftraege/*`.
AC: drag between allowed columns mutates + optimistic-rolls-back on 409 (mock test); board 15 s poll updates; Playwright: create order → move through pipeline.

**T22 · Order media, tasks, comments**
Goal: photo/video upload on orders (compression client-side), findings gallery with share-flag; task checklist CRUD + QC template application; internal comments.
Depends: T21. Files: `api:Domain/WorkOrders/…Media…`, `web:auftraege/[id]/*`.
AC: 10-photo batch from mobile uploads reliably on throttled network (retry test manual); QC template instantiates tasks on entering `qualitaetskontrolle`; share-flagged media only ones exposed to (later) portal serializer.

**T23 · Appointments + resources + calendar**
Goal: resources CRUD (lifts); appointments CRUD with conflict validation; week/day calendar UI (non-dnd v1) + link order↔appointment; `AppointmentBooked/Missed` events (missed via daily job).
Depends: T19. Files: `api:Domain/Scheduling/*`, `web:(app)/termine/*`.
AC: overlapping booking on same resource rejected (constraint test); calendar shows resource lanes; marking no-show emits event (asserted).

**T24 · Dialogannahme backend + PDF**
Goal: inspection_reports migration + API (draft/patch/complete); damage coordinates model; Gotenberg PDF template (protocol per doc 16.6) + storage + email to customer; emits `InspectionCompleted`, `MileageLogged`.
Depends: T19, T18. Files: `api:Domain/Inspections/*`, `api/resources/views/pdf/annahme.blade.php`.
AC: completing generates PDF < 10 s with damage markers positioned (visual fixture test); mileage log written; email in Mailpit with PDF attached.

**T25 · Dialogannahme wizard UI**
Goal: mobile-first stepper per doc 04 §4.4 incl. camera capture, damage map component, checklist, signature pad; Zustand draft persistence; entry points (order, vehicle, scan).
Depends: T24. Files: `web:(app)/annahme/*`, `ui:VehicleDamageMap`, `ui:SignaturePad`.
AC: Playwright mobile viewport: full wizard → PDF link; reload mid-wizard restores draft; all touch targets ≥44 px (axe/manual checklist).

**T26 · QR tokens + resolver + labels**
Goal: qr_tokens migration + issue/revoke API; `go.`-style resolver route (`/q/{token}`) with role-aware redirects per doc 04 §4.5 (staff vs anonymous vehicle mini-page); label PDF generation (single, A4 sheet, badge) with tenant logo.
Depends: T19, T17. Files: `api:Domain/Qr/*`, `web:app/q/[token]`, label blade templates.
AC: staff scan→order view; anonymous vehicle scan → mini page without personal data (test); revoked token → friendly 410 page; A4 sheet aligns to Avery grid (PDF snapshot).

**T27 · Scanner UI + shop-floor flows**
Goal: in-app scanner page (zxing/BarcodeDetector) with torch, history; flows: order scan → mobile order view (tasks, status buttons, photo, timer stub); part scan → part card (stub until T47); offline scan queue.
Depends: T26. Files: `web:(app)/scan`, `web:components/scanner/*`.
AC: scan→screen < 2 s (lighthouse trace); wrong-tenant token → 404 page; offline scan queues and replays (mock service worker test).

**T28 · Employee profiles (basic)**
Goal: employee_profiles + qualifications + availabilities migrations; team UI (list, profile, quals with expiry badges, absence entry); badge QR issuance (uses T26); PIN set.
Depends: T10, T26. Files: `api:Domain/People/*`, `web:(app)/team/*`.
AC: expiry alert notification generated for fixture expiring in 14 d (time-frozen test); badge PDF prints; absences render in calendar overlay (T23 integration).

**T29 · Time tracking core + mobile timer**
Goal: time_entries per doc 13.7 with one-running-timer index; clock/attendance + work-timer endpoints; mobile UI (order view start/stop, global header widget); timesheet month view + CSV export; correction flow with audit.
Depends: T28, T21. Files: `api:Domain/People/Time*`, `web:(app)/team/zeiten`, timer widget.
AC: second timer start auto-stops first (test); break-rule warning on seeded >6 h day; export sums match to minute; corrections keep original (adjusted_from chain test).

**T30 · Kiosk station**
Goal: kiosk_stations pairing (code → token) + `station.` route group fullscreen UI (badge scan/PIN → Kommen/Pause/Gehen/Auftrag starten); offline queue with true timestamps; station revocation.
Depends: T29, T27. Files: `api:routes/kiosk.php`, `web:app/(station)/station/*`.
AC: pairing flow E2E; clock action < 2 s; 8 h-offline queued events sync with original times (test); revoked station locked out immediately.

**T31 · Billing documents core + finalize**
Goal: billing_documents/items/counters/payments migrations; quote+invoice creation from order (snapshot copy); finalize action (gapless number, integrity hash, immutability trigger); credit-note generation; Kleinunternehmer flag handling.
Depends: T20. Files: `api:Domain/Billing/*`, migration with trigger SQL.
AC: parallel finalize keeps gapless (concurrency test); UPDATE on finalized items rejected at DB level (test); credit note reverses totals; hash chain verifies (`billing:verify` command).

**T32 · Document PDFs + dispatch**
Goal: KVA/invoice/credit templates (doc 16.6, §14 UStG fields); Gotenberg render pipeline + archive storage (write-once bucket); send via email (logger from T15) with signed download link; document UI (editor + preview + finalize dialog).
Depends: T31, T24-pipeline. Files: pdf blades, `web:(app)/rechnungen/*`, `web:(app)/angebote/*`.
AC: rendered invoice passes mandatory-fields checklist test (parses PDF text); email dispatch logged; preview matches finalized PDF (same template path).

**T33 · Payments + overdue**
Goal: payment recording UI/API (partial), status roll-up, `invoices:mark-overdue` job + `InvoiceOverdue` event; receivables screen with aging buckets; manual Zahlungserinnerung/Mahnung documents (level, fee).
Depends: T31. Files: `api:Domain/Billing/Payments*`, `web:(app)/zahlungen`.
AC: partial payments compute status correctly (table test); overdue job idempotent; Mahnung PDF includes level fee; aging buckets reconcile with fixtures.

**T34 · Service records + schedules**
Goal: service_records + service_schedules migrations; service-type taxonomy + item→type mapping (defaults + tenant mapping UI light); completion confirmation step writing records; schedule recompute (intervals + km/day forecast) job + due-date panel wiring (T18).
Depends: T31 (completion path), T17. Files: `api:Domain/Automation/Schedules/*`, `web:auftraege/[id]/abschluss`.
AC: brief example verified: oil recorded 15.07.2026 → next_due 15.07.2027 (test); km-forecast picks earlier date when km-based sooner; ≥1 service record required nudge appears on completion without detection.

**T35 · Automation engine core**
Goal: automation_rules/occurrences/executions migrations; RuleEngine (event lane listener + condition evaluator), `automation:tick` (due dispatch, horizon materialization, goal evaluation) per doc 05; consent/quiet-hours/caps gates; idempotency keys.
Depends: T34, T15. Files: `api:Domain/Automation/*` (Engine, ConditionEvaluator, GoalEvaluator, Tick command).
AC: doc 05 §5.10 scenarios as Pest tests (frozen time): 3 executions materialized; booking cancels future steps + converts occurrence; duplicate tick sends nothing twice (unique-key concurrency test); quiet-hours shifts send time.

**T36 · Messaging templates + email channel + starter recipes**
Goal: message_templates migration + rendering service (placeholders whitelist); notification channel wiring through CommunicationLogger; seed **R1 Öl, R2 Radschrauben, R3 HU, R11 Zahlungserinnerung, R15 Willkommen** with German copy; simple recipes settings page (toggle + edit templates + per-rule stats stub).
Depends: T35. Files: `api:Domain/Messaging/*`, seeders, `web:(app)/automationen`.
AC: E2E: complete tire-change order → T+3d email materialized with booking link; template edit affects next render only; toggling recipe off cancels planned executions (policy: keep-sent history).

**T37 · Dashboard v1 + demo tenant + E2E**
Goal: dashboard endpoints (KPIs per doc 16.4) + UI; demo tenant seeder „Musterwerkstatt Meyer" (full object graph incl. running automations); Playwright suite covering the golden path (login→customer→vehicle→order→annahme→KVA link approval→invoice→payment).
Depends: T14–T36. Files: `api:Domain/Platform/Seeders/DemoTenant.php`, `web:(app)/dashboard`, `e2e/*`.
AC: fresh env + seed → all dashboard cards non-empty; golden-path E2E green in CI; approval via signed link (pre-portal page) works on mobile viewport.

**T38 · SaaS billing (Stripe) + limits**
Goal: Cashier integration (checkout, customer portal, webhooks), trial logic, plan switch, `billing_status` lifecycle incl. suspend lock (423 + UI screen); usage counters enforcement (users, automation sends) with 80 %/100 % behavior.
Depends: T12, T09. Files: `api:Domain/Platform/Billing/*`, `web:(app)/einstellungen/abrechnung`.
AC: Stripe test-mode E2E: subscribe→invoice→webhook activates; past_due → banner, suspended → lock; send-cap hard stop pauses queue + notifies owner (test).

**T39 · Production deployment (go-live)**
Goal: implement doc 21: compose.prod, Traefik TLS, GitHub Actions deploy (build→registry→migrate→up), backups (nightly dump → Hetzner Storage Box + restore script), Sentry, Uptime Kuma, runbook.
Depends: T01–T38 green. Files: `docker/production/*`, `.github/workflows/deploy.yml`, `docs/runbook.md`.
AC: zero-downtime deploy demonstrated (health-gated swap); restore drill on staging from last night's backup < 30 min; error thrown in staging appears in Sentry.

---

## Phase 2 — Automation & portal (T40–T55)

**T40 · Automation builder UI**
Goal: rule editor per doc 05 §5.7 (trigger/conditions/steps/goal cards, zod-config per action), versioning on edit, dry-run preview endpoint + modal, test-send.
Depends: T35/T36. AC: building R4-equivalent rule from scratch works E2E; activation forces preview; in-flight occurrences keep old version (test).

**T41 · Ledger + attribution dashboard**
Goal: executions ledger screen (filters, reason chips, rendered message expand); attribution pipeline (occurrence→appointment→invoice revenue) + dashboard "Automatisierung" card + per-rule stats.
Depends: T35, T33. AC: paid invoice from converted occurrence increments attributed revenue exactly once (test); ledger answers "why skipped" with reason.

**T42 · SMS channel**
Goal: seven.io channel + delivery webhooks; consent gating UX (customer edit + import mapping); quiet-hours/caps settings UI; fallback channel logic.
Depends: T36. AC: sandbox SMS sent+delivery status updates communication row; no-consent skip visible in ledger; cap enforcement test.

**T43 · Portal foundation**
Goal: portal_accounts/tokens migrations + portal guard endpoints (magic link, session); `(portal)` layout with tenant branding; invite flows (from customer detail + Annahme).
Depends: T15. AC: magic link login E2E; branding pulls tenant logo/colors; cross-tenant portal token useless (test).

**T44 · Portal approvals**
Goal: quote presentation page (items, photos, plain texts), per-item approve/decline + comment, immutable decision snapshot, board/live reflection, notification to office.
Depends: T43, T32. AC: doc 06 acceptance: email link → decision → order updates < 10 s; snapshot hash stored; declined item triggers `quote.item_declined` event.

**T45 · Portal vehicles/invoices/profile**
Goal: dashboard, vehicle timeline (shared serializer with share-flags), invoice list+PDF, profile+consent management, account deletion request; **GDPR endpoints** tenant-side (export ZIP, anonymize action honoring retention).
Depends: T43. AC: portal shows only own data (tenancy kit extended to portal guard); consent toggle writes consent row; export ZIP contains JSON+PDFs; anonymize keeps finalized invoices readable but de-identified elsewhere.

**T46 · Booking engine + public booking**
Goal: bookable services config, slot engine (resources capacity + lead time), portal booking + public page (`/w/{slug}/termin` + QR mini-page CTA), ICS, reschedule/cancel; emits `AppointmentBooked` with occurrence attribution param.
Depends: T23, T43. AC: concurrency: two clients on last slot → one 409 (constraint test); booking from reminder deep link stamps occurrence (attribution E2E with T41); tenant can disable public page.

**T47 · Inventory core**
Goal: parts/locations/movements/levels/suppliers migrations + CRUD; goods-in flow; markup matrix; ledger invariant job; part QR resolution completing T27 stub.
Depends: T27. AC: ledger Σ = level check job green on fixtures + drift alert on tampered fixture; goods-in updates purchase price optionally; negative-stock guard honors tenant setting.

**T48 · Consumption + low stock**
Goal: order-item ↔ part linkage consuming on completion; scan-to-consume flow (shelf→order→qty); `StockBelowMinimum` event + recipe (internal task/digest); purchase suggestion list.
Depends: T47, T35. AC: completion books movements exactly once (idempotent re-completion test); below-min fires once per crossing (hysteresis test); suggestion groups by supplier.

**T49 · Reifenhotel**
Goal: tire_storages per doc 09.5: einlagern wizard (treads, photos, location, label), auslagern in tire-change flow (writes `tire_change` service record → R2), search + capacity view, season fee billing item template.
Depends: T47, T34. AC: full einlagern→auslagern cycle E2E; storage QR resolves after simulated 6 months; low-tread upsell task created from fixture.

**T50 · Customer subscriptions v1**
Goal: products + customer_subscriptions + redemptions per doc 07; period-roll job + invoice generation; SEPA pain.008 export; redemption in order items; portal view + Kündigungsbutton flow.
Depends: T31, T45. AC: doc 07 acceptance set (snapshot immutability, idempotent roll, notice-period end date, over-redemption block) as tests; pain.008 validates against schema.

**T51 · E-Rechnung**
Goal: ZUGFeRD 2.x embedding on finalize (horstoeko), XRechnung UBL export per customer flag (Leitweg-ID), EN 16931 validator in CI for templates.
Depends: T32. AC: generated samples pass validator; B2C default unaffected; customer flag switches attachment set.

**T52 · DATEV export**
Goal: monthly Buchungsstapel (EXTF CSV) generator with account mapping settings + document ZIP; export screen with period lock marker.
Depends: T31/T33. AC: fixture month exports; CSV structure matches DATEV EXTF spec (golden file); re-export identical (determinism).

**T53 · Plantafel**
Goal: resource×time grid (day/week), dnd scheduling of orders/appointments, absence shading, now-line, unscheduled tray.
Depends: T23, T29-absences. AC: drag reschedules with conflict rejection; 20 resources × week renders < 100 ms interactions (profiling note); Playwright drag test.

**T54 · Notifications center + remaining recipes**
Goal: in-app bell + list (database channel); recipes R4–R10, R12–R14, R16 seeded with templates; recipe stats page live.
Depends: T36, T42. AC: each recipe has a frozen-time activation test; review-request (R12) suppressed by complaint tag test; bell badge realtime-ish (poll).

**T55 · Hardening & GDPR tooling wrap**
Goal: tenant full-export (owner-triggered ZIP), deletion scheduling flow, consent audit view; load test (k6: 200 concurrent users on board/dashboard), index review; accessibility pass (axe) on top 10 screens.
Depends: phase complete. AC: export ZIP completeness checklist; k6 p95 < 400 ms API on staging data volume (10k vehicles); axe critical = 0.

---

## Phase 3 — AI & platform depth (T56–T65)

**T56 · AI foundation**
Goal: `anthropic-ai/sdk` integration; `AiService` (prompt templates from `resources/ai/prompts`, streaming SSE endpoint, structured-output validation, error posture); `ai_usages` metering + plan quotas; tenant opt-in setting + `ai_assistant` flags.
Depends: T12, T38. AC: quota exhaustion behavior per doc 11; usage rows reconcile with mocked token counts; opt-out hides all AI UI.

**T57 · F1 report writer**
Goal: generate invoice text + customer explanation from order context; streaming editor integration (accept/edit/discard tracked); tone setting.
Depends: T56. AC: golden-prompt eval fixtures pass property checks (German, no invented prices); acceptance tracking writes outcome; 8 s p95 streamed start < 2 s.

**T58 · F6 Fahrzeugschein scan**
Goal: photo → structured extraction (plate/FIN/HSN/TSN/EZ) with confidences → prefilled vehicle form.
Depends: T56, T17. AC: fixture Schein images ≥ 90 % field accuracy; low-confidence fields highlighted; bad image → graceful "manuell erfassen".

**T59 · F3 comms drafting** — reply drafts + tone tools + translation in communication view; never auto-send. AC: draft uses thread context (fixture assert); translation roundtrip sanity tests.

**T60 · F2 estimate assistant**
Goal: symptom→suggested items (structured) using tenant history retrieval (pg full-text); insertable chips UI; estimate-vs-actual feedback loop surfacing.
Depends: T56, T29 actuals. AC: suggestions never include unmatched part prices (schema-enforced); Meister-confirm required; history retrieval scoped to tenant (isolation test).

**T61 · WhatsApp channel** — 360dialog integration, template management (Meta approval flow docs), opt-in UX; channel in automations. AC: sandbox template send + status webhook; consent gate test.

**T62 · Admin portal full**
Goal: `apps/admin` complete per doc 12.1: dashboard KPIs, tenant detail + actions (suspend, limits, extend trial), **impersonation** with banner+audit, user tools, announcements; platform roles enforcement.
Depends: T38, T13. AC: impersonated writes carry `impersonator_id` in audit (test); owner notification email on impersonation; suspend locks tenant within one request cycle.

**T63 · Advanced reports** — productivity/margin/cohort reports + CSV export; report permission gating. AC: numbers reconcile with fixture ground truth; heavy queries use dedicated indexes (explain snapshot).

**T64 · Custom roles UI** — tenant role editor (create/clone/edit permission sets, reset defaults), last-owner protection, change audit. AC: doc 12.2 invariants tested; UI groups permissions by registry groups with German labels.

**T65 · Flag admin + scheduling** — super-admin flag matrix UI, tenant overrides with expiry, scheduled activation job. AC: schedule activates within tick (frozen-time test); override expiry auto-reverts.

---

## Phase 4 — Scale (T66+, outline)

T66 multi-location (locations table, resource/user scoping, cross-location reports) · T67 public API + PATs + webhooks + docs portal · T68 TecDoc catalog integration · T69 supplier ordering (TecCom) · T70 DATEV UO API push · T71 Stripe Connect for customer-Abos · T72 white-label portal domains · T73 booking-widget embeds & partner program tooling · T74 AT/CH localization pass. Each gets a full spec when scheduled.

---

## Standing rules for every task

1. Read: this task + referenced spec docs + README decision register.
2. Before coding: restate acceptance criteria as a test list; write/adjust tests alongside implementation (Pest for API, Vitest/Playwright as specified).
3. Never bypass: tenancy trait on new tables (+ add table to RLS registry + tenancy kit), permission middleware on new routes, problem+json error contract, money-in-cents.
4. Migrations: additive only post-T39 (production); destructive changes need explicit down-safe plan.
5. Finish = quality gates + tenancy suite + task AC demonstrably green; note deviations in PR description.
