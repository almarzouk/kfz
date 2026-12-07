"use client";

import { Badge } from "@werkstattos/ui";
import { huStatusVariant } from "@/components/vehicles/vehicle-timeline";
import { useVehicleServiceSchedules } from "@/lib/services/hooks";

type VehicleServiceSchedulesPanelProps = {
  vehicleId: string;
};

export function VehicleServiceSchedulesPanel({ vehicleId }: VehicleServiceSchedulesPanelProps) {
  const { data: schedules, isLoading } = useVehicleServiceSchedules(vehicleId);

  return (
    <div className="rounded-xl border border-slate-200 bg-white p-4">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h2 className="font-semibold text-slate-900">Service-Fälligkeiten</h2>
          <p className="mt-1 text-sm text-slate-600">
            Nächste Termine aus Wartungsplan und Servicehistorie.
          </p>
        </div>
      </div>

      {isLoading ? (
        <p className="mt-4 text-sm text-slate-500">Lade Fälligkeiten…</p>
      ) : schedules && schedules.length > 0 ? (
        <ul className="mt-4 space-y-3">
          {schedules.map((schedule) => (
            <li
              key={schedule.id}
              className="flex items-start justify-between gap-3 border-b border-slate-100 pb-3 last:border-b-0 last:pb-0"
            >
              <div>
                <p className="font-medium text-slate-900">{schedule.service_type_label}</p>
                <p className="text-sm text-slate-600">
                  {schedule.next_due_at
                    ? new Intl.DateTimeFormat("de-DE", { dateStyle: "long" }).format(
                        new Date(schedule.next_due_at),
                      )
                    : "—"}
                  {schedule.next_due_km
                    ? ` · spätestens ${schedule.next_due_km.toLocaleString("de-DE")} km`
                    : ""}
                </p>
              </div>
              {schedule.due ? (
                <Badge variant={huStatusVariant(schedule.due.status)}>{schedule.due.label}</Badge>
              ) : null}
            </li>
          ))}
        </ul>
      ) : (
        <p className="mt-4 text-sm text-slate-500">
          Noch keine Service-Fälligkeiten hinterlegt. Werden nach dem ersten dokumentierten Service
          berechnet.
        </p>
      )}
    </div>
  );
}
