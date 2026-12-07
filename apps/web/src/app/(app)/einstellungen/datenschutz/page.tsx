"use client";

import { useMutation, useQuery } from "@tanstack/react-query";
import { apiFetchEnvelope } from "@/lib/api";

type ConsentRow = {
  id: string;
  customer_label: string | null;
  channel: string;
  granted: boolean;
  source: string;
  created_at: string | null;
};

export default function DatenschutzSettingsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["consent-audit"],
    queryFn: async () => {
      const envelope = await apiFetchEnvelope<{ data: ConsentRow[] }>("/settings/gdpr/consent-audit");

      return envelope.data as unknown as ConsentRow[];
    },
  });

  const exportMutation = useMutation({
    mutationFn: async () => {
      await fetch("/api/v1/settings/gdpr/export", { method: "POST", credentials: "include" });
    },
  });

  return (
    <div className="space-y-6 p-6">
      <div>
        <h1 className="text-2xl font-semibold">Datenschutz</h1>
        <p className="text-sm text-slate-600">Consent-Audit und Tenant-Export</p>
      </div>

      <button
        type="button"
        disabled={exportMutation.isPending}
        onClick={() => exportMutation.mutate()}
        className="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50"
      >
        Vollständigen Tenant-Export starten
      </button>

      <section>
        <h2 className="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">Consent-Audit</h2>
        {isLoading ? <p className="text-sm text-slate-500">Lädt…</p> : null}
        <div className="space-y-2">
          {data?.map((row) => (
            <article key={row.id} className="rounded-lg border border-slate-200 bg-white p-3 text-sm">
              <p className="font-medium">{row.customer_label ?? "—"}</p>
              <p className="text-slate-600">
                {row.channel} · {row.granted ? "erteilt" : "widerrufen"} · {row.source}
              </p>
              <p className="text-xs text-slate-400">{row.created_at}</p>
            </article>
          ))}
        </div>
      </section>
    </div>
  );
}
