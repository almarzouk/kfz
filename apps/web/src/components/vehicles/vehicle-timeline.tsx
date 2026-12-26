"use client";

import { Badge } from "@werkstattos/ui";
import { readableSummary } from "@/lib/work-orders/status-labels";
import { useVehicleTimeline } from "@/lib/vehicles/hooks";
import type { HuDueInfo, VehicleTimelineItem, VehicleTimelineType } from "@/lib/vehicles/types";

const typeLabels: Record<VehicleTimelineType, string> = {
  mileage: "Kilometerstand",
  work_order: "Auftrag",
  document: "Dokument",
  service_record: "Service",
  invoice: "Rechnung",
};

function timelineBadge(type: VehicleTimelineType) {
  if (type === "document") {
    return <Badge variant="secondary">Dokument</Badge>;
  }

  if (type === "mileage") {
    return <Badge variant="default">km</Badge>;
  }

  if (type === "work_order") {
    return <Badge variant="outline">Auftrag</Badge>;
  }

  return <Badge variant="secondary">{typeLabels[type] ?? type}</Badge>;
}

function formatWhen(value: string, withTime: boolean): string {
  return new Intl.DateTimeFormat("de-DE", {
    dateStyle: "medium",
    // Services are booked per day, their time says nothing.
    ...(withTime ? { timeStyle: "short" } : {}),
  }).format(new Date(value));
}

type VehicleTimelineProps = {
  vehicleId: string;
};

export function VehicleTimeline({ vehicleId }: VehicleTimelineProps) {
  const { data = [], isLoading } = useVehicleTimeline(vehicleId);

  if (isLoading) {
    return (
      <div className="rounded-xl bg-white p-6 text-sm text-slate-500">
        Fahrzeug-Timeline wird geladen…
      </div>
    );
  }

  return (
    <div className="rounded-xl bg-white">
      <div className="border-b border-slate-200 px-6 py-4">
        <h2 className="text-lg font-extrabold tracking-tight text-slate-900">Fahrzeug-Timeline</h2>
        <p className="text-sm text-slate-600">
          Kilometerstände, Aufträge und Dokumente in einem Verlauf.
        </p>
      </div>

      {data.length === 0 ? (
        <div className="px-6 py-10 text-sm text-slate-500">
          Noch keine Einträge vorhanden.
        </div>
      ) : (
        <ul className="divide-y divide-slate-100">
          {data.map((item: VehicleTimelineItem) => (
            <li key={item.id} className="px-6 py-4">
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                  <p className="font-medium text-slate-900">{item.title}</p>
                  {item.summary ? (
                    <p className="mt-1 text-sm text-slate-600">{readableSummary(item.summary)}</p>
                  ) : null}
                </div>
                {timelineBadge(item.type)}
              </div>
              <p className="mt-2 text-[13px] text-slate-500">{formatWhen(item.occurred_at, item.type !== "service_record")}</p>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

export function huStatusVariant(status: HuDueInfo["status"]) {
  switch (status) {
    case "overdue":
      return "destructive" as const;
    case "due_today":
    case "due_soon":
      return "warning" as const;
    case "upcoming":
      return "default" as const;
    default:
      return "success" as const;
  }
}
