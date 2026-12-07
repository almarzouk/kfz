# 20 — Security & GDPR (DSGVO)

Data roles: **for tenant business data (their customers, vehicles, invoices) we are Auftragsverarbeiter (Art. 28 processor); the workshop is Verantwortlicher.** For tenant *account* data (users, billing) we are controller. This split drives everything below.

## 20.1 Authentication & session security

- Passwords: argon2id, `Password::defaults()` (min length + breach check); rate limiting (5/min per IP+email), lockout 10 fails/15 min; generic error messages.
- Sessions: Sanctum SPA cookies — `Secure`, `HttpOnly`, `SameSite=Lax`, domain-scoped; absolute lifetime 12 h app / 30 d portal remember; server-side revocation (logout-all).
- 2FA: TOTP mandatory for platform admins, opt-in (recommended banner) for owner role; recovery codes.
- Magic links/deep links (portal, invites, approvals): single-purpose hashed tokens, TTL (login 15 min, approvals 14 d), one-time where sensible, invalidated on use/revoke.
- Kiosk tokens: hashed at rest, scoped to clock endpoints only, revocable, last-seen monitored.

## 20.2 Authorization & tenant isolation (layered)

1. Route middleware (`auth` guard + `permission:`) → 2. Policies (object-level: assignment, portal ownership) → 3. `BelongsToCompany` global scope → 4. **Postgres RLS** (doc 13.1) → 5. CI **tenancy test kit** asserting cross-tenant 404 on every route (doc 14.9).
- Cross-tenant probes return **404** (existence not leaked). IDs are UUIDv7 (non-enumerable).
- Platform access paths (`withoutCompanyScope`, platform role) restricted to `Domain/Platform` + static-analysis rule; impersonation fully audited with owner notification (doc 12.1).

## 20.3 Application security baseline

- OWASP ASVS-L2 orientation: strict validation everywhere (FormRequests), Eloquent bindings tenant-scoped, no raw SQL with interpolation (Larastan rule), output encoding default (React), CSP on all apps (script-src self + hashes; no third-party scripts in app/portal), CSRF via Sanctum, security headers (HSTS, X-Frame-Options deny except portal PDF preview, Referrer-Policy).
- SSRF/file safety: uploads only via signed policies to MinIO; MIME sniffing + extension allowlist; images re-encoded (strip EXIF GPS!) in `media` queue; PDFs served with `Content-Disposition` + sandbox viewer; optional ClamAV container (Phase 3) for office-doc uploads.
- Secrets: `.env` on server only, 1Password/`sops` for team sharing; API keys least-scope; quarterly rotation runbook.
- Rate limits: auth 5/min, API 120/min/user, portal 60/min, messaging endpoints idempotency-keyed.
- Dependency hygiene: Dependabot + `composer audit`/`pnpm audit` in CI; images pinned by digest.
- Logging: structured JSON, no PII in logs beyond IDs (masking helper), request-id correlation → Sentry.

## 20.4 GDPR compliance program

**Lawful bases map (core processing):**

| Processing | Basis |
|---|---|
| Contract execution: orders, invoices, appointments, portal | Art. 6(1)(b) |
| Service reminders tied to the service relationship (HU, Öl, Radschrauben, payment) | 6(1)(b)/(f) — legitimate interest, opt-out always honored; email additionally covered by §7(3) UWG conditions (own similar services, notice at collection, easy opt-out) |
| Marketing campaigns (seasonal, win-back, review requests) via email/SMS/WhatsApp | 6(1)(a) — **explicit consent**, per channel, logged with proof (`customer_consents`) |
| Employee time records | 6(1)(b)/(c) + ArbZG |
| Platform telemetry/usage metrics | 6(1)(f), aggregated |

- **AVV (Art. 28 DPA):** standard contract auto-presented & accepted at signup (versioned, stored per tenant), incl. TOM annex + subprocessor list.
- **Subprocessors (initial):** Hetzner (hosting, DE), Brevo (email, EU), seven.io (SMS, DE), Stripe (payments), Sentry (EU region), Anthropic (AI features — **only when tenant enables AI**; API data not used for training per commercial terms; pseudonymization per doc 11.4). Public list page + change notification.
- **Data subject rights (workshop's customers → we provide tooling):** export (JSON+PDF ZIP, T45), rectification (CRM edit), erasure/anonymization honoring **retention conflicts**: finalized invoices retained (GoBD/AO — invoices ≥ 8 years, books 10 years) with personal fields elsewhere anonymized; consent withdrawal instant.
- **Retention schedule:** invoices/booking data 10 y (safe harbor), time records ≥ 2 y, applicant/none, logs 90 d (auth) / 2 y (audit), backups 30 d rolling. Automated purge jobs with dry-run reports.
- **Records (Art. 30)** template for us + generated processing-record excerpt per tenant; **DPIA-light** documented for automation messaging + AI features.
- Data residency: all primary data + backups in Germany (Hetzner FSN/NBG + Storage Box). No US region defaults; Stripe/Anthropic documented as necessary exceptions in AVV.
- Breach process: detect (Sentry/Uptime/alerting) → assess → 72 h Meldung workflow documented; tenant notification templates prepared.
- Cookies: app/portal use only functional cookies → no consent banner needed; marketing site (if analytics) → Plausible (cookieless) preferred.

## 20.5 Messaging law specifics (§7 UWG / TTDSG)

- Channel capability ≠ permission: engine checks consent class per rule type (doc 05.8). Double-opt-in for portal-collected marketing consent; imports mark consent `source=import_claimed` and restrict to service-relationship messages until re-confirmed (first email includes preference link).
- Every marketing message: identifiable sender, opt-out link (one-click → consent row), Impressum link. Opt-out suppresses at send-time regardless of planned executions.
- WhatsApp: Meta-approved templates only, session rules respected (channel adapter enforces).

## 20.6 Backups & continuity (summary; ops detail doc 21)

Nightly logical dumps + WAL archiving (PITR window 7 d) → encrypted (age) → Hetzner Storage Box (separate credentials) ; MinIO versioned buckets mirrored. RPO ≤ 24 h (target 15 min via WAL), RTO ≤ 4 h. Quarterly restore drill (T39 runbook). Tenant-level export doubles as customer-controlled backup.

## 20.8 Error reporting (Sentry)

WerkstattOS reports unhandled exceptions to Sentry. This is a processor arrangement:

- **Data region:** production DSN must target the EU region (`ingest.de.sentry.io`). Region is a property of the DSN issued when the project is created; it is not selected in code.
- **Processor agreement (AVV):** an Art. 28 DPA with Functional Software, Inc. (Sentry) must be executed before a production DSN is configured. Owner action; not an implementation task.
- **`send_default_pii=false`:** the SDK does not attach user IP, cookies, or request bodies by default.
- **Scrubber denylist:** `before_send` additionally removes the entire request body/payload; the `Authorization`, `Cookie`, `Set-Cookie`, and `X-XSRF-TOKEN` headers; and any key matching `password`, `token`, `secret`, `api_key`, `dsn`, `iban`, `bic`, `vin`, `email`, `phone`, `first_name`, `last_name`, `street`, or `address`.
- **Deliberately retained:** opaque `company_id` and `user.id` (no name, no email), the route *pattern*, HTTP method, release, and environment. These are non-personal identifiers required to attribute a failure to a tenant and a deployed revision.

## 20.9 Security roadmap markers

Phase 2: pentest (external, before portal GA), ClamAV, CSP report-only→enforce. Phase 3: SSO for Enterprise (later), audit-log viewer for tenants. Phase 4: ISO 27001-lite/TISAX orientation memo (fleet customers ask), bug-bounty-lite (security.txt + hall of fame).
