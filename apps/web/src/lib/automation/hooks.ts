import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  activateAutomationRule,
  automationKeys,
  createAutomationRule,
  deactivateAutomationRule,
  dryRunAutomationRule,
  fetchAutomationCatalog,
  fetchAutomationLedger,
  fetchAutomationRecipes,
  fetchAutomationRule,
  fetchAutomationRules,
  fetchMessageTemplates,
  resetAutomationRecipe,
  testSendAutomationRule,
  updateAutomationRecipe,
  updateAutomationRule,
  updateMessageTemplate,
  fetchAutomationPolicy,
  updateAutomationPolicy,
} from "@/lib/automation/api";
import type { AutomationRuleFormValues } from "@/lib/automation/rule-schema";
import type { AutomationLedgerFilters, MessageTemplateUpdate } from "@/lib/automation/types";

export function useAutomationRecipes() {
  return useQuery({
    queryKey: automationKeys.recipes(),
    queryFn: fetchAutomationRecipes,
  });
}

export function useToggleAutomationRecipe() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({
      recipeId,
      isActive,
      previewAcknowledged = false,
    }: {
      recipeId: string;
      isActive: boolean;
      previewAcknowledged?: boolean;
    }) => updateAutomationRecipe(recipeId, isActive, previewAcknowledged),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: automationKeys.recipes() });
      queryClient.invalidateQueries({ queryKey: automationKeys.rules() });
    },
  });
}

export function useUpdateMessageTemplate() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ templateId, input }: { templateId: string; input: MessageTemplateUpdate }) =>
      updateMessageTemplate(templateId, input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: automationKeys.recipes() });
      queryClient.invalidateQueries({ queryKey: automationKeys.rules() });
    },
  });
}

export function useAutomationRules() {
  return useQuery({
    queryKey: automationKeys.rules(),
    queryFn: fetchAutomationRules,
  });
}

export function useAutomationRule(ruleId: string) {
  return useQuery({
    queryKey: automationKeys.rule(ruleId),
    queryFn: () => fetchAutomationRule(ruleId),
    enabled: Boolean(ruleId),
  });
}

export function useAutomationCatalog() {
  return useQuery({
    queryKey: automationKeys.catalog(),
    queryFn: fetchAutomationCatalog,
  });
}

export function useMessageTemplates() {
  return useQuery({
    queryKey: automationKeys.templates(),
    queryFn: fetchMessageTemplates,
  });
}

export function useAutomationLedger(filters: AutomationLedgerFilters) {
  return useQuery({
    queryKey: automationKeys.ledger(filters),
    queryFn: () => fetchAutomationLedger(filters),
  });
}

export function useCreateAutomationRule() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: AutomationRuleFormValues) => createAutomationRule(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: automationKeys.rules() });
    },
  });
}

export function useUpdateAutomationRule(ruleId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: AutomationRuleFormValues) => updateAutomationRule(ruleId, input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: automationKeys.rules() });
      queryClient.invalidateQueries({ queryKey: automationKeys.rule(ruleId) });
    },
  });
}

export function useDryRunAutomationRule() {
  return useMutation({
    mutationFn: dryRunAutomationRule,
  });
}

export function useActivateAutomationRule() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({
      ruleId,
      previewAcknowledged,
    }: {
      ruleId: string;
      previewAcknowledged: boolean;
    }) => activateAutomationRule(ruleId, previewAcknowledged),
    onSuccess: (_data, variables) => {
      queryClient.invalidateQueries({ queryKey: automationKeys.rules() });
      queryClient.invalidateQueries({ queryKey: automationKeys.rule(variables.ruleId) });
      queryClient.invalidateQueries({ queryKey: automationKeys.recipes() });
    },
  });
}

export function useDeactivateAutomationRule() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (ruleId: string) => deactivateAutomationRule(ruleId),
    onSuccess: (_data, ruleId) => {
      queryClient.invalidateQueries({ queryKey: automationKeys.rules() });
      queryClient.invalidateQueries({ queryKey: automationKeys.rule(ruleId) });
      queryClient.invalidateQueries({ queryKey: automationKeys.recipes() });
    },
  });
}

export function useTestSendAutomationRule() {
  return useMutation({
    mutationFn: ({
      ruleId,
      stepIndex,
      draft,
    }: {
      ruleId: string;
      stepIndex?: number;
      draft?: Partial<AutomationRuleFormValues>;
    }) => testSendAutomationRule(ruleId, stepIndex, draft),
  });
}

export function useResetAutomationRecipe() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (ruleId: string) => resetAutomationRecipe(ruleId),
    onSuccess: (_data, ruleId) => {
      queryClient.invalidateQueries({ queryKey: automationKeys.rules() });
      queryClient.invalidateQueries({ queryKey: automationKeys.rule(ruleId) });
      queryClient.invalidateQueries({ queryKey: automationKeys.recipes() });
    },
  });
}

export function useAutomationPolicy() {
  return useQuery({
    queryKey: automationKeys.policy(),
    queryFn: fetchAutomationPolicy,
  });
}

export function useUpdateAutomationPolicy() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: updateAutomationPolicy,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: automationKeys.policy() });
    },
  });
}
