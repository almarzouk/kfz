# 13 — Database Design (PostgreSQL 17)

## 13.1 Multi-tenant strategy

**Single database, shared schema, `company_id` discrimination + Row-Level Security.**

Why (vs. schema/db-per-tenant): thousands of small tenants → shared schema keeps migrations O(1), cross-tenant platform analytics trivial, connection pooling simple; isolation is enforced twice:

1. **Application layer:** every tenant model uses the `BelongsToCompany` global scope (doc 14) — queries are auto-filtered, inserts auto-stamped.
2. **Database layer (defense in depth):** RLS enabled on all tenant tables. The Laravel app connects as role `werkstattos_app` (**no** `BYPASSRLS`); a middleware sets the tenant per request:

```sql
-- once per tenant table:
ALTER TABLE customers ENABLE ROW LEVEL SECURITY;
ALTER TABLE customers FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON customers
  USING (company_id = current_setting('app.company_id', true)::uuid);
```

```php
// per request/job (doc 14): DB::statement("SELECT set_config('app.company_id', ?, false)", [$companyId]);
```

Platform/admin queries use role `werkstattos_platform` with a permissive policy (`current_setting('app.is_platform', true) = '1'`). Migrations run as owner role. Note: requires session-consistent connections — run without transaction-pooling PgBouncer (or `SET LOCAL` inside transactions) — deployment doc 21.

**Conventions:** UUID v7 PKs (`uuid` type, app-generated) · `company_id uuid NOT NULL REFERENCES companies` on every tenant table + **leading column of every tenant index** · `created_at/updated_at timestamptz` · soft deletes (`deleted_at`) only where business-meaningful (customers, vehicles, parts, users) · money = `bigint` cents · enums = `text` + CHECK constraint (easier evolution than pg enums) · JSONB for snapshots/flexible payloads, never for queryable core fields.

## 13.2 ERD (core)

```mermaid
erDiagram
    companies ||--o{ users : has
    companies ||--o{ customers : has
    customers ||--o{ vehicles : owns
    customers ||--o{ customer_consents : grants
    customers ||--o{ customer_subscriptions : subscribes
    vehicles ||--o{ mileage_logs : logs
    vehicles ||--o{ service_records : receives
    vehicles ||--o{ service_schedules : plans
    vehicles ||--o{ work_orders : subject_of
    customers ||--o{ work_orders : places
    work_orders ||--o{ work_order_items : contains
    work_orders ||--o| inspection_reports : intake
    work_orders ||--o{ time_entries : consumes
    work_orders ||--o{ appointments : scheduled_by
    work_order_items }o--o| parts : uses
    parts ||--o{ stock_movements : moves
    stock_locations ||--o{ stock_movements : at
    work_orders ||--o{ billing_documents : billed_by
    billing_documents ||--o{ billing_document_items : contains
    billing_documents ||--o{ payments : settled_by
    companies ||--o{ automation_rules : defines
    automation_rules ||--o{ automation_executions : materializes
    companies ||--o{ message_templates : owns
    customers ||--o{ communications : timeline
    customers ||--o| portal_accounts : logs_in
    users ||--o| employee_profiles : profile
    employee_profiles ||--o{ employee_qualifications : holds
    companies ||--o{ qr_tokens : issues
    companies ||--o{ tire_storages : stores
    plans ||--o{ companies : subscribed_by
    plans ||--o{ plan_features : entitles
```

## 13.3 Platform tables (no company_id / landlord scope)

```sql
CREATE TABLE plans (                       -- SaaS plans (Starter/Pro/Enterprise)
  id uuid PRIMARY KEY, key text UNIQUE NOT NULL, name text NOT NULL,
  price_monthly_cents bigint NOT NULL, price_yearly_cents bigint,
  limits jsonb NOT NULL DEFAULT '{}',      -- {users:3, automation_sends:100, ai_actions:0, locations:1, storage_gb:10}
  stripe_price_monthly text, stripe_price_yearly text,
  is_public boolean DEFAULT true, sort int, created_at timestamptz, updated_at timestamptz);

CREATE TABLE plan_features (               -- feature entitlement matrix (doc 12)
  id uuid PRIMARY KEY, plan_id uuid NOT NULL REFERENCES plans,
  feature text NOT NULL, enabled boolean NOT NULL DEFAULT false,
  UNIQUE (plan_id, feature));

CREATE TABLE companies (                   -- the tenant
  id uuid PRIMARY KEY, name text NOT NULL, slug text UNIQUE NOT NULL,
  legal_name text, address jsonb, phone text, email text, website text,
  tax_number text, vat_id text, is_kleinunternehmer boolean DEFAULT false,
  logo_media_id uuid, branding jsonb DEFAULT '{}',          -- colors, portal texts
  plan_id uuid REFERENCES plans, billing_status text NOT NULL DEFAULT 'trialing'
    CHECK (billing_status IN ('trialing','active','past_due','suspended','cancelled')),
  trial_ends_at timestamptz, stripe_customer_id text, stripe_subscription_id text,
  limits_override jsonb,                                     -- super-admin per-tenant override
  settings jsonb NOT NULL DEFAULT '{}',                      -- opening hours, invoice prefix, quiet hours…
  onboarded_at timestamptz, suspended_at timestamptz, deletion_scheduled_at timestamptz,
  created_at timestamptz, updated_at timestamptz);

CREATE TABLE platform_admins (
  id uuid PRIMARY KEY, name text, email text UNIQUE NOT NULL, password text NOT NULL,
  totp_secret text, totp_confirmed_at timestamptz, last_login_at timestamptz,
  disabled_at timestamptz, created_at timestamptz, updated_at timestamptz);

CREATE TABLE kba_types (                   -- HSN/TSN reference (seeded)
  id uuid PRIMARY KEY, hsn text NOT NULL, tsn text NOT NULL,
  brand text, model text, variant text, fuel_type text, power_kw int, engine_code text,
  UNIQUE (hsn, tsn));

-- Pennant `features` table (package migration) + audit_logs / usage_metrics (§13.8)
-- Laravel infra: jobs, failed_jobs, job_batches, cache, sessions, personal_access_tokens (package defaults)
```

## 13.4 Identity & RBAC (tenant scope)

```sql
CREATE TABLE users (
  id uuid PRIMARY KEY, company_id uuid NOT NULL REFERENCES companies,
  name text NOT NULL, email text NOT NULL, password text,
  phone text, locale text DEFAULT 'de', avatar_media_id uuid,
  totp_secret text, totp_confirmed_at timestamptz,
  invited_at timestamptz, joined_at timestamptz, last_login_at timestamptz,
  disabled_at timestamptz, deleted_at timestamptz, created_at timestamptz, updated_at timestamptz,
  UNIQUE (company_id, email));
-- login lookup: UNIQUE INDEX users_email_active ON users (lower(email)) WHERE deleted_at IS NULL
-- (v1: email globally unique for active users → simple login without tenant discriminator)

CREATE TABLE portal_accounts (
  id uuid PRIMARY KEY, company_id uuid NOT NULL REFERENCES companies,
  customer_id uuid NOT NULL REFERENCES customers UNIQUE,
  email text NOT NULL, password text, email_verified_at timestamptz,
  last_login_at timestamptz, disabled_at timestamptz, created_at timestamptz, updated_at timestamptz,
  UNIQUE (company_id, email));

CREATE TABLE portal_tokens (               -- magic links & deep-link approvals
  id uuid PRIMARY KEY, company_id uuid NOT NULL,
  portal_account_id uuid, customer_id uuid NOT NULL,
  purpose text NOT NULL CHECK (purpose IN ('login','approve_quote','view_invoice','book','mandate')),
  subject_type text, subject_id uuid, token_hash text UNIQUE NOT NULL,
  expires_at timestamptz NOT NULL, used_at timestamptz, created_at timestamptz);

-- spatie/laravel-permission v6 tables with teams enabled:
-- roles (id, company_id nullable = team FK, name, guard_name, is_default_template bool)
-- permissions (id, name, guard_name)  + model_has_roles / model_has_permissions / role_has_permissions
```

## 13.5 CRM, vehicles, scheduling

```sql
CREATE TABLE customers (
  id uuid PRIMARY KEY, company_id uuid NOT NULL REFERENCES companies,
  type text NOT NULL DEFAULT 'private' CHECK (type IN ('private','business')),
  salutation text, first_name text, last_name text, company_name text, contact_person text,
  email text, phone text, mobile text, address jsonb,
  preferred_channel text, tags text[] NOT NULL DEFAULT '{}',
  notes text, source text, portal_invited_at timestamptz,
  archived_at timestamptz, deleted_at timestamptz, created_at timestamptz, updated_at timestamptz);
CREATE INDEX customers_search ON customers USING gin (
  company_id, (coalesce(first_name,'')||' '||coalesce(last_name,'')||' '||coalesce(company_name,'')) gin_trgm_ops);
CREATE INDEX customers_phone ON customers (company_id, phone); -- + mobile, email analog

CREATE TABLE customer_consents (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, customer_id uuid NOT NULL REFERENCES customers,
  channel text NOT NULL CHECK (channel IN ('email_marketing','sms','whatsapp','phone')),
  granted boolean NOT NULL, source text NOT NULL, proof text, changed_by_type text, changed_by_id uuid,
  created_at timestamptz,                   -- append-only history; latest row per (customer,channel) wins
  UNIQUE (customer_id, channel, created_at));

CREATE TABLE vehicles (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, customer_id uuid NOT NULL REFERENCES customers,
  plate text NOT NULL, vin text, hsn text, tsn text,
  brand text, model text, variant text, first_registration date,
  fuel_type text, engine_code text, power_kw int, transmission text, color text,
  next_hu_at date, tire_size_front text, tire_size_rear text, oil_spec text,
  battery_installed_at date, notes text,
  status text NOT NULL DEFAULT 'active' CHECK (status IN ('active','sold','scrapped')),
  deleted_at timestamptz, created_at timestamptz, updated_at timestamptz);
CREATE INDEX vehicles_plate ON vehicles (company_id, plate);
CREATE UNIQUE INDEX vehicles_vin ON vehicles (company_id, vin) WHERE vin IS NOT NULL AND deleted_at IS NULL;

CREATE TABLE mileage_logs (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, vehicle_id uuid NOT NULL REFERENCES vehicles,
  km int NOT NULL, recorded_at timestamptz NOT NULL, source text NOT NULL, created_at timestamptz);

CREATE TABLE service_records (             -- the automation feed (doc 04 §4.3.1)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, vehicle_id uuid NOT NULL REFERENCES vehicles,
  customer_id uuid NOT NULL, service_type text NOT NULL,
  performed_at date NOT NULL, mileage_km int, details jsonb DEFAULT '{}',
  work_order_id uuid, invoice_id uuid, source text NOT NULL DEFAULT 'work_order',
  created_at timestamptz);
CREATE INDEX service_records_vehicle ON service_records (company_id, vehicle_id, performed_at DESC);
CREATE INDEX service_records_type ON service_records (company_id, service_type, performed_at DESC);

CREATE TABLE service_schedules (           -- due-date brain (doc 05 §5.2)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, vehicle_id uuid NOT NULL REFERENCES vehicles,
  service_type text NOT NULL, last_done_at date, last_done_km int,
  interval_months int, interval_km int,
  next_due_at date, next_due_km int, forecast_km_per_day numeric(6,2),
  source text NOT NULL DEFAULT 'default', updated_at timestamptz, created_at timestamptz,
  UNIQUE (vehicle_id, service_type));
CREATE INDEX service_schedules_due ON service_schedules (company_id, next_due_at);

CREATE TABLE appointments (
  id uuid PRIMARY KEY, company_id uuid NOT NULL,
  customer_id uuid, vehicle_id uuid, work_order_id uuid,
  title text, service_type text, starts_at timestamptz NOT NULL, ends_at timestamptz NOT NULL,
  resource_id uuid REFERENCES resources, assigned_user_id uuid,
  status text NOT NULL DEFAULT 'geplant'
    CHECK (status IN ('angefragt','geplant','bestaetigt','erschienen','no_show','storniert')),
  source text NOT NULL DEFAULT 'manual',   -- manual | portal | automation
  automation_occurrence_id uuid,           -- attribution link (doc 05)
  notes text, created_at timestamptz, updated_at timestamptz);
CREATE INDEX appointments_calendar ON appointments (company_id, starts_at);

CREATE TABLE resources (                   -- lifts, bays, wash box
  id uuid PRIMARY KEY, company_id uuid NOT NULL, name text NOT NULL, kind text NOT NULL,
  capacity int NOT NULL DEFAULT 1, active boolean DEFAULT true, sort int,
  created_at timestamptz, updated_at timestamptz);
```

## 13.6 Work orders, reception, billing

```sql
CREATE TABLE work_orders (
  id uuid PRIMARY KEY, company_id uuid NOT NULL,
  number text NOT NULL, customer_id uuid NOT NULL, vehicle_id uuid NOT NULL,
  status text NOT NULL DEFAULT 'anfrage' CHECK (status IN
    ('anfrage','termin_geplant','fahrzeug_angenommen','diagnose','kva_versendet',
     'freigabe_erhalten','in_arbeit','qualitaetskontrolle','fertig_zur_abholung',
     'abgeschlossen','storniert','abgelehnt')),
  priority text DEFAULT 'normal', source text DEFAULT 'manual',
  scheduled_at timestamptz, due_at timestamptz, completed_at timestamptz,
  resource_id uuid, customer_wishes text, internal_notes text,
  totals jsonb DEFAULT '{}',               -- denormalized {net, vat, gross} for lists
  created_by uuid, created_at timestamptz, updated_at timestamptz,
  UNIQUE (company_id, number));
CREATE INDEX work_orders_board ON work_orders (company_id, status, scheduled_at);

CREATE TABLE work_order_assignees (work_order_id uuid, user_id uuid, PRIMARY KEY (work_order_id, user_id),
  company_id uuid NOT NULL);

CREATE TABLE work_order_items (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, work_order_id uuid NOT NULL REFERENCES work_orders,
  position int NOT NULL, type text NOT NULL CHECK (type IN ('labor','part','fee','text')),
  title text NOT NULL, description text, part_id uuid,
  qty numeric(10,2) NOT NULL DEFAULT 1, unit text DEFAULT 'Stk',
  unit_price_cents bigint NOT NULL DEFAULT 0, vat_rate numeric(4,2) NOT NULL DEFAULT 19.00,
  discount_percent numeric(5,2) DEFAULT 0,
  labor_minutes_est int, labor_minutes_actual int,
  approval_status text NOT NULL DEFAULT 'not_required'
    CHECK (approval_status IN ('not_required','pending','approved','declined')),
  approved_at timestamptz, approval_meta jsonb,          -- ip, portal account, snapshot hash
  subscription_redemption_id uuid, created_at timestamptz, updated_at timestamptz);

CREATE TABLE work_order_status_events (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, work_order_id uuid NOT NULL,
  from_status text, to_status text NOT NULL, user_id uuid, note text, created_at timestamptz);

CREATE TABLE work_order_tasks (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, work_order_id uuid NOT NULL,
  work_order_item_id uuid, title text NOT NULL, assigned_user_id uuid,
  done_at timestamptz, done_by uuid, source text DEFAULT 'manual',   -- manual | automation | qc_template
  due_at timestamptz, created_at timestamptz);

CREATE TABLE inspection_reports (          -- Dialogannahme (doc 04 §4.4)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, work_order_id uuid REFERENCES work_orders,
  vehicle_id uuid NOT NULL, customer_id uuid NOT NULL, performed_by uuid NOT NULL,
  mileage_km int, fuel_level int, warning_lights text[],
  damages jsonb DEFAULT '[]',              -- [{x,y,view,type,severity,media_id}]
  checklist jsonb DEFAULT '{}',            -- tread depths, pads, wipers…
  valuables_confirmed boolean, loaner jsonb, wishes text,
  signature_media_id uuid, pdf_media_id uuid, signed_at timestamptz, created_at timestamptz);

CREATE TABLE billing_documents (
  id uuid PRIMARY KEY, company_id uuid NOT NULL,
  type text NOT NULL CHECK (type IN ('quote','order_confirmation','invoice','credit_note','subscription_invoice')),
  number text, status text NOT NULL DEFAULT 'draft' CHECK (status IN
    ('draft','finalized','sent','approved','declined','expired',
     'paid','partially_paid','overdue','cancelled')),
  customer_id uuid NOT NULL, vehicle_id uuid, work_order_id uuid,
  related_document_id uuid,                 -- quote→invoice / invoice→credit_note lineage
  customer_snapshot jsonb, vehicle_snapshot jsonb,
  issue_date date, service_date date, due_date date, valid_until date,
  totals jsonb NOT NULL DEFAULT '{}',       -- {net_by_rate:{"19.00":…}, vat_by_rate, gross}
  payment_terms text, footer_text text,
  dunning_level int NOT NULL DEFAULT 0, dunning_fee_cents bigint DEFAULT 0,
  pdf_media_id uuid, xml_media_id uuid,     -- ZUGFeRD/XRechnung artifacts
  integrity_hash text, finalized_at timestamptz, finalized_by uuid,
  sent_at timestamptz, created_at timestamptz, updated_at timestamptz,
  UNIQUE (company_id, type, number));
CREATE INDEX billing_open ON billing_documents (company_id, type, status, due_date);
-- DB trigger: on finalized rows, reject UPDATE of any column except status/dunning/sent/payment-related.

CREATE TABLE billing_document_items (      -- mirrors work_order_items shape (frozen copy)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, document_id uuid NOT NULL REFERENCES billing_documents,
  position int, type text, title text, description text,
  qty numeric(10,2), unit text, unit_price_cents bigint, vat_rate numeric(4,2),
  discount_percent numeric(5,2), source_item_id uuid, created_at timestamptz);

CREATE TABLE document_counters (
  company_id uuid NOT NULL, type text NOT NULL, year int NOT NULL, counter int NOT NULL DEFAULT 0,
  PRIMARY KEY (company_id, type, year));   -- SELECT … FOR UPDATE inside finalize tx

CREATE TABLE payments (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, document_id uuid NOT NULL REFERENCES billing_documents,
  method text NOT NULL CHECK (method IN ('bar','ec','ueberweisung','paypal','sepa','online','verrechnung')),
  amount_cents bigint NOT NULL, paid_at date NOT NULL, reference text, recorded_by uuid, created_at timestamptz);
```

## 13.7 Inventory, subscriptions, employees/time

```sql
CREATE TABLE parts (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, sku text, name text NOT NULL,
  category text, manufacturer text, oe_number text, alt_numbers text[], ean text,
  unit text DEFAULT 'Stk', vat_rate numeric(4,2) DEFAULT 19.00,
  purchase_price_cents bigint, sale_price_cents bigint, is_stocked boolean DEFAULT true,
  min_stock numeric(10,2) DEFAULT 0, target_stock numeric(10,2),
  default_location_id uuid, tecdoc_article_id text, notes text,
  active boolean DEFAULT true, deleted_at timestamptz, created_at timestamptz, updated_at timestamptz,
  UNIQUE (company_id, sku));
CREATE INDEX parts_numbers ON parts USING gin (company_id, alt_numbers);

CREATE TABLE stock_locations (id uuid PRIMARY KEY, company_id uuid NOT NULL, code text NOT NULL,
  name text, sort int, UNIQUE (company_id, code));

CREATE TABLE stock_movements (             -- append-only ledger (doc 09)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, part_id uuid NOT NULL REFERENCES parts,
  location_id uuid NOT NULL REFERENCES stock_locations,
  type text NOT NULL CHECK (type IN ('goods_in','consumption','correction','transfer','inventory_count','return')),
  qty numeric(10,2) NOT NULL,              -- signed
  work_order_item_id uuid, reference text, unit_cost_cents bigint, user_id uuid,
  note text, created_at timestamptz);
CREATE INDEX stock_movements_part ON stock_movements (company_id, part_id, created_at DESC);

CREATE TABLE stock_levels (                -- cache, rebuilt from ledger
  company_id uuid NOT NULL, part_id uuid NOT NULL, location_id uuid NOT NULL,
  qty numeric(10,2) NOT NULL DEFAULT 0, updated_at timestamptz,
  PRIMARY KEY (part_id, location_id));

CREATE TABLE suppliers (id uuid PRIMARY KEY, company_id uuid NOT NULL, name text NOT NULL,
  customer_number text, email text, phone text, delivery_days text, notes text,
  created_at timestamptz, updated_at timestamptz);

CREATE TABLE tire_storages (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, customer_id uuid NOT NULL, vehicle_id uuid NOT NULL,
  season text NOT NULL CHECK (season IN ('sommer','winter')),
  wheels jsonb NOT NULL,                   -- [{position, dot, tread_mm, rim, note}]
  location_code text, fee_cents bigint, photos_media_ids uuid[],
  stored_at date NOT NULL, retrieved_at date, status text GENERATED ALWAYS AS
    (CASE WHEN retrieved_at IS NULL THEN 'eingelagert' ELSE 'ausgelagert' END) STORED,
  created_at timestamptz, updated_at timestamptz);

CREATE TABLE subscription_products (       -- workshop→customer Abos (doc 07)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, name text NOT NULL, description text,
  price_cents bigint NOT NULL, interval text NOT NULL CHECK (interval IN ('monthly','yearly')),
  entitlements jsonb NOT NULL DEFAULT '[]', terms text, cancellation_notice_days int DEFAULT 30,
  active boolean DEFAULT true, created_at timestamptz, updated_at timestamptz);

CREATE TABLE customer_subscriptions (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, customer_id uuid NOT NULL, vehicle_id uuid,
  product_id uuid NOT NULL, product_snapshot jsonb NOT NULL,
  status text NOT NULL DEFAULT 'active' CHECK (status IN ('active','paused','past_due','cancelled','ended')),
  started_at date NOT NULL, current_period_start date, current_period_end date,
  cancel_at date, cancelled_at timestamptz, payment jsonb,      -- {method, iban_masked, mandate_ref, signed_at}
  created_at timestamptz, updated_at timestamptz);

CREATE TABLE subscription_redemptions (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, subscription_id uuid NOT NULL,
  entitlement_key text NOT NULL, work_order_item_id uuid, period_start date, redeemed_at timestamptz);

CREATE TABLE employee_profiles (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, user_id uuid UNIQUE,
  first_name text, last_name text, born_at date, address jsonb,
  employment_start date, weekly_hours numeric(4,1), hourly_cost_cents bigint, hourly_bill_cents bigint,
  kiosk_pin_hash text, color text, active boolean DEFAULT true,
  created_at timestamptz, updated_at timestamptz);

CREATE TABLE employee_qualifications (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, employee_id uuid NOT NULL REFERENCES employee_profiles,
  type text NOT NULL, label text, issued_at date, expires_at date, document_media_id uuid,
  created_at timestamptz);

CREATE TABLE availabilities (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, employee_id uuid NOT NULL,
  kind text NOT NULL CHECK (kind IN ('weekly_pattern','vacation','sick','other_absence')),
  pattern jsonb, starts_on date, ends_on date, approved_by uuid, note text, created_at timestamptz);

CREATE TABLE time_entries (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, employee_id uuid NOT NULL,
  kind text NOT NULL CHECK (kind IN ('attendance','break','work')),
  work_order_id uuid, work_order_item_id uuid,
  started_at timestamptz NOT NULL, ended_at timestamptz,
  source text NOT NULL DEFAULT 'mobile' CHECK (source IN ('mobile','kiosk','manual','auto')),
  adjusted_from_id uuid, adjusted_by uuid, adjustment_note text, created_at timestamptz);
CREATE UNIQUE INDEX one_running_work_timer ON time_entries (employee_id)
  WHERE kind = 'work' AND ended_at IS NULL;
CREATE INDEX time_entries_order ON time_entries (company_id, work_order_id) WHERE work_order_id IS NOT NULL;

CREATE TABLE kiosk_stations (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, name text, token_hash text UNIQUE NOT NULL,
  last_seen_at timestamptz, revoked_at timestamptz, created_at timestamptz);
```

## 13.8 Automation, messaging, platform ops

```sql
CREATE TABLE automation_rules (
  id uuid PRIMARY KEY, company_id uuid NOT NULL,
  name text NOT NULL, recipe_key text,      -- non-null = seeded recipe
  is_active boolean NOT NULL DEFAULT false, version int NOT NULL DEFAULT 1,
  trigger jsonb NOT NULL, conditions jsonb NOT NULL DEFAULT '[]',
  steps jsonb NOT NULL, goal jsonb, channel_policy jsonb,
  attribution_days int DEFAULT 30, created_by uuid,
  created_at timestamptz, updated_at timestamptz);

CREATE TABLE automation_occurrences (      -- one lifecycle per (rule, subject, occurrence)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, rule_id uuid NOT NULL REFERENCES automation_rules,
  rule_version int NOT NULL, subject_type text NOT NULL, subject_id uuid NOT NULL,
  occurrence_key text NOT NULL, anchor_date date NOT NULL,
  status text NOT NULL DEFAULT 'active' CHECK (status IN ('active','converted','completed','cancelled')),
  converted_appointment_id uuid, attributed_revenue_cents bigint,
  created_at timestamptz, updated_at timestamptz,
  UNIQUE (rule_id, subject_type, subject_id, occurrence_key));

CREATE TABLE automation_executions (       -- the ledger (doc 05)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, occurrence_id uuid NOT NULL REFERENCES automation_occurrences,
  step_index int NOT NULL, action text NOT NULL, params jsonb,
  planned_at timestamptz NOT NULL,
  status text NOT NULL DEFAULT 'planned'
    CHECK (status IN ('planned','processing','sent','skipped','failed','cancelled')),
  status_reason text, executed_at timestamptz, communication_id uuid, attempts int DEFAULT 0,
  created_at timestamptz, updated_at timestamptz,
  UNIQUE (occurrence_id, step_index));
CREATE INDEX automation_due ON automation_executions (planned_at) WHERE status = 'planned';

CREATE TABLE message_templates (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, key text NOT NULL, channel text NOT NULL,
  subject text, body text NOT NULL, is_recipe_default boolean DEFAULT false,
  updated_by uuid, created_at timestamptz, updated_at timestamptz,
  UNIQUE (company_id, key, channel));

CREATE TABLE communications (              -- unified outbound/inbound log (CRM timeline)
  id uuid PRIMARY KEY, company_id uuid NOT NULL, customer_id uuid,
  channel text NOT NULL CHECK (channel IN ('email','sms','whatsapp','phone','letter','portal')),
  direction text NOT NULL CHECK (direction IN ('outbound','inbound')),
  subject text, body_preview text, body_media_id uuid,
  status text DEFAULT 'queued' CHECK (status IN ('queued','sent','delivered','failed','received')),
  provider_message_id text, related_type text, related_id uuid,
  sent_by_type text NOT NULL DEFAULT 'user',    -- user | automation | system
  sent_by_id uuid, error text, created_at timestamptz, updated_at timestamptz);
CREATE INDEX communications_timeline ON communications (company_id, customer_id, created_at DESC);

CREATE TABLE notifications (               -- in-app bell (Laravel notifications table, uuid morphs)
  id uuid PRIMARY KEY, type text, notifiable_type text, notifiable_id uuid,
  data jsonb, read_at timestamptz, created_at timestamptz, updated_at timestamptz);

CREATE TABLE qr_tokens (
  id uuid PRIMARY KEY, company_id uuid NOT NULL,
  subject_type text NOT NULL, subject_id uuid NOT NULL, purpose text NOT NULL,
  token text UNIQUE NOT NULL, expires_at timestamptz, revoked_at timestamptz,
  last_used_at timestamptz, use_count int DEFAULT 0, created_by uuid, created_at timestamptz);

CREATE TABLE media (                       -- spatie/medialibrary (customized with company_id)
  id uuid PRIMARY KEY, company_id uuid, model_type text, model_id uuid,
  collection_name text, name text, file_name text, mime_type text, disk text,
  size bigint, manipulations jsonb, custom_properties jsonb, generated_conversions jsonb,
  order_column int, created_at timestamptz, updated_at timestamptz);

CREATE TABLE ai_usages (
  id uuid PRIMARY KEY, company_id uuid NOT NULL, user_id uuid, feature text NOT NULL,
  model text NOT NULL, input_tokens int, output_tokens int, latency_ms int,
  outcome text CHECK (outcome IN ('accepted','edited','discarded', NULL)), created_at timestamptz);

CREATE TABLE audit_logs (                  -- append-only, monthly partitions (doc 12.4)
  id uuid NOT NULL, company_id uuid, actor_type text NOT NULL, actor_id uuid,
  impersonator_id uuid, action text NOT NULL, subject_type text, subject_id uuid,
  changes jsonb, ip inet, user_agent text, created_at timestamptz NOT NULL,
  PRIMARY KEY (id, created_at)) PARTITION BY RANGE (created_at);

CREATE TABLE usage_metrics (               -- daily per-tenant counters (billing + health)
  company_id uuid NOT NULL, day date NOT NULL, metric text NOT NULL, value bigint NOT NULL,
  PRIMARY KEY (company_id, day, metric));
-- metrics: active_users, work_orders_created, messages_email/sms/wa, automation_sends,
--          ai_actions, storage_mb, portal_logins, api_requests
```

## 13.9 Index & performance strategy

- Every tenant-table index leads with `company_id` (RLS predicate + selectivity). List screens get compound indexes matching their default sort (`(company_id, status, scheduled_at)` etc. — included above).
- Search: `pg_trgm` GIN for customer/vehicle/part name search; ILIKE on plate normalized column. Meilisearch behind flag if p95 > 300 ms at scale.
- Hot paths: `automation_due` partial index; `service_schedules_due`; `billing_open`.
- Partitioning only where append-heavy & time-pruned: `audit_logs` (monthly); revisit `communications`/`automation_executions` at >10 M rows.
- JSONB payloads never filtered without a dedicated expression index — rule: if a query needs a JSONB key, promote it to a column.
- Counter/lock discipline: `document_counters` via `SELECT … FOR UPDATE`; stock level updates via `INSERT … ON CONFLICT … DO UPDATE` with ledger insert in the same transaction.

## 13.10 Migration & seed plan

1. Core: companies, plans, plan_features, users, permission tables, platform_admins.
2. CRM/vehicles: customers, consents, vehicles, mileage_logs, kba_types (+seed), media.
3. Orders: work_orders(+items/tasks/status_events/assignees), inspection_reports, appointments, resources, service_records, service_schedules.
4. Billing: billing_documents(+items), document_counters, payments (+immutability trigger).
5. Inventory: parts, stock_locations, stock_movements, stock_levels, suppliers, tire_storages.
6. People/time: employee_profiles, qualifications, availabilities, time_entries, kiosk_stations.
7. Automation/messaging: automation_rules/occurrences/executions, message_templates, communications, notifications, qr_tokens.
8. Subscriptions: subscription_products, customer_subscriptions, subscription_redemptions.
9. Platform ops: audit_logs (partitioned), usage_metrics, ai_usages, portal_accounts/tokens, Pennant features.
10. RLS pass: enable + policies on all tenant tables (single migration iterating a maintained table list; CI test asserts every `company_id`-bearing table has RLS).

Seeders: permission registry, default roles, plan matrix + features, recipe rules + German templates, service interval defaults, KBA subset, QC checklist template, demo tenant „Musterwerkstatt Meyer" (30 customers, 45 vehicles, orders in all statuses, invoices, stock, running automations) for trials/E2E.
