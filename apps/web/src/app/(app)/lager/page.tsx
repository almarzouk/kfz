"use client";

import { useQuery } from "@tanstack/react-query";
import { EmptyState } from "@werkstattos/ui";
import { apiFetchEnvelope } from "@/lib/api";

type Part = {
  id: string;
  sku: string | null;
  name: string;
  total_qty: number;
  min_stock: number;
  below_minimum: boolean;
};

function asList<T>(value: T[] | { data?: T[] } | null | undefined): T[] {
  return Array.isArray(value) ? value : (value?.data ?? []);
}

export default function InventoryPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["parts"],
    queryFn: async () => {
      const envelope = await apiFetchEnvelope<Part[] | { data: Part[] }>("/parts");
      return asList(envelope.data);
    },
  });

  return (
    <div className="space-y-4 p-6">
      <h1 className="text-2xl font-semibold">Lager</h1>
      {isLoading ? <p className="text-sm text-slate-500">Teile werden geladen…</p> : null}
      {!isLoading && !data?.length ? (
        <EmptyState
          title="Noch keine Teile"
          description="Legen Sie das erste Ersatzteil an, um Bestände und Mindestmengen zu führen."
        />
      ) : null}
      {data?.map((part) => (
        <article key={part.id} className="rounded-xl border border-slate-200 bg-white p-4">
          <p className="font-medium">{part.name}</p>
          <p className="text-sm text-slate-600">{part.sku ?? "—"} · Bestand: {part.total_qty}</p>
          {part.below_minimum ? <p className="text-xs text-amber-700">Unter Mindestbestand</p> : null}
        </article>
      ))}
    </div>
  );
}
