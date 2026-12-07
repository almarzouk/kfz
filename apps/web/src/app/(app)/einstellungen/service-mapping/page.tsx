import Link from "next/link";
import { ServiceItemMappingSettings } from "@/components/settings/service-item-mapping-settings";

export default function ServiceMappingSettingsPage() {
  return (
    <div className="space-y-6">
      <Link
        href="/einstellungen"
        className="text-sm text-brand-700 hover:underline"
      >
        ← Einstellungen
      </Link>
      <div>
        <h1 className="text-xl font-semibold text-slate-900">
          Service-Zuordnungen
        </h1>
        <p className="mt-1 text-sm text-slate-600">
          Eigene Muster für die Erkennung von Servicearten bei
          Auftragsabschluss.
        </p>
      </div>
      <div className="rounded-xl border border-slate-200 bg-white p-4">
        <ServiceItemMappingSettings />
      </div>
    </div>
  );
}
