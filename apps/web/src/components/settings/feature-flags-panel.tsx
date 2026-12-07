"use client";

import Link from "next/link";
import { Badge, Switch } from "@werkstattos/ui";
import { useFeatureSettings, useUpdateFeatureFlag } from "@/lib/settings/features-hooks";
import type { FeatureFlagItem, FeatureFlagSource } from "@/lib/settings/features-api";

const sourceLabel: Record<FeatureFlagSource, string> = {
  plan: "Plan",
  override: "Angepasst",
  default: "Standard",
  kill_switch: "Gesperrt",
};

function FeatureRow({ item }: { item: FeatureFlagItem }) {
  const update = useUpdateFeatureFlag();

  return (
    <div className="flex items-start justify-between gap-4 border-b border-slate-100 py-4 last:border-b-0">
      <div className="min-w-0">
        <div className="flex flex-wrap items-center gap-2">
          <p className="text-sm font-semibold text-slate-900">{item.label}</p>
          <Badge variant={item.enabled ? "success" : "secondary"} shape="rounded">
            {sourceLabel[item.source]}
          </Badge>
        </div>
        <p className="mt-1 text-sm leading-relaxed text-slate-500">{item.description}</p>
        {!item.can_toggle && !item.enabled && item.required_plan ? (
          <p className="mt-2 text-xs font-medium text-brand-700">
            Verfügbar ab {item.required_plan[0].toUpperCase() + item.required_plan.slice(1)}.{" "}
            <Link href="/einstellungen/abrechnung" className="underline">
              Plan upgraden
            </Link>
          </p>
        ) : null}
      </div>
      <Switch
        checked={item.enabled}
        disabled={!item.can_toggle || update.isPending}
        aria-label={item.label}
        onChange={(event) => {
          update.mutate({
            feature: item.key,
            enabled: event.target.checked,
          });
        }}
      />
    </div>
  );
}

export function FeatureFlagsPanel() {
  const { data, isLoading, isError } = useFeatureSettings();

  if (isLoading) {
    return <p className="text-sm text-slate-500">Funktionen werden geladen…</p>;
  }

  if (isError || !data) {
    return <p className="text-sm text-rose-600">Funktionen konnten nicht geladen werden.</p>;
  }

  return (
    <section className="rounded-2xl border border-slate-200 bg-white p-5">
      <div className="mb-2">
        <h2 className="text-base font-semibold text-slate-900">Module & Feature Flags</h2>
        <p className="mt-1 text-sm text-slate-500">
          {data.plan_key
            ? `Plan ${data.plan_key} legt die Basis fest. Enthaltene Module können Sie abschalten; fehlende brauchen ein Upgrade.`
            : "Enthaltene Module können Sie abschalten; fehlende brauchen ein Upgrade."}
        </p>
      </div>
      <div>
        {data.features.map((item) => (
          <FeatureRow key={item.key} item={item} />
        ))}
      </div>
    </section>
  );
}
