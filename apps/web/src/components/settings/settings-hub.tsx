"use client";

import Link from "next/link";
import {
  CreditCard,
  FileSpreadsheet,
  MonitorSmartphone,
  Shield,
  Upload,
  Workflow,
} from "lucide-react";
import { PageHeader } from "@werkstattos/ui";
import { FeatureFlagsPanel } from "@/components/settings/feature-flags-panel";

const settingLinks = [
  {
    href: "/einstellungen/abrechnung",
    title: "Abrechnung & Plan",
    description: "SaaS-Plan, Limits und Zahlungsmittel.",
    icon: CreditCard,
  },
  {
    href: "/einstellungen/datev",
    title: "DATEV-Konten",
    description: "Berater-, Mandanten- und Erlöskonten.",
    icon: FileSpreadsheet,
  },
  {
    href: "/einstellungen/import",
    title: "CSV-Import",
    description: "Kunden und Fahrzeuge übernehmen.",
    icon: Upload,
  },
  {
    href: "/einstellungen/service-mapping",
    title: "Service-Zuordnungen",
    description: "Leistungen für Automationen mappen.",
    icon: Workflow,
  },
  {
    href: "/einstellungen/kiosk",
    title: "Kiosk-Stationen",
    description: "Werkstatt-Tablets koppeln.",
    icon: MonitorSmartphone,
  },
  {
    href: "/einstellungen/datenschutz",
    title: "Datenschutz",
    description: "Export, Einwilligungen, Löschanfragen.",
    icon: Shield,
  },
];

export function SettingsHub() {
  return (
    <div className="space-y-6">
      <PageHeader
        title="Einstellungen"
        description="Werkstatt-Module, Plan und Integrationen."
      />

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        {settingLinks.map((item) => {
          const Icon = item.icon;

          return (
            <Link
              key={item.href}
              href={item.href}
              className="flex gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300 hover:bg-slate-50"
            >
              <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <Icon className="h-4 w-4" strokeWidth={1.75} />
              </span>
              <span>
                <span className="block text-sm font-semibold text-slate-900">{item.title}</span>
                <span className="mt-0.5 block text-sm text-slate-500">{item.description}</span>
              </span>
            </Link>
          );
        })}
      </div>

      <FeatureFlagsPanel />
    </div>
  );
}
