"use client";

import { use } from "react";
import { LicensePlate } from "@werkstattos/ui";
import { readableSummary } from "@/lib/work-orders/status-labels";
import { portalDate } from "@/lib/portal/status";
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
      <div className="portal-main space-y-4">
        {isLoading || !data ? (
          <p className="text-sm text-slate-500">Verlauf wird geladen…</p>
        ) : (
          <>
            <div>
              <h1 className="text-3xl"><LicensePlate size="lg">{data.vehicle.plate}</LicensePlate></h1>
              <p className="mt-3 text-lg font-bold">
                {[data.vehicle.brand, data.vehicle.model].filter(Boolean).join(" ")}
              </p>
            </div>
            <div className="space-y-3">
              {data.items.map((item) => (
                <article key={item.id} className="rounded-xl bg-white p-4">
                  <p className="text-sm text-slate-600">{portalDate(item.occurred_at)}</p>
                  <h2 className="font-medium text-slate-900">{item.title}</h2>
                  {item.summary ? <p className="mt-1 text-sm text-slate-600">{readableSummary(item.summary)}</p> : null}
                  {Array.isArray(item.meta.photos) && item.meta.photos.length > 0 ? (
                    <div className="mt-3 flex flex-wrap gap-2">
                      {(item.meta.photos as Array<{ caption?: string; download_url?: string }>).map((photo) => (
                        <a
                          key={photo.download_url}
                          href={photo.download_url}
                          className="rounded-lg border border-slate-400 px-2 py-1 text-[13px] text-brand-700"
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
