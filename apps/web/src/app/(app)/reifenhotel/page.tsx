"use client";

import { useQuery } from "@tanstack/react-query";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { apiFetchEnvelope } from "@/lib/api";

type TireStorageRow = {
  id: string;
  season: string;
  location_code: string | null;
  label_token: string;
  stored_at: string | null;
  retrieved_at: string | null;
  status: string;
  vehicle?: { plate: string | null };
  customer?: { name: string };
};

type CapacityRow = {
  location_code: string;
  count: number;
};

export default function TireHotelPage() {
  const { data: storages, isLoading } = useQuery({
    queryKey: ["tire-storages"],
    queryFn: async () => {
      const envelope = await apiFetchEnvelope<{ data: TireStorageRow[] }>(
        "/tire-storages?stored_only=1",
      );

      return envelope.data as unknown as TireStorageRow[];
    },
  });

  const { data: capacity } = useQuery({
    queryKey: ["tire-storages-capacity"],
    queryFn: async () => {
      const envelope = await apiFetchEnvelope<{ data: CapacityRow[] }>("/tire-storages/capacity");

      return envelope.data as unknown as CapacityRow[];
    },
  });

  return (
    <FeatureGate feature="tire_hotel" fallback={<UpsellCard feature="tire_hotel" />}>
      <div className="space-y-6 p-6">
        <div>
          <h1 className="text-2xl font-semibold">Reifenhotel</h1>
          <p className="text-sm text-slate-600">Eingelagerte Reifensätze und Lagerkapazität</p>
        </div>

        {capacity && capacity.length > 0 ? (
          <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            {capacity.map((row) => (
              <article key={row.location_code} className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs uppercase tracking-wide text-slate-500">{row.location_code}</p>
                <p className="mt-1 text-2xl font-semibold text-slate-900">{row.count}</p>
                <p className="text-xs text-slate-500">Sätze eingelagert</p>
              </article>
            ))}
          </section>
        ) : null}

        {isLoading ? <p className="text-sm text-slate-500">Einlagerungen werden geladen…</p> : null}

        <div className="space-y-3">
          {storages?.map((storage) => (
            <article key={storage.id} className="rounded-xl border border-slate-200 bg-white p-4">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="font-medium text-slate-900">
                    {storage.vehicle?.plate ?? "—"} · {storage.season}
                  </p>
                  <p className="text-sm text-slate-600">{storage.customer?.name ?? "—"}</p>
                  <p className="mt-1 text-xs text-slate-500">
                    {storage.location_code ?? "—"} · Label: {storage.label_token}
                  </p>
                </div>
                <span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                  {storage.status}
                </span>
              </div>
            </article>
          ))}
        </div>
      </div>
    </FeatureGate>
  );
}
