"use client";

import { useMemo, useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { FeatureGate } from "@/components/auth/FeatureGate";
import {
  buildDryRunPayload,
  DryRunPreviewModal,
} from "@/components/automation/dry-run-preview-modal";
import {
  useAutomationRecipes,
  useDryRunAutomationRule,
  useToggleAutomationRecipe,
  useUpdateMessageTemplate,
} from "@/lib/automation/hooks";
import type { AutomationRecipe, AutomationRecipeTemplate } from "@/lib/automation/types";

function TemplateEditor({ template }: { template: AutomationRecipeTemplate }) {
  const updateTemplate = useUpdateMessageTemplate();
  const [subject, setSubject] = useState(template.subject ?? "");
  const [body, setBody] = useState(template.body ?? "");

  async function handleSave() {
    if (!template.id) {
      return;
    }

    await updateTemplate.mutateAsync({
      templateId: template.id,
      input: { subject: subject || null, body },
    });
  }

  if (!template.body) {
    return null;
  }

  return (
    <div className="space-y-3 rounded-lg border border-slate-100 bg-slate-50 p-4">
      <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
        Vorlage: {template.key}
      </p>
      <label className="block text-sm font-medium text-slate-700">
        Betreff
        <Input
          className="mt-1"
          value={subject}
          onChange={(event) => setSubject(event.target.value)}
        />
      </label>
      <label className="block text-sm font-medium text-slate-700">
        Text
        <textarea
          className="mt-1 min-h-40 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          value={body}
          onChange={(event) => setBody(event.target.value)}
        />
      </label>
      <Can permission="automation.manage">
        <Button type="button" disabled={updateTemplate.isPending} onClick={handleSave}>
          Vorlage speichern
        </Button>
      </Can>
    </div>
  );
}

function RecipeCard({ recipe }: { recipe: AutomationRecipe }) {
  const toggleRecipe = useToggleAutomationRecipe();
  const dryRun = useDryRunAutomationRule();
  const [previewOpen, setPreviewOpen] = useState(false);
  const [pendingActive, setPendingActive] = useState<boolean | null>(null);

  const emailTemplates = useMemo(
    () => recipe.templates.filter((template) => template.channel === "email" && template.body),
    [recipe.templates],
  );

  async function handleToggle(nextActive: boolean) {
    if (!nextActive) {
      await toggleRecipe.mutateAsync({
        recipeId: recipe.id,
        isActive: false,
        previewAcknowledged: true,
      });

      return;
    }

    setPendingActive(true);
    setPreviewOpen(true);
    await dryRun.mutateAsync(buildDryRunPayload(undefined, recipe.id));
  }

  async function confirmActivation() {
    if (pendingActive !== true) {
      return;
    }

    await toggleRecipe.mutateAsync({
      recipeId: recipe.id,
      isActive: true,
      previewAcknowledged: true,
    });
    setPreviewOpen(false);
    setPendingActive(null);
  }

  return (
    <article className="rounded-xl border border-slate-200 bg-white p-5">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h3 className="text-base font-semibold text-slate-900">{recipe.name}</h3>
          <p className="mt-1 text-xs text-slate-500">{recipe.recipe_key}</p>
        </div>
        <Can permission="automation.manage">
          <label className="flex items-center gap-2 text-sm text-slate-700">
            <input
              type="checkbox"
              checked={recipe.is_active}
              disabled={toggleRecipe.isPending || dryRun.isPending}
              onChange={(event) => void handleToggle(event.target.checked)}
            />
            Aktiv
          </label>
        </Can>
      </div>

      <dl className="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
        <div>
          <dt className="text-slate-500">Gesendet</dt>
          <dd className="font-medium text-slate-900">{recipe.stats.executions_sent}</dd>
        </div>
        <div>
          <dt className="text-slate-500">Übersprungen</dt>
          <dd className="font-medium text-slate-900">{recipe.stats.executions_skipped}</dd>
        </div>
        <div>
          <dt className="text-slate-500">Buchungen</dt>
          <dd className="font-medium text-slate-900">{recipe.stats.conversions}</dd>
        </div>
        <div>
          <dt className="text-slate-500">Zugerechnet</dt>
          <dd className="font-medium text-slate-900">
            {(recipe.stats.attributed_revenue_cents / 100).toLocaleString("de-DE", {
              style: "currency",
              currency: "EUR",
            })}
          </dd>
        </div>
      </dl>

      {emailTemplates.length > 0 && (
        <div className="mt-4 space-y-3">
          {emailTemplates.map((template) => (
            <TemplateEditor key={template.key} template={template} />
          ))}
        </div>
      )}

      <DryRunPreviewModal
        open={previewOpen}
        onClose={() => {
          setPreviewOpen(false);
          setPendingActive(null);
        }}
        preview={dryRun.data ?? null}
        isLoading={dryRun.isPending}
        onConfirm={() => void confirmActivation()}
        isConfirming={toggleRecipe.isPending}
      />
    </article>
  );
}

export function AutomationRecipesSettings() {
  const { data, isLoading, isError } = useAutomationRecipes();

  if (isLoading) {
    return <p className="text-sm text-slate-500">Lade Automatisierungs-Rezepte…</p>;
  }

  if (isError || !data) {
    return <p className="text-sm text-red-600">Rezepte konnten nicht geladen werden.</p>;
  }

  return (
    <FeatureGate feature="automation_engine">
      <div className="space-y-4">
        <h2 className="text-base font-semibold text-slate-900">Rezepte</h2>
        {data.map((recipe) => (
          <RecipeCard key={recipe.id} recipe={recipe} />
        ))}
      </div>
    </FeatureGate>
  );
}
