"use client";

import Link from "next/link";
import { PageHeader, ToolIcon } from "@werkstattos/ui";
import { FeatureFlagsPanel } from "@/components/settings/feature-flags-panel";

const settingLinks = [
  {
    href: "/einstellungen/abrechnung",
    title: "Abrechnung & Plan",
    description: "Tarif, Limits und Zahlungsmittel.",
    icon: "wallet",
  },
  {
    href: "/einstellungen/datev",
    title: "DATEV-Konten",
    description: "Berater-, Mandanten- und Erlöskonten.",
    icon: "file-spreadsheet",
  },
  {
    href: "/einstellungen/import",
    title: "CSV-Import",
    description: "Kunden und Fahrzeuge übernehmen.",
    icon: "users",
  },
  {
    href: "/einstellungen/service-mapping",
    title: "Service-Zuordnungen",
    description: "Welche Leistung welche Erinnerung auslöst.",
    icon: "workflow",
  },
  {
    href: "/einstellungen/kiosk",
    title: "Kiosk-Stationen",
    description: "Werkstatt-Tablets koppeln.",
    icon: "clock",
  },
  {
    href: "/einstellungen/datenschutz",
    title: "Datenschutz",
    description: "Export, Einwilligungen, Löschanfragen.",
    icon: "shield",
  },
] as const;

export function SettingsHub() {
  return (
    <div className="space-y-6">
      <PageHeader
        title="Einstellungen"
        description="Werkstatt-Module, Plan und Integrationen."
      />

      <nav aria-label="Bereiche der Einstellungen" className="settings-wall pegboard">
        <ul>
          {settingLinks.map((item) => (
            <li key={item.href}>
              <Link href={item.href}>
                <ToolIcon name={item.icon} className="toolwall-tool" />
                <b>{item.title}</b>
                <span>{item.description}</span>
              </Link>
            </li>
          ))}
        </ul>
      </nav>

      <FeatureFlagsPanel />
    </div>
  );
}
