import { apiFetch, apiFetchEnvelope } from "@/lib/api";
import type {
  AutomationBuilderCatalog,
  AutomationDryRunResult,
  AutomationLedgerFilters,
  AutomationRecipe,
  AutomationRule,
  MessageTemplateListItem,
  MessageTemplateUpdate,
  PaginatedLedger,
  UpdatedMessageTemplate,
  AutomationPolicy,
} from "@/lib/automation/types";
import type { AutomationRuleFormValues } from "@/lib/automation/rule-schema";

export const automationKeys = {
  all: ["automation"] as const,
  recipes: () => [...automationKeys.all, "recipes"] as const,
  rules: () => [...automationKeys.all, "rules"] as const,
  rule: (id: string) => [...automationKeys.rules(), id] as const,
  catalog: () => [...automationKeys.all, "catalog"] as const,
  templates: () => [...automationKeys.all, "templates"] as const,
  ledger: (filters: Record<string, unknown>) => [...automationKeys.all, "ledger", filters] as const,
  policy: () => [...automationKeys.all, "policy"] as const,
};

export async function fetchAutomationRecipes(): Promise<AutomationRecipe[]> {
  const envelope = await apiFetchEnvelope<AutomationRecipe[]>("/automation/recipes");

  return envelope.data;
}

export async function updateAutomationRecipe(
  recipeId: string,
  isActive: boolean,
  previewAcknowledged = false,
): Promise<AutomationRecipe> {
  const envelope = await apiFetchEnvelope<AutomationRecipe>(`/automation/recipes/${recipeId}`, {
    method: "PATCH",
    body: JSON.stringify({
      is_active: isActive,
      preview_acknowledged: previewAcknowledged,
    }),
  });

  return envelope.data;
}

export async function updateMessageTemplate(
  templateId: string,
  input: MessageTemplateUpdate,
): Promise<UpdatedMessageTemplate> {
  const envelope = await apiFetchEnvelope<UpdatedMessageTemplate>(
    `/message-templates/${templateId}`,
    {
      method: "PATCH",
      body: JSON.stringify(input),
    },
  );

  return envelope.data;
}

export async function fetchAutomationRules(): Promise<AutomationRule[]> {
  const envelope = await apiFetchEnvelope<AutomationRule[]>("/automation/rules");

  return envelope.data;
}

export async function fetchAutomationRule(ruleId: string): Promise<AutomationRule> {
  const envelope = await apiFetchEnvelope<AutomationRule>(`/automation/rules/${ruleId}`);

  return envelope.data;
}

export async function createAutomationRule(input: AutomationRuleFormValues): Promise<AutomationRule> {
  const envelope = await apiFetchEnvelope<AutomationRule>("/automation/rules", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function updateAutomationRule(
  ruleId: string,
  input: AutomationRuleFormValues,
): Promise<AutomationRule> {
  const envelope = await apiFetchEnvelope<AutomationRule>(`/automation/rules/${ruleId}`, {
    method: "PUT",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function dryRunAutomationRule(
  input: Partial<AutomationRuleFormValues> & { rule_id?: string; horizon_days?: number },
): Promise<AutomationDryRunResult> {
  const envelope = await apiFetchEnvelope<AutomationDryRunResult>("/automation/rules/dry-run", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function activateAutomationRule(
  ruleId: string,
  previewAcknowledged: boolean,
): Promise<AutomationRule> {
  const envelope = await apiFetchEnvelope<AutomationRule>(
    `/automation/rules/${ruleId}/activate`,
    {
      method: "POST",
      body: JSON.stringify({ preview_acknowledged: previewAcknowledged }),
    },
  );

  return envelope.data;
}

export async function deactivateAutomationRule(ruleId: string): Promise<AutomationRule> {
  const envelope = await apiFetchEnvelope<AutomationRule>(
    `/automation/rules/${ruleId}/deactivate`,
    {
      method: "POST",
    },
  );

  return envelope.data;
}

export async function testSendAutomationRule(
  ruleId: string,
  stepIndex = 0,
  draft?: Partial<AutomationRuleFormValues>,
): Promise<{ sent_to: string }> {
  const envelope = await apiFetchEnvelope<{ sent_to: string }>(
    `/automation/rules/${ruleId}/test-send`,
    {
      method: "POST",
      body: JSON.stringify({ step_index: stepIndex, ...draft }),
    },
  );

  return envelope.data;
}

export async function resetAutomationRecipe(ruleId: string): Promise<AutomationRule> {
  const envelope = await apiFetchEnvelope<AutomationRule>(`/automation/rules/${ruleId}/reset`, {
    method: "POST",
  });

  return envelope.data;
}

export async function fetchAutomationCatalog(): Promise<AutomationBuilderCatalog> {
  const envelope = await apiFetchEnvelope<AutomationBuilderCatalog>("/automation/rules/catalog");

  return envelope.data;
}

export async function fetchMessageTemplates(): Promise<MessageTemplateListItem[]> {
  const envelope = await apiFetchEnvelope<MessageTemplateListItem[]>("/message-templates");

  return envelope.data;
}

export async function fetchAutomationLedger(filters: AutomationLedgerFilters = {}): Promise<PaginatedLedger> {
  const params = new URLSearchParams();

  if (filters.rule_id) {
    params.set("rule_id", filters.rule_id);
  }

  if (filters.status) {
    params.set("status", filters.status);
  }

  if (filters.customer_id) {
    params.set("customer_id", filters.customer_id);
  }

  if (filters.page) {
    params.set("page", String(filters.page));
  }

  if (filters.per_page) {
    params.set("per_page", String(filters.per_page));
  }

  const query = params.toString();
  const path = query ? `/automation/ledger?${query}` : "/automation/ledger";

  return apiFetch<PaginatedLedger>(path);
}

export async function fetchAutomationPolicy(): Promise<AutomationPolicy> {
  const envelope = await apiFetchEnvelope<AutomationPolicy>("/automation/policy");

  return envelope.data;
}

export async function updateAutomationPolicy(input: AutomationPolicy): Promise<AutomationPolicy> {
  const envelope = await apiFetchEnvelope<AutomationPolicy>("/automation/policy", {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return envelope.data;
}
