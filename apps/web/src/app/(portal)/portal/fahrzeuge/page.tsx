"use client";

import Link from "next/link";
import { LicensePlate, ParkedCar, Skeleton, carFrom } from "@werkstattos/ui";
import { PortalShell } from "@/components/portal/portal-shell";
import { usePortalSession, usePortalVisits } from "@/lib/portal/hooks";
import { portalDate } from "@/lib/portal/status";

export default function PortalVehiclesPage() {
  const { data: session } = usePortalSession();
  const { data: visits, isLoading } = usePortalVisits();

  if (!session?.authenticated) {
    return null;
  }

  return (
    <PortalShell branding={session.branding}>
      <div className="portal-main">
        <h1>Ihre Fahrzeuge</h1>
        {isLoading ? (
          <Skeleton className="mt-6 h-56 w-full rounded-xl" />
        ) : visits?.length ? (
          <ul className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {visits.map((visit) => {
              const model = [visit.brand, visit.model].filter(Boolean).join(" ");

              return (
                <li key={visit.vehicle_id}>
                  <Link
                    href={`/portal/fahrzeuge/${visit.vehicle_id}`}
                    className="block rounded-xl bg-white p-6 transition hover:ring-2 hover:ring-slate-900"
                  >
                    <ParkedCar car={carFrom(model, visit.color, visit.plate)} plate={visit.plate} className="mx-auto max-w-[210px]" />
                    <span className="mt-5 flex flex-wrap items-center gap-3">
                      <LicensePlate>{visit.plate}</LicensePlate>
                      <b className="font-bold">{model || "Fahrzeug"}</b>
                    </span>
                    <span className="mt-2 block text-sm text-slate-600">
                      {visit.next_hu_at ? `Nächste HU ${portalDate(visit.next_hu_at, { month: "long", year: "numeric" })}` : "HU-Termin nicht hinterlegt"}
                    </span>
                  </Link>
                </li>
              );
            })}
          </ul>
        ) : (
          <p className="mycar-none mt-6">Noch kein Fahrzeug hinterlegt.</p>
        )}
      </div>
    </PortalShell>
  );
}
