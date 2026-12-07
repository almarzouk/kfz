"use client";

import { useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import {
  Button,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  Input,
  Label,
  Select,
} from "@werkstattos/ui";
import {
  buildDryRunPayload,
  DryRunPreviewModal,
} from "@/components/automation/dry-run-preview-modal";
import {
  useActivateAutomationRule,
  useAutomationCatalog,
  useCreateAutomationRule,
  useDeactivateAutomationRule,
  useDryRunAutomationRule,
  useMessageTemplates,
  useResetAutomationRecipe,
  useTestSendAutomationRule,
  useUpdateAutomationRule,
} from "@/lib/automation/hooks";
import {
  automationRuleFormSchema,
  defaultInspectionRuleForm,
  type AutomationRuleFormValues,
} from "@/lib/automation/rule-schema";
import type { AutomationRule } from "@/lib/automation/types";

type AutomationRuleEditorProps = {
  rule?: AutomationRule;
};

function ruleToForm(rule: AutomationRule): AutomationRuleFormValues {
  return {
    name: rule.name,
    trigger: rule.trigger as AutomationRuleFormValues["trigger"],
    conditions: (rule.conditions ?? []) as AutomationRuleFormValues["conditions"],
    steps: (rule.steps ?? []) as AutomationRuleFormValues["steps"],
    goal: (rule.goal ?? null) as AutomationRuleFormValues["goal"],
    channel_policy: (rule.channel_policy ?? null) as AutomationRuleFormValues["channel_policy"],
    attribution_days: rule.attribution_days,
  };
}

export function AutomationRuleEditor({ rule }: AutomationRuleEditorProps) {
  const router = useRouter();
  const isNew = !rule;
  const [values, setValues] = useState<AutomationRuleFormValues>(
    rule ? ruleToForm(rule) : defaultInspectionRuleForm(),
  );
  const [errors, setErrors] = useState<string | null>(null);
  const [previewOpen, setPreviewOpen] = useState(false);
  const [savedRuleId, setSavedRuleId] = useState<string | undefined>(rule?.id);
  const [testSent, setTestSent] = useState(false);

  const catalog = useAutomationCatalog();
  const templates = useMessageTemplates();
  const createRule = useCreateAutomationRule();
  const updateRule = useUpdateAutomationRule(rule?.id ?? savedRuleId ?? "");
  const dryRun = useDryRunAutomationRule();
  const activateRule = useActivateAutomationRule();
  const deactivateRule = useDeactivateAutomationRule();
  const testSend = useTestSendAutomationRule();
  const resetRecipe = useResetAutomationRecipe();

  // Reset the form when a different rule object arrives (e.g. after a refetch).
  const [syncedRule, setSyncedRule] = useState(rule);
  if (rule && rule !== syncedRule) {
    setSyncedRule(rule);
    setValues(ruleToForm(rule));
    setSavedRuleId(rule.id);
  }

  const emailTemplates = useMemo(
    () => (templates.data ?? []).filter((template) => template.channel === "email"),
    [templates.data],
  );

  const smsTemplates = useMemo(
    () => (templates.data ?? []).filter((template) => template.channel === "sms"),
    [templates.data],
  );

  function updateField<K extends keyof AutomationRuleFormValues>(
    key: K,
    value: AutomationRuleFormValues[K],
  ) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function updateStep(index: number, patch: Partial<AutomationRuleFormValues["steps"][number]>) {
    setValues((current) => ({
      ...current,
      steps: current.steps.map((step, stepIndex) =>
        stepIndex === index ? ({ ...step, ...patch } as AutomationRuleFormValues["steps"][number]) : step,
      ),
    }));
  }

  async function persistRule(): Promise<string | null> {
    const parsed = automationRuleFormSchema.safeParse(values);

    if (!parsed.success) {
      setErrors(parsed.error.issues[0]?.message ?? "Validierung fehlgeschlagen");
      return null;
    }

    setErrors(null);

    if (isNew && !savedRuleId) {
      const created = await createRule.mutateAsync(parsed.data);
      setSavedRuleId(created.id);
      router.replace(`/automationen/regeln/${created.id}`);

      return created.id;
    }

    const targetId = rule?.id ?? savedRuleId;

    if (!targetId) {
      return null;
    }

    await updateRule.mutateAsync(parsed.data);

    return targetId;
  }

  async function handleSave() {
    await persistRule();
  }

  async function openActivationPreview() {
    const parsed = automationRuleFormSchema.safeParse(values);

    if (!parsed.success) {
      setErrors(parsed.error.issues[0]?.message ?? "Validierung fehlgeschlagen");
      return;
    }

    const ruleId = await persistRule();

    if (!ruleId) {
      return;
    }

    setPreviewOpen(true);
    await dryRun.mutateAsync(buildDryRunPayload(parsed.data, ruleId));
  }

  async function handleActivate() {
    const ruleId = rule?.id ?? savedRuleId;

    if (!ruleId) {
      return;
    }

    await activateRule.mutateAsync({ ruleId, previewAcknowledged: true });
    setPreviewOpen(false);
  }

  async function handleTestSend() {
    const ruleId = await persistRule();

    if (!ruleId) {
      return;
    }

    await testSend.mutateAsync({ ruleId, stepIndex: 0, draft: values });
    setTestSent(true);
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-semibold text-slate-900">
            {isNew ? "Neue Regel" : rule?.name}
          </h2>
          {rule ? (
            <p className="text-sm text-slate-500">
              Version {rule.version} · {rule.is_active ? "Aktiv" : "Entwurf"}
            </p>
          ) : null}
        </div>
        <div className="flex flex-wrap gap-2">
          {rule?.is_recipe ? (
            <Button
              variant="outline"
              disabled={resetRecipe.isPending}
              onClick={() => rule && resetRecipe.mutate(rule.id)}
            >
              Auf Standard zurücksetzen
            </Button>
          ) : null}
          {rule?.is_active ? (
            <Button
              variant="outline"
              disabled={deactivateRule.isPending}
              onClick={() => rule && deactivateRule.mutate(rule.id)}
            >
              Deaktivieren
            </Button>
          ) : (
            <Button disabled={dryRun.isPending} onClick={() => void openActivationPreview()}>
              Vorschau &amp; Aktivieren
            </Button>
          )}
          <Button variant="secondary" onClick={() => void handleSave()} loading={createRule.isPending || updateRule.isPending}>
            Speichern
          </Button>
        </div>
      </div>

      {errors ? <p className="text-sm text-red-600">{errors}</p> : null}

      <Card>
        <CardHeader>
          <CardTitle>Trigger</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4 md:grid-cols-2">
          <label className="block text-sm">
            <Label>Typ</Label>
            <Select
              className="mt-1 w-full"
              value={values.trigger.type}
              onChange={(event) =>
                updateField("trigger", {
                  ...values.trigger,
                  type: event.target.value as AutomationRuleFormValues["trigger"]["type"],
                })
              }
            >
              {(catalog.data?.trigger_types ?? []).map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </Select>
          </label>
          {values.trigger.type === "schedule.service_due" ||
          values.trigger.type === "service.recorded" ? (
            <label className="block text-sm">
              <Label>Service-Typ</Label>
              <Select
                className="mt-1 w-full"
                value={values.trigger.service_type ?? "inspection"}
                onChange={(event) =>
                  updateField("trigger", { ...values.trigger, service_type: event.target.value })
                }
              >
                {(catalog.data?.service_types ?? []).map((option) => (
                  <option key={option.value} value={option.value}>
                    {option.label}
                  </option>
                ))}
              </Select>
            </label>
          ) : null}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Allgemein</CardTitle>
        </CardHeader>
        <CardContent>
          <label className="block text-sm">
            <Label>Name</Label>
            <Input
              className="mt-1"
              value={values.name}
              onChange={(event) => updateField("name", event.target.value)}
            />
          </label>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Bedingungen</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3">
          {values.conditions.map((condition, index) => (
            <div
              key={`${condition.field}-${index}`}
              className="grid gap-3 rounded-lg border border-slate-100 bg-slate-50 p-3 md:grid-cols-3"
            >
              <Input value={condition.field} readOnly />
              <Input value={condition.op} readOnly />
              <Input
                value={Array.isArray(condition.value) ? condition.value.join(", ") : String(condition.value)}
                readOnly
              />
            </div>
          ))}
        </CardContent>
      </Card>

      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <CardTitle>Schritte (Timeline)</CardTitle>
          <Button
            variant="outline"
            size="sm"
            onClick={() =>
              setValues((current) => ({
                ...current,
                steps: [
                  ...current.steps,
                  {
                    offset_days: 0,
                    action: "message.send",
                    params: { channel: "email", template: emailTemplates[0]?.key ?? "" },
                  },
                ],
              }))
            }
          >
            Schritt hinzufügen
          </Button>
        </CardHeader>
        <CardContent className="space-y-4">
          {values.steps.map((step, index) => (
            <div key={index} className="rounded-xl border border-slate-200 p-4">
              <div className="grid gap-3 md:grid-cols-4">
                <label className="text-sm">
                  <Label>Offset (Tage)</Label>
                  <Input
                    className="mt-1"
                    type="number"
                    value={step.offset_days}
                    onChange={(event) =>
                      updateStep(index, { offset_days: Number(event.target.value) })
                    }
                  />
                </label>
                <label className="text-sm">
                  <Label>Aktion</Label>
                  <Select
                    className="mt-1 w-full"
                    value={step.action}
                    onChange={(event) => {
                      const action = event.target.value as "message.send" | "task.create";
                      updateStep(
                        index,
                        action === "message.send"
                          ? {
                              action,
                              params: {
                                channel: "email",
                                template: emailTemplates[0]?.key ?? "",
                              },
                            }
                          : { action, params: { title: "Neue Aufgabe" } },
                      );
                    }}
                  >
                    <option value="message.send">Nachricht senden</option>
                    <option value="task.create">Aufgabe erstellen</option>
                  </Select>
                </label>
                {step.action === "message.send" ? (
                  <>
                    <label className="text-sm">
                      <Label>Kanal</Label>
                      <Select
                        className="mt-1 w-full"
                        value={step.params.channel}
                        onChange={(event) =>
                          updateStep(index, {
                            params: {
                              ...step.params,
                              channel: event.target.value as "email" | "sms",
                            },
                          })
                        }
                      >
                        <option value="email">E-Mail</option>
                        <option value="sms">SMS</option>
                      </Select>
                    </label>
                    <label className="text-sm">
                      <Label>Vorlage</Label>
                      <Select
                        className="mt-1 w-full"
                        value={step.params.template}
                        onChange={(event) =>
                          updateStep(index, {
                            params: { ...step.params, template: event.target.value },
                          })
                        }
                      >
                        {(step.params.channel === "email" ? emailTemplates : smsTemplates).map(
                          (template) => (
                            <option key={template.id} value={template.key}>
                              {template.key}
                            </option>
                          ),
                        )}
                      </Select>
                    </label>
                  </>
                ) : (
                  <label className="text-sm md:col-span-2">
                    <Label>Aufgabentitel</Label>
                    <Input
                      className="mt-1"
                      value={step.params.title}
                      onChange={(event) =>
                        updateStep(index, { params: { ...step.params, title: event.target.value } })
                      }
                    />
                  </label>
                )}
              </div>
            </div>
          ))}
          <div className="flex gap-2">
            <Button variant="outline" onClick={() => void handleTestSend()} loading={testSend.isPending}>
              Test an mich senden
            </Button>
            {testSent ? <span className="self-center text-sm text-emerald-700">Test gesendet</span> : null}
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Ziel</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-3 md:grid-cols-2">
          {values.goal ? (
            <>
              <Input value={values.goal.type} readOnly />
              <Input value={values.goal.service_types.join(", ")} readOnly />
            </>
          ) : (
            <p className="text-sm text-slate-500">Kein Ziel konfiguriert.</p>
          )}
        </CardContent>
      </Card>

      <DryRunPreviewModal
        open={previewOpen}
        onClose={() => setPreviewOpen(false)}
        preview={dryRun.data ?? null}
        isLoading={dryRun.isPending}
        onConfirm={() => void handleActivate()}
        isConfirming={activateRule.isPending}
      />
    </div>
  );
}
