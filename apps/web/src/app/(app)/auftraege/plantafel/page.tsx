"use client";

import { useQuery } from "@tanstack/react-query";
import { useMemo } from "react";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { PlantafelGrid } from "@/components/scheduling/plantafel-grid";
import { apiFetchEnvelope } from "@/lib/api";

type PlantafelAppointment = {
  id: string;
  title: string | null;
  resource_id: string | null;
  starts_at: string;
  ends_at: string;
  customer_display_name?: string | null;
  vehicle_plate?: string | null;
};

type PlantafelData = {
  resources: Array<{ id: string; name: string }>;
  appointments: PlantafelAppointment[] | { data: PlantafelAppointment[] };
  absences: Array<{ employee_name: string | null; starts_on: string; ends_on: string }>;
  unscheduled: Array<{ id: string; number: string; customer_name: string; vehicle_plate: string | null }>;
};

function asList<T>(value: T[] | { data?: T[] } | null | undefined): T[] {
  return Array.isArray(value) ? value : (value?.data ?? []);
}

export default function PlantafelPage() {
  const range = useMemo(() => {
    const from = new Date();
    from.setHours(0, 0, 0, 0);
    const to = new Date(from);
    to.setDate(to.getDate() + 7);

    return { from, to };
  }, []);

  const { data, isLoading } = useQuery({
    queryKey: ["plantafel", range.from.toISOString(), range.to.toISOString()],
    queryFn: async () => {
      const envelope = await apiFetchEnvelope<PlantafelData>(
        `/plantafel?from=${encodeURIComponent(range.from.toISOString())}&to=${encodeURIComponent(range.to.toISOString())}`,
      );

      return envelope.data;
    },
  });

  return (
    <FeatureGate feature="plantafel" fallback={<UpsellCard feature="plantafel" />}>
      <div className="space-y-6 p-6">
        <div>
          <h1 className="text-2xl font-semibold">Plantafel</h1>
          <p className="text-sm text-slate-600">Ressourcenplanung — Termine per Drag &amp; Drop verschieben</p>
        </div>

        {isLoading ? <p className="text-sm text-slate-500">Plantafel wird geladen…</p> : null}

        {data ? (
          <>
            <PlantafelGrid
              resources={data.resources ?? []}
              appointments={asList(data.appointments)}
              rangeFrom={range.from}
            />

            {asList(data.absences).length > 0 ? (
              <section className="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p className="text-sm font-medium text-amber-900">Abwesenheiten</p>
                <ul className="mt-2 space-y-1 text-sm text-amber-800">
                  {asList(data.absences).map((absence) => (
                    <li key={`${absence.employee_name ?? "unknown"}-${absence.starts_on}`}>
                      {absence.employee_name} · {absence.starts_on} – {absence.ends_on}
                    </li>
                  ))}
                </ul>
              </section>
            ) : null}

            <section>
              <h2 className="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">Ungeplant</h2>
              <div className="space-y-2">
                {asList(data.unscheduled).map((item) => (
                  <article key={item.id} className="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-3 text-sm">
                    {item.number} · {item.customer_name} · {item.vehicle_plate ?? "—"}
                  </article>
                ))}
              </div>
            </section>
          </>
        ) : null}
      </div>
    </FeatureGate>
  );
}
