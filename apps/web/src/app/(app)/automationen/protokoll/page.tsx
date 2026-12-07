"use client";

import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { AutomationLedgerScreen } from "@/components/automation/automation-ledger-screen";

export default function AutomationLedgerPage() {
  return (
    <div className="space-y-6">
      <FeatureGate
        feature="automation_engine"
        fallback={<UpsellCard feature="automation_engine" />}
      >
        <AutomationLedgerScreen />
      </FeatureGate>
    </div>
  );
}
