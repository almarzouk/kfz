"use client";

import Link from "next/link";
import { use } from "react";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { AutomationRuleEditor } from "@/components/automation/automation-rule-editor";
import { useAutomationRule } from "@/lib/automation/hooks";

type PageProps = {
  params: Promise<{ id: string }>;
};

export default function EditAutomationRulePage({ params }: PageProps) {
  const { id } = use(params);
  const { data, isLoading, isError } = useAutomationRule(id);

  return (
    <div className="space-y-6">
      <Link
        href="/automationen"
        className="text-sm text-brand-600 hover:underline"
      >
        ← Automationen
      </Link>

      <FeatureGate
        feature="automation_builder"
        fallback={<UpsellCard feature="automation_builder" />}
      >
        {isLoading ? (
          <p className="text-sm text-slate-500">Lade Regel…</p>
        ) : isError || !data ? (
          <p className="text-sm text-red-600">
            Regel konnte nicht geladen werden.
          </p>
        ) : (
          <AutomationRuleEditor rule={data} />
        )}
      </FeatureGate>
    </div>
  );
}
