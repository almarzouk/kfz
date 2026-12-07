"use client";

import { useMemo } from "react";
import {
  RESOURCE_COLUMN_MIN_WIDTH,
  SLOT_HEIGHT_PX,
  addDays,
  appointmentBlockStyle,
  appointmentEventStyles,
  dayBounds,
  formatDateInput,
  formatGermanDate,
  formatGermanTimeRange,
  gridHeightPx,
  isToday,
  slotLabels,
  startOfWeek,
} from "@/components/scheduling/calendar-utils";
import type { Appointment } from "@/lib/scheduling/types";

type WeekTimeGridProps = {
  cursorDate: Date;
  appointments: Appointment[];
  onSlotClick: (date: string, time: string) => void;
  onAppointmentClick: (appointment: Appointment) => void;
};

export function WeekTimeGrid({
  cursorDate,
  appointments,
  onSlotClick,
  onAppointmentClick,
}: WeekTimeGridProps) {
  const slots = useMemo(() => slotLabels(), []);
  const weekStart = useMemo(() => startOfWeek(cursorDate), [cursorDate]);
  const days = useMemo(() => Array.from({ length: 7 }, (_, index) => addDays(weekStart, index)), [weekStart]);
  const gridHeight = gridHeightPx();

  const appointmentsByDay = useMemo(() => {
    const grouped = new Map<string, Appointment[]>();

    for (const day of days) {
      grouped.set(formatDateInput(day), []);
    }

    for (const appointment of appointments) {
      const dayKey = appointment.starts_at.slice(0, 10);
      grouped.get(dayKey)?.push(appointment);
    }

    return grouped;
  }, [appointments, days]);

  return (
    <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
      <div
        className="grid min-w-max border-b border-slate-200 bg-slate-50/90"
        style={{
          gridTemplateColumns: `72px repeat(7, minmax(${RESOURCE_COLUMN_MIN_WIDTH}px, 1fr))`,
        }}
      >
        <div className="px-3 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Zeit</div>
        {days.map((day) => {
          const today = isToday(day);

          return (
            <div
              key={formatDateInput(day)}
              className={`border-l border-slate-200 px-3 py-3 ${today ? "bg-brand-50/60" : ""}`}
            >
              <p className="text-xs font-semibold uppercase tracking-wide text-slate-400">
                {formatGermanDate(day, { weekday: "short" })}
              </p>
              <p className={`text-sm font-semibold ${today ? "text-brand-700" : "text-slate-800"}`}>
                {formatGermanDate(day, { day: "2-digit", month: "2-digit" })}
              </p>
            </div>
          );
        })}
      </div>

      <div
        className="grid min-w-max"
        style={{
          gridTemplateColumns: `72px repeat(7, minmax(${RESOURCE_COLUMN_MIN_WIDTH}px, 1fr))`,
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

        {days.map((day) => {
          const dayKey = formatDateInput(day);
          const { start: dayStart, end: dayEnd } = dayBounds(day);
          const dayAppointments = appointmentsByDay.get(dayKey) ?? [];

          return (
            <div
              key={dayKey}
              className={`relative border-l border-slate-100 ${isToday(day) ? "bg-brand-50/20" : "bg-white"}`}
            >
              <div className="relative" style={{ height: gridHeight }}>
                {slots.map((slot, index) => (
                  <button
                    key={`${dayKey}-${slot}`}
                    type="button"
                    className="absolute left-0 right-0 border-b border-slate-50 transition hover:bg-brand-50/50"
                    style={{
                      top: `${(index / slots.length) * 100}%`,
                      height: `${(1 / slots.length) * 100}%`,
                    }}
                    onClick={() => onSlotClick(dayKey, slot)}
                    aria-label={`Termin am ${dayKey} um ${slot}`}
                  />
                ))}

                {dayAppointments.map((appointment) => {
                  const style = appointmentBlockStyle(appointment, dayStart, dayEnd);

                  if (!style) {
                    return null;
                  }

                  const palette = appointmentEventStyles[appointment.status];

                  return (
                    <button
                      key={appointment.id}
                      type="button"
                      onClick={() => onAppointmentClick(appointment)}
                      className={`absolute inset-x-1.5 overflow-hidden rounded-lg border px-2 py-1 text-left transition hover:brightness-[0.98] ${palette.container}`}
                      style={style}
                    >
                      <span className={`absolute inset-y-1 left-0 w-1 rounded-full ${palette.accent}`} />
                      <p className="truncate pl-2 text-[11px] font-semibold">{appointment.title ?? "Termin"}</p>
                      <p className="truncate pl-2 text-[10px] opacity-75">
                        {formatGermanTimeRange(appointment.starts_at, appointment.ends_at)}
                      </p>
                      {appointment.resource_name ? (
                        <p className="truncate pl-2 text-[10px] opacity-70">{appointment.resource_name}</p>
                      ) : null}
                    </button>
                  );
                })}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
