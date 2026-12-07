"use client";

import Link from "next/link";
import { Badge, Button } from "@werkstattos/ui";
import { DemoSmsButton } from "@/components/demo/demo-sms-button";
import { formatGermanTimeRange } from "@/components/scheduling/calendar-utils";
import {
  appointmentStatusBadgeVariant,
  type Appointment,
} from "@/lib/scheduling/types";

type AppointmentDetailPanelProps = {
  appointment: Appointment | null;
  isMarkingNoShow: boolean;
  onClose: () => void;
  onMarkNoShow: (id: string) => void;
};

export function AppointmentDetailPanel({
  appointment,
  isMarkingNoShow,
  onClose,
  onMarkNoShow,
}: AppointmentDetailPanelProps) {
  if (!appointment) {
    return null;
  }

  const canMarkNoShow = appointment.status !== "no_show" && appointment.status !== "storniert";

  return (
    <div className="fixed inset-y-0 right-0 z-40 flex w-full max-w-md">
      <button
        type="button"
        className="flex-1 bg-slate-900/30"
        aria-label="Detailansicht schließen"
        onClick={onClose}
      />

      <aside className="flex h-full w-full max-w-md flex-col border-l border-slate-200 bg-white">
        <div className="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
          <div className="min-w-0">
            <p className="text-xs font-semibold uppercase tracking-wide text-slate-400">Termin</p>
            <h2 className="truncate text-xl font-semibold text-slate-900">
              {appointment.title ?? "Termin"}
            </h2>
            <p className="mt-1 text-sm text-slate-500">
              {formatGermanTimeRange(appointment.starts_at, appointment.ends_at)}
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
            aria-label="Schließen"
          >
            ✕
          </button>
        </div>

        <div className="flex-1 space-y-5 overflow-y-auto px-5 py-5">
          <div className="flex flex-wrap items-center gap-2">
            <Badge variant={appointmentStatusBadgeVariant[appointment.status]} shape="rounded">
              {appointment.status_label ?? appointment.status}
            </Badge>
            {appointment.resource_name ? (
              <Badge variant="outline" shape="rounded">
                {appointment.resource_name}
              </Badge>
            ) : null}
          </div>

          <dl className="space-y-4 text-sm">
            <div>
              <dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">Kunde</dt>
              <dd className="mt-1 font-medium text-slate-900">
                {appointment.customer_id ? (
                  <Link href={`/kunden/${appointment.customer_id}`} className="text-brand-700 hover:underline">
                    {appointment.customer_display_name ?? "Kunde öffnen"}
                  </Link>
                ) : (
                  <span className="text-slate-500">Nicht verknüpft</span>
                )}
              </dd>
            </div>

            <div>
              <dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">Fahrzeug</dt>
              <dd className="mt-1 font-medium text-slate-900">
                {appointment.vehicle_id ? (
                  <Link href={`/fahrzeuge/${appointment.vehicle_id}`} className="text-brand-700 hover:underline">
                    {appointment.vehicle_plate ?? appointment.vehicle_label ?? "Fahrzeug öffnen"}
                  </Link>
                ) : (
                  <span className="text-slate-500">Nicht verknüpft</span>
                )}
              </dd>
            </div>

            <div>
              <dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">Auftrag</dt>
              <dd className="mt-1 font-medium text-slate-900">
                {appointment.work_order_id ? (
                  <Link
                    href={`/auftraege/${appointment.work_order_id}`}
                    className="text-brand-700 hover:underline"
                  >
                    {appointment.work_order_number ?? "Auftrag öffnen"}
                  </Link>
                ) : (
                  <span className="text-slate-500">Noch nicht verknüpft</span>
                )}
              </dd>
            </div>

            {appointment.service_type ? (
              <div>
                <dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">Leistung</dt>
                <dd className="mt-1 text-slate-800">{appointment.service_type}</dd>
              </div>
            ) : null}

            {appointment.notes ? (
              <div>
                <dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">Notizen</dt>
                <dd className="mt-1 whitespace-pre-wrap text-slate-700">{appointment.notes}</dd>
              </div>
            ) : null}
          </dl>
        </div>

        <div className="space-y-2 border-t border-slate-100 px-5 py-4">
          {appointment.customer_id ? (
            <DemoSmsButton appointmentId={appointment.id} className="w-full" />
          ) : null}
          {canMarkNoShow ? (
            <Button
              variant="destructive"
              className="w-full"
              disabled={isMarkingNoShow}
              onClick={() => onMarkNoShow(appointment.id)}
            >
              Als No-Show markieren
            </Button>
          ) : (
            <p className="text-center text-sm text-slate-500">Keine weiteren Aktionen verfügbar.</p>
          )}
        </div>
      </aside>
    </div>
  );
}
