export interface UsageMetricSnapshot {
  usage: number;
  limit: number | null;
  status: "ok" | "warn" | "blocked";
  percent: number | null;
}

export interface MeUsage {
  users: UsageMetricSnapshot;
  automation_sends: UsageMetricSnapshot;
}

export interface MeBilling {
  past_due: boolean;
  automation_paused: boolean;
  notifications: {
    automation_sends_warn: boolean;
    automation_sends_blocked: boolean;
    users_warn: boolean;
    users_blocked: boolean;
  };
}

export interface BillingPlanOption {
  key: string;
  name: string;
  price_monthly_cents: number;
  price_yearly_cents: number;
  limits: Record<string, number | null>;
  features: Record<string, boolean>;
  is_current: boolean;
}

export interface PlatformBillingSummary {
  billing_status: string;
  billing_cycle: string | null;
  trial_ends_at: string | null;
  suspended_at: string | null;
  plan: { key: string; name: string } | null;
  usage: MeUsage;
  notifications: MeBilling["notifications"];
  automation_paused: boolean;
  has_stripe_customer: boolean;
  plans: BillingPlanOption[];
}
