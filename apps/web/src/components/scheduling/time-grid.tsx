"use client";

import { useMemo } from "react";
import { cn } from "@werkstattos/ui";
import {
  appointmentBlockStyle,
  appointmentTone,
  assignLanes,
  currentTimeIndicatorTop,
  dayBounds,
  formatGermanTimeRange,
  gridHeightPx,
  isToday,
  slotLabels,
} from "@/components/scheduling/calendar-utils";
import type { Appointment } from "@/lib/scheduling/types";

export type TimeColumn = {
  id: string;
  label: string;
  /** Read out for the empty slots of this column. */
  slotLabel: string;
  date: Date;
  appointments: Appointment[];
};

type TimeGridProps = {
  columns: TimeColumn[];
  /** Second line in a block, next to the time. */
  detail: (appointment: Appointment) => string | null | undefined;
  onSlotClick: (column: TimeColumn, time: string) => void;
  onAppointmentClick: (appointment: Appointment) => void;
};

/** Hours downwards, lifts or days across. A click on an empty slot opens a new appointment there. */
export function TimeGrid({ columns, detail, onSlotClick, onAppointmentClick }: TimeGridProps) {
  const slots = useMemo(() => slotLabels(), []);
  const template = { gridTemplateColumns: `64px repeat(${columns.length}, minmax(0, 1fr))`, minWidth: 64 + columns.length * 170 };

  return (
    <div className="cal" tabIndex={0} role="region" aria-label="Kalender">
      <div className="cal-grid" style={template}>
        <div className="plan-corner" />
        {columns.map((column) => (
          <div key={column.id} className="plan-day" data-today={(columns.length > 6 && isToday(column.date)) || undefined}>
            {column.label}
          </div>
        ))}

        <div className="cal-hours" aria-hidden>
          {slots.map((slot) => (
            <span key={slot}>{slot.endsWith(":00") ? slot : ""}</span>
          ))}
        </div>

        {columns.map((column) => {
          const { start, end } = dayBounds(column.date);
          const now = isToday(column.date) ? currentTimeIndicatorTop(start) : null;

          return (
            <div key={column.id} className="cal-column" style={{ height: gridHeightPx() }}>
              {slots.map((slot) => (
                <button key={slot} type="button" className="cal-slot" onClick={() => onSlotClick(column, slot)} aria-label={`Termin um ${slot}, ${column.slotLabel}`} />
              ))}
              {now !== null ? <i className="cal-now" style={{ top: `${now}%` }} aria-hidden /> : null}
              {assignLanes(column.appointments).map(({ appointment, lane, lanes }) => {
                const narrow = lanes > 1 && columns.length > 6;
                const place = appointmentBlockStyle(appointment, start, end);
                if (!place) return null;

                return (
                  <button
                    key={appointment.id}
                    type="button"
                    onClick={() => onAppointmentClick(appointment)}
                    data-narrow={narrow || undefined}
                    aria-label={narrow ? `${formatGermanTimeRange(appointment.starts_at, appointment.ends_at)}, ${appointment.title ?? "Termin"}` : undefined}
                    className={cn("cal-block", appointment.status === "storniert" && "line-through")}
                    title={`${formatGermanTimeRange(appointment.starts_at, appointment.ends_at)}, ${appointment.title ?? "Termin"}`}
                    style={{
                      ...place,
                      left: `calc(${(lane / lanes) * 100}% + 3px)`,
                      width: `calc(${100 / lanes}% - 6px)`,
                      background: appointmentTone[appointment.status].background,
                    }}
                  >
                    {narrow ? (
                      formatGermanTimeRange(appointment.starts_at, appointment.ends_at).slice(0, 5)
                    ) : (
                      <>
                        <b>
                          <i style={{ background: appointmentTone[appointment.status].mark }} aria-hidden />
                          {appointment.title ?? "Termin"}
                        </b>
                        <span>
                          {formatGermanTimeRange(appointment.starts_at, appointment.ends_at)}
                          {detail(appointment) ? `, ${detail(appointment)}` : ""}
                        </span>
                      </>
                    )}
                  </button>
                );
              })}
            </div>
          );
        })}
      </div>
    </div>
  );
}
