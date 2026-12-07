"use client";

import Link from "next/link";
import { PortalShell } from "@/components/portal/portal-shell";
import { usePortalSession, usePortalVehicles } from "@/lib/portal/hooks";

export default function PortalVehiclesPage() {
  const { data: session } = usePortalSession();
  const { data: vehicles, isLoading } = usePortalVehicles();

  if (!session?.authenticated) {
    return null;
  }

  return (
    <PortalShell branding={session.branding}>
      <div className="mx-auto max-w-3xl space-y-4 px-4 py-8">
        <h1 className="text-xl font-semibold text-slate-900">Ihre Fahrzeuge</h1>
        {isLoading ? (
          <p className="text-sm text-slate-500">Fahrzeuge werden geladen…</p>
        ) : (
          vehicles?.map((vehicle) => (
            <Link
              key={vehicle.id}
              href={`/portal/fahrzeuge/${vehicle.id}`}
              className="block rounded-xl border border-slate-200 bg-white p-4 hover:border-brand-300"
            >
              <p className="font-semibold text-slate-900">{vehicle.plate}</p>
              <p className="text-sm text-slate-600">
                {[vehicle.brand, vehicle.model].filter(Boolean).join(" ") || "Fahrzeug"}
              </p>
            </Link>
          ))
        )}
      </div>
    </PortalShell>
  );
}
