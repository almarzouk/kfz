"use client";

import Link from "next/link";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { AutomationRecipesSettings } from "@/components/automation/automation-recipes-settings";
import { AutomationRulesList } from "@/components/automation/automation-rules-list";
import { AutomationChannelSettings } from "@/components/automation/automation-channel-settings";

export default function AutomationsPage() {
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-[1.75rem] font-extrabold leading-[1.1] tracking-[-0.02em] text-slate-900 lg:text-[2.125rem]">Automationen</h1>
        <p className="mt-1 text-sm text-slate-600">
          Rezepte aktivieren, eigene Regeln bauen, Nachrichtenvorlagen anpassen und Statistiken
          einsehen.
        </p>
      </div>

      <FeatureGate feature="automation_engine" fallback={<UpsellCard feature="automation_engine" />}>
        <div className="flex flex-wrap items-center justify-end gap-3">
          <Link
            href="/automationen/protokoll"
            className="text-sm font-medium text-brand-600 hover:underline"
          >
            Protokoll ansehen
          </Link>
        </div>
        <FeatureGate
          feature="automation_builder"
          fallback={
            <div className="space-y-4">
              <AutomationRecipesSettings />
              <UpsellCard feature="automation_builder" />
            </div>
          }
        >
          <div className="space-y-6">
            <AutomationRulesList />
            <AutomationChannelSettings />
            <AutomationRecipesSettings />
          </div>
        </FeatureGate>
      </FeatureGate>
    </div>
  );
}
