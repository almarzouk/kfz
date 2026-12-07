"use client";

import Link from "next/link";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { AutomationRuleEditor } from "@/components/automation/automation-rule-editor";

export default function NewAutomationRulePage() {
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
        <AutomationRuleEditor />
      </FeatureGate>
    </div>
  );
}
