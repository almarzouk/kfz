# 12 — Platform Administration (Super Admin, RBAC, Feature Flags, Audit)

Covers sections 13–16 of the brief: Super Admin SaaS portal · dynamic roles & permissions · feature flags · audit logs.

---

## 12.1 Super Admin portal

Separate Next.js app (`apps/admin` → `admin.werkstatt-os.de`), separate Laravel guard (`platform_admins` table; **no row in tenant `users`**), mandatory TOTP 2FA, IP allowlist optional. Platform roles: `super_admin`, `support_admin`, `billing_admin`, `technical_admin` (matrix in doc 03) — same spatie permission mechanics on the `platform` guard.

### Dashboard
- KPIs: tenants (total/active/trialing/churned), MRR + movement, users, DAU/WAU per tenant cohort, automation sends/day, AI usage, storage.
- Health: queue depth & failed jobs (Horizon API), error rate (Sentry API), scheduled-job heartbeats, disk/DB size.
- Funnels: trial→paid conversion, onboarding checklist completion.

### Tenant management
- List/search tenants; detail: plan, usage vs. limits, feature overrides, users, activity sparkline, invoices (Stripe link), notes.
- Actions: activate/suspend (suspend = 402-style lock screen for tenant users, data retained), change plan/limits override, extend trial, start **impersonation**, trigger full data export, schedule deletion (GDPR offboarding with grace period).
- **Impersonation:** support_admin+ opens tenant app as a chosen user; banner "Support-Modus" visible; write actions allowed but every request audit-logged with `impersonator_id`; sessions max 60 min; tenant owner gets notification email (trust feature).

### User management (cross-tenant)
- Search any user, see status/last login/sessions; actions: send reset link, unlock, force-logout, disable; never see/set passwords.

### Ops extras
- Announcement banners (global/per plan/per tenant, dismissible), maintenance-mode toggle with message, seed/demo-tenant reset button (for sales demos).

---

## 12.2 Dynamic roles & permissions

**Not hardcoded.** Two-layer model on `spatie/laravel-permission` v6:

1. **Permission registry** (code-owned): every permission string (`customers.view`, `invoices.manage`, `automation.manage`, … full seed list in doc 03/13) is declared in one PHP registry file with group + German label + description; `permissions:sync` seeds/updates DB. UI never invents permissions; backend enforces via policies/middleware — the registry is the contract.
2. **Roles** (data-owned): `roles` scoped by team = `company_id`. Tenant owners (with `settings.manage`) can create/edit/delete **custom roles** and re-assign permission sets; the 5 default workshop roles are seeded per tenant (editable copies, "reset to default" available). Platform guard roles managed only by super_admin.

Rules & safety:
- Enforcement points: route middleware (`permission:`), policies (object-level, e.g. mechanic → only assigned work orders), and UI gating from the `/me` payload (`permissions: string[]`). Backend always re-checks — UI gating is UX only.
- Guards: `web` (tenant users), `portal`, `platform` — role/permission tables carry guard_name; no cross-guard leakage.
- Invariants: at least one user with owner-role per tenant (cannot remove last); permission changes emit `PermissionChanged` audit events; super admin can add/remove permissions from the registry only via deploy (deliberate — prevents orphan strings), but can toggle role assignments live.
- Wildcards: owner role uses explicit full set, not `*` (so new permissions ship default-off until sync assigns them per release notes).

---

## 12.3 Feature flags

**Laravel Pennant** (first-party) + plan entitlements. Single resolution function, strictly ordered:

```
resolve(feature, tenant):
  1. global kill_switch(feature) off? → OFF           (super admin emergency)
  2. tenant_override(feature) set?   → its value      (manual enable/disable, beta testers)
  3. plan_entitlement(tenant.plan, feature)? → value  (Starter/Pro/Enterprise matrix, doc 17)
  4. global default → value (usually off for new features = dark launch)
```

- Storage: Pennant `features` table for overrides/defaults + `plan_features` table for the plan matrix; resolution cached per tenant (invalidate on change).
- Flag catalog (initial): `customer_portal`, `automation_engine`, `automation_builder`, `sms_channel`, `whatsapp_channel`, `inventory_module`, `tire_hotel`, `subscriptions_module`, `ai_assistant` (+ per AI feature `ai_report_writer` …), `advanced_reports`, `multi_location`, `api_access`, `online_booking_public`, `plantafel`, `e_invoice_xml`.
- Super admin UI: matrix view (feature × plan), tenant override editor with expiry (auto-revert after beta), **scheduled activation** (activate_at column checked by scheduler), % rollout optional later.
- Frontend receives resolved flags in `/me` bootstrap → `<FeatureGate feature="…">`; backend guards routes with `EnsureFeatureEnabled` middleware. Changing a flag never requires deploy.

---

## 12.4 Audit logs

- `audit_logs` (append-only; monthly partitions): actor (user/portal/platform_admin/system+automation), `impersonator_id` nullable, action verb, subject morph, `changes` JSONB (before/after diff for updates — sensitive fields masked), company_id nullable (platform events), ip, user_agent, created_at.
- **What's always logged:** logins (success/fail), password/2FA changes, permission & role changes, feature-flag changes, plan/subscription changes, tenant suspend/activate, impersonation start/stop + all writes during it, invoice finalize/cancel, GDPR export/delete, settings changes, automation rule changes, consent changes, document deletions.
- Not logged here: routine business reads, individual message sends (they live in `communications`/`automation_executions`).
- Implementation: `Auditable` trait on flagged models + explicit `AuditLogger::log()` calls for non-model events; writes queued (never block requests); no update/delete grants on the table for app role.
- Access: super/technical admin — full; tenant owner — tenant-scoped subset viewer (logins, permission changes, deletions) as a trust feature. Retention: 2 years hot, then archived to object storage.
