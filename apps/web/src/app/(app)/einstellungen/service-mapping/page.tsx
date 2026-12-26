import { ServiceItemMappingSettings } from "@/components/settings/service-item-mapping-settings";

export default function ServiceMappingSettingsPage() {
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-[1.75rem] font-extrabold leading-[1.1] tracking-[-0.02em] text-slate-900 lg:text-[2.125rem]">
          Service-Zuordnungen
        </h1>
        <p className="mt-1 text-sm text-slate-600">
          Eigene Muster für die Erkennung von Servicearten bei
          Auftragsabschluss.
        </p>
      </div>
      <div className="rounded-xl bg-white p-4">
        <ServiceItemMappingSettings />
      </div>
    </div>
  );
}
