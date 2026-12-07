"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import type { PortalBranding } from "@/lib/portal/api";

const NAV = [
  { href: "/portal", label: "Übersicht" },
  { href: "/portal/fahrzeuge", label: "Fahrzeuge" },
  { href: "/portal/rechnungen", label: "Rechnungen" },
  { href: "/portal/abos", label: "Abos" },
  { href: "/portal/termine", label: "Termine" },
  { href: "/portal/profil", label: "Profil" },
] as const;

type PortalShellProps = {
  branding?: PortalBranding | null;
  children: React.ReactNode;
};

export function PortalShell({ branding, children }: PortalShellProps) {
  const pathname = usePathname();
  const primary = branding?.primary_color ?? "#2563eb";

  return (
    <div className="min-h-screen bg-slate-50">
      <header className="border-b border-slate-200 bg-white">
        <div className="mx-auto max-w-3xl px-4 py-4">
          <div className="flex items-center gap-3">
            {branding?.logo_url ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={branding.logo_url} alt="" className="h-10 w-auto object-contain" />
            ) : (
              <div
                className="flex h-10 w-10 items-center justify-center rounded-lg text-sm font-bold text-white"
                style={{ backgroundColor: primary }}
              >
                {(branding?.name ?? "W").slice(0, 1)}
              </div>
            )}
            <div>
              <p className="text-sm font-semibold text-slate-900">{branding?.name ?? "Kundenportal"}</p>
              <p className="text-xs text-slate-500">Ihr Werkstatt-Zugang</p>
            </div>
          </div>
          <nav className="mt-4 flex flex-wrap gap-2">
            {NAV.map((item) => {
              const active = pathname === item.href;

              return (
                <Link
                  key={item.href}
                  href={item.href}
                  className={`rounded-lg px-3 py-1.5 text-sm font-medium ${
                    active ? "text-white" : "bg-slate-100 text-slate-600 hover:bg-slate-200"
                  }`}
                  style={active ? { backgroundColor: primary } : undefined}
                >
                  {item.label}
                </Link>
              );
            })}
          </nav>
        </div>
      </header>
      <main>{children}</main>
    </div>
  );
}
