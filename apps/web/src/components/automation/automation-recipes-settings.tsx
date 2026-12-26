"use client";

import { useMemo, useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { formatEuro } from "@/lib/dashboard/api";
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
    <div className="space-y-3 rounded-lg bg-slate-50 p-4">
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
          className="mt-1 min-h-40 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-base"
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

function Stat({ label, value }: { label: string; value: number }) {
  return (
    <div>
      <span className="block text-sm text-slate-500">{label}</span>
      <b className="tabular-nums">{value.toLocaleString("de-DE")}</b>
    </div>
  );
}

/** One recipe as a row; the bar compares what it brought in with the best one. */
function RecipeRow({ recipe, best }: { recipe: AutomationRecipe; best: number }) {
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

  const { stats } = recipe;

  return (
    <li className="py-4">
      <div className="grid grid-cols-2 items-center gap-x-6 gap-y-3 sm:grid-cols-4 lg:grid-cols-[minmax(0,2.2fr)_repeat(3,minmax(0,0.8fr))_minmax(0,1.8fr)_auto]">
        <h3 className="col-span-2 text-lg font-extrabold leading-tight tracking-tight sm:col-span-4 lg:col-span-1">{recipe.name}</h3>
        <Stat label="Gesendet" value={stats.executions_sent} />
        <Stat label="Übersprungen" value={stats.executions_skipped} />
        <Stat label="Buchungen" value={stats.conversions} />
        <div>
          <span className="block text-sm text-slate-500">Umsatz daraus</span>
          <b className="tabular-nums">{formatEuro(stats.attributed_revenue_cents)}</b>
          <span className="mt-1.5 block h-2 bg-slate-100" aria-hidden>
            <span className="block h-full bg-[var(--viz-1)]" style={{ width: `${best > 0 ? (stats.attributed_revenue_cents / best) * 100 : 0}%` }} />
          </span>
        </div>
        <Can permission="automation.manage">
          <label className="flex min-h-11 items-center gap-2.5 font-bold">
            <input
              type="checkbox"
              className="size-5 accent-[var(--orange)]"
              checked={recipe.is_active}
              disabled={toggleRecipe.isPending || dryRun.isPending}
              onChange={(event) => void handleToggle(event.target.checked)}
            />
            Aktiv
            <span className="sr-only">: {recipe.name}</span>
          </label>
        </Can>
      </div>

      {emailTemplates.length > 0 ? (
        <details className="mt-2">
          <summary className="inline-flex min-h-11 cursor-pointer items-center font-bold underline underline-offset-4">
            {emailTemplates.length === 1 ? "Text der E-Mail" : `Texte der ${emailTemplates.length} E-Mails`}
            <span className="sr-only"> für {recipe.name}</span>
          </summary>
          <div className="mt-2 grid grid-cols-1 gap-4 xl:grid-cols-2">
            {emailTemplates.map((template) => (
              <TemplateEditor key={template.key} template={template} />
            ))}
          </div>
        </details>
      ) : null}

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
    </li>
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

  const recipes = [...data].sort(
    (a, b) => b.stats.attributed_revenue_cents - a.stats.attributed_revenue_cents || b.stats.executions_sent - a.stats.executions_sent || a.name.localeCompare(b.name, "de"),
  );

  return (
    <FeatureGate feature="automation_engine">
      <section className="rounded-xl bg-white px-6 pb-3 pt-5" aria-labelledby="recipes-title">
        <h2 id="recipes-title" className="text-lg font-extrabold tracking-tight text-slate-900">Rezepte</h2>
        <p className="mt-1 text-sm text-slate-600">Fertige Erinnerungen. Was am meisten gebracht hat, steht oben.</p>
        <ul className="mt-2 divide-y divide-slate-200">
          {recipes.map((recipe) => (
            <RecipeRow key={recipe.id} recipe={recipe} best={recipes[0].stats.attributed_revenue_cents} />
          ))}
        </ul>
      </section>
    </FeatureGate>
  );
}
