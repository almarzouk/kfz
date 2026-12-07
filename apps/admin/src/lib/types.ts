export type PageMeta = {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
};

export type Admin = {
  id: string;
  name: string;
  email: string;
  is_demo: boolean;
  last_login_at: string | null;
};

export type PlanRef = { key: string; name: string };

export type BillingStatus = "trialing" | "active" | "past_due" | "suspended" | "cancelled";

export type WorkshopSummary = {
  id: string;
  name: string;
  slug: string;
  email: string | null;
  billing_status: BillingStatus;
  is_suspended: boolean;
  suspended_at: string | null;
  plan: PlanRef | null;
  users_count: number;
  created_at: string | null;
};

export type AdminUser = {
  id: string;
  name: string;
  email: string;
  roles: string[];
  is_demo: boolean;
  is_locked: boolean;
  disabled_at: string | null;
  last_login_at: string | null;
  created_at: string | null;
  company: { id: string; name: string; is_suspended: boolean } | null;
};

export type FeatureState = {
  key: string;
  label: string;
  description: string;
  enabled: boolean;
  source: "default" | "plan" | "override" | "kill_switch";
  plan_enabled: boolean | null;
  required_plan: string | null;
  has_override: boolean;
  locked: boolean;
  can_toggle: boolean;
};

export type AuditEntry = {
  id: string;
  created_at: string | null;
  action: string;
  actor_type: string;
  actor_id: string | null;
  actor_name?: string | null;
  company_id: string | null;
  company_name: string | null;
  subject_type: string | null;
  subject_id: string | null;
  changes: { before?: Record<string, unknown>; after?: Record<string, unknown> } | null;
  ip: string | null;
};

export type WorkshopDetail = WorkshopSummary & {
  legal_name: string | null;
  phone: string | null;
  address: Record<string, string | null> | null;
  billing_cycle: string | null;
  trial_ends_at: string | null;
  onboarded_at: string | null;
  has_stripe_subscription: boolean;
  counts: { users: number; customers: number; vehicles: number; work_orders: number; invoices: number };
  users: AdminUser[];
  features: FeatureState[];
  recent_audit: AuditEntry[];
};

export type Overview = {
  generated_at: string;
  workshops: {
    total: number;
    active: number;
    trialing: number;
    past_due: number;
    cancelled: number;
    suspended: number;
  };
  users: { total: number; active: number; locked: number };
  work_orders_30d: number;
  billed_revenue_30d_cents: number;
  signups_per_week: { week_start: string; count: number }[];
  plan_distribution: { plan_key: string | null; plan_name: string; count: number }[];
};

export type Plan = {
  id: string;
  key: string;
  name: string;
  price_monthly_cents: number;
  price_yearly_cents: number | null;
  is_public: boolean;
  limits: Record<string, number | null>;
  workshops_count: number;
  features: { key: string; label: string; enabled: boolean }[];
};

export type Subscription = {
  company: { id: string; name: string; slug: string };
  plan: PlanRef | null;
  billing_status: BillingStatus;
  is_suspended: boolean;
  billing_cycle: string | null;
  monthly_price_cents: number | null;
  trial_ends_at: string | null;
  has_stripe_subscription: boolean;
  created_at: string | null;
};

export type ProbeStatus = "ok" | "warning" | "error" | "unknown" | "unavailable";

export type SystemHealth = {
  checked_at: string;
  app: { environment: string; php_version: string; laravel_version: string };
  database: { status: ProbeStatus; driver?: string; latency_ms?: number; size_bytes?: number | null; message?: string };
  redis: { status: ProbeStatus; latency_ms?: number; message?: string };
  queue: { status: ProbeStatus; connection: string; size: number | null; failed_jobs: number | null; message?: string };
  scheduler: { status: ProbeStatus; last_heartbeat_at: string | null; message?: string };
  gotenberg: { status: ProbeStatus; http_status?: number; latency_ms?: number; message?: string };
  disk: { status: ProbeStatus; free_bytes: number | null; total_bytes: number | null; used_percent: number | null };
  backup: { status: ProbeStatus; last_backup_at: string | null };
};

export type SmsMessage = {
  id: string | null;
  company_id: string | null;
  company_name: string | null;
  recipient: string | null;
  body: string | null;
  status: string | null;
  created_at: string | null;
};

export type SmsMeta = PageMeta & { available: boolean; table: string | null };

export type AuditFilters = {
  actions: string[];
  actor_types: string[];
  workshops: { id: string; name: string }[];
};
