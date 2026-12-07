"use client";

import { use } from "react";
import { PortalShell } from "@/components/portal/portal-shell";
import { usePortalSession, usePortalVehicleTimeline } from "@/lib/portal/hooks";

type PageProps = {
  params: Promise<{ id: string }>;
};

export default function PortalVehicleDetailPage({ params }: PageProps) {
  const { id } = use(params);
  const { data: session } = usePortalSession();
  const { data, isLoading } = usePortalVehicleTimeline(id);

  if (!session?.authenticated) {
    return null;
  }

  return (
    <PortalShell branding={session.branding}>
      <div className="mx-auto max-w-3xl space-y-4 px-4 py-8">
        {isLoading || !data ? (
          <p className="text-sm text-slate-500">Timeline wird geladen…</p>
        ) : (
          <>
            <div>
              <h1 className="text-xl font-semibold text-slate-900">{data.vehicle.plate}</h1>
              <p className="text-sm text-slate-600">
                {[data.vehicle.brand, data.vehicle.model].filter(Boolean).join(" ")}
              </p>
            </div>
            <div className="space-y-3">
              {data.items.map((item) => (
                <article key={item.id} className="rounded-xl border border-slate-200 bg-white p-4">
                  <p className="text-xs uppercase tracking-wide text-slate-500">{item.type}</p>
                  <h2 className="font-medium text-slate-900">{item.title}</h2>
                  {item.summary ? <p className="mt-1 text-sm text-slate-600">{item.summary}</p> : null}
                  {Array.isArray(item.meta.photos) && item.meta.photos.length > 0 ? (
                    <div className="mt-3 flex flex-wrap gap-2">
                      {(item.meta.photos as Array<{ caption?: string; download_url?: string }>).map((photo) => (
                        <a
                          key={photo.download_url}
                          href={photo.download_url}
                          className="rounded-lg border border-slate-200 px-2 py-1 text-xs text-brand-700"
                          target="_blank"
                          rel="noreferrer"
                        >
                          {photo.caption ?? "Foto"}
                        </a>
                      ))}
                    </div>
                  ) : null}
                </article>
              ))}
            </div>
          </>
        )}
      </div>
    </PortalShell>
  );
}
