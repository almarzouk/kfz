export type AutomationPolicy = {
  quiet_hours: {
    enabled: boolean;
    start: string;
    end: string;
  };
  max_msgs_per_customer_per_week: number;
  fallback_channel: "email" | "sms";
  sms_enabled: boolean;
};

export type AutomationRecipeStats = {
  occurrences_total: number;
  executions_sent: number;
  executions_planned: number;
  executions_skipped: number;
  executions_cancelled: number;
  executions_failed: number;
  conversions: number;
  attributed_revenue_cents: number;
};

export type AutomationRecipeTemplate = {
  id: string | null;
  key: string;
  channel: string;
  subject: string | null;
  body: string | null;
};

export type AutomationRecipe = {
  id: string;
  recipe_key: string;
  name: string;
  is_active: boolean;
  trigger: Record<string, unknown>;
  steps: Array<Record<string, unknown>>;
  goal: Record<string, unknown> | null;
  templates: AutomationRecipeTemplate[];
  stats: AutomationRecipeStats;
};

export type MessageTemplateUpdate = {
  subject?: string | null;
  body: string;
};

export type UpdatedMessageTemplate = {
  id: string;
  key: string;
  channel: string;
  subject: string | null;
  body: string;
  is_recipe_default: boolean;
  allowed_placeholders: string[];
};

export type AutomationRuleStats = AutomationRecipeStats;

export type AutomationRule = {
  id: string;
  name: string;
  recipe_key: string | null;
  is_recipe: boolean;
  is_active: boolean;
  version: number;
  trigger: Record<string, unknown>;
  conditions: Array<Record<string, unknown>>;
  steps: Array<Record<string, unknown>>;
  goal: Record<string, unknown> | null;
  channel_policy: Record<string, unknown> | null;
  attribution_days: number;
  templates: AutomationRecipeTemplate[];
  stats: AutomationRuleStats;
  updated_at?: string;
};

export type AutomationDryRunSample = {
  subject_type: string;
  subject_id: string;
  customer_name: string;
  vehicle_plate: string;
  due_date: string;
  anchor_date?: string;
};

export type AutomationDryRunResult = {
  affected_count: number;
  horizon_days: number;
  samples: AutomationDryRunSample[];
  sample_message: {
    step_index: number;
    channel: string;
    template: string;
    subject: string | null;
    body: string;
  } | null;
};

export type MessageTemplateListItem = {
  id: string;
  key: string;
  channel: string;
  subject: string | null;
  body: string;
  is_recipe_default: boolean;
  allowed_placeholders: string[];
};

export type AutomationBuilderCatalog = {
  trigger_types: Array<{ value: string; label: string }>;
  step_actions: Array<{ value: string; label: string }>;
  condition_fields: Array<{ value: string; label: string }>;
  service_types: Array<{ value: string; label: string }>;
};

export type AutomationLedgerEntry = {
  id: string;
  step_index: number;
  action: string;
  channel: string | null;
  template: string | null;
  planned_at: string | null;
  executed_at: string | null;
  status: string;
  status_reason: string | null;
  rule: {
    id: string;
    name: string;
    recipe_key: string | null;
  } | null;
  occurrence_id: string | null;
  customer: { id: string; name: string } | null;
  vehicle: { id: string; plate: string } | null;
  rendered_message: {
    subject: string | null;
    body: string | null;
    channel: string;
  } | null;
};

export type AutomationLedgerFilters = {
  rule_id?: string;
  status?: string;
  customer_id?: string;
  page?: number;
  per_page?: number;
};

export type PaginatedLedger = {
  data: AutomationLedgerEntry[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
};
