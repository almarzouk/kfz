"use client";

import { useMemo, type CSSProperties } from "react";
import {
  RESOURCE_COLUMN_MIN_WIDTH,
  SLOT_HEIGHT_PX,
  appointmentBlockStyle,
  appointmentEventStyles,
  currentTimeIndicatorTop,
  dayBounds,
  formatGermanTimeRange,
  gridHeightPx,
  isToday,
  slotLabels,
} from "@/components/scheduling/calendar-utils";
import type { Appointment, WorkshopResource } from "@/lib/scheduling/types";

type ResourceTimeGridProps = {
  date: Date;
  resources: WorkshopResource[];
  appointments: Appointment[];
  onSlotClick: (resourceId: string, time: string) => void;
  onAppointmentClick: (appointment: Appointment) => void;
};

function AppointmentBlock({
  appointment,
  style,
  onClick,
}: {
  appointment: Appointment;
  style: CSSProperties;
  onClick: () => void;
}) {
  const palette = appointmentEventStyles[appointment.status];

  return (
    <button
      type="button"
      onClick={onClick}
      className={`absolute inset-x-1.5 overflow-hidden rounded-lg border px-2 py-1.5 text-left transition hover:brightness-[0.98] ${palette.container}`}
      style={style}
    >
      <span className={`absolute inset-y-1 left-0 w-1 rounded-full ${palette.accent}`} />
      <p className="truncate pl-2 text-xs font-semibold">{appointment.title ?? "Termin"}</p>
      <p className="truncate pl-2 text-[11px] opacity-80">
        {formatGermanTimeRange(appointment.starts_at, appointment.ends_at)}
      </p>
      {appointment.customer_display_name || appointment.vehicle_plate ? (
        <p className="truncate pl-2 text-[11px] opacity-70">
          {appointment.customer_display_name ?? appointment.vehicle_plate}
        </p>
      ) : null}
    </button>
  );
}

export function ResourceTimeGrid({
  date,
  resources,
  appointments,
  onSlotClick,
  onAppointmentClick,
}: ResourceTimeGridProps) {
  const slots = useMemo(() => slotLabels(), []);
  const { start: dayStart, end: dayEnd } = useMemo(() => dayBounds(date), [date]);
  const gridHeight = gridHeightPx();
  const nowIndicator = isToday(date) ? currentTimeIndicatorTop(dayStart) : null;

  const appointmentsByResource = useMemo(() => {
    const grouped = new Map<string, Appointment[]>();

    for (const resource of resources) {
      grouped.set(resource.id, []);
    }

    for (const appointment of appointments) {
      if (!appointment.resource_id) {
        continue;
      }

      grouped.get(appointment.resource_id)?.push(appointment);
    }

    return grouped;
  }, [appointments, resources]);

  return (
    <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
      <div
        className="grid min-w-max border-b border-slate-200 bg-slate-50/90"
        style={{
          gridTemplateColumns: `72px repeat(${resources.length}, minmax(${RESOURCE_COLUMN_MIN_WIDTH}px, 1fr))`,
        }}
      >
        <div className="px-3 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Zeit</div>
        {resources.map((resource) => (
          <div
            key={resource.id}
            className="border-l border-slate-200 px-3 py-3 text-sm font-semibold text-slate-800"
          >
            {resource.name}
          </div>
        ))}
      </div>

      <div
        className="grid min-w-max"
        style={{
          gridTemplateColumns: `72px repeat(${resources.length}, minmax(${RESOURCE_COLUMN_MIN_WIDTH}px, 1fr))`,
        }}
      >
        <div className="border-r border-slate-100 bg-slate-50/40">
          {slots.map((slot) => (
            <div
              key={slot}
              className="flex items-start justify-end border-b border-slate-100 pr-2 text-[11px] text-slate-400"
              style={{ height: SLOT_HEIGHT_PX }}
            >
              {slot.endsWith(":00") ? slot : ""}
            </div>
          ))}
        </div>

        {resources.map((resource) => (
          <div key={resource.id} className="relative border-l border-slate-100 bg-white">
            <div className="relative" style={{ height: gridHeight }}>
              {slots.map((slot, index) => (
                <button
                  key={`${resource.id}-${slot}`}
                  type="button"
                  className="absolute left-0 right-0 border-b border-slate-50 transition hover:bg-brand-50/50"
                  style={{
                    top: `${(index / slots.length) * 100}%`,
                    height: `${(1 / slots.length) * 100}%`,
                  }}
                  onClick={() => onSlotClick(resource.id, slot)}
                  aria-label={`Termin um ${slot} auf ${resource.name}`}
                />
              ))}

              {nowIndicator !== null ? (
                <div
                  className="pointer-events-none absolute left-0 right-0 z-20 border-t-2 border-rose-500"
                  style={{ top: `${nowIndicator}%` }}
                >
                  <span className="absolute -left-1 -top-1.5 h-3 w-3 rounded-full bg-rose-500" />
                </div>
              ) : null}

              {(appointmentsByResource.get(resource.id) ?? []).map((appointment) => {
                const style = appointmentBlockStyle(appointment, dayStart, dayEnd);

                if (!style) {
                  return null;
                }

                return (
                  <AppointmentBlock
                    key={appointment.id}
                    appointment={appointment}
                    style={style}
                    onClick={() => onAppointmentClick(appointment)}
                  />
                );
              })}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
