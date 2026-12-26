"use client";

import { useMemo } from "react";
import { addDays, formatDateInput, formatGermanDate, startOfWeek } from "@/components/scheduling/calendar-utils";
import { TimeGrid } from "@/components/scheduling/time-grid";
import type { Appointment } from "@/lib/scheduling/types";

type WeekTimeGridProps = {
  cursorDate: Date;
  appointments: Appointment[];
  onSlotClick: (date: string, time: string) => void;
  onAppointmentClick: (appointment: Appointment) => void;
};

export function WeekTimeGrid({ cursorDate, appointments, onSlotClick, onAppointmentClick }: WeekTimeGridProps) {
  const columns = useMemo(() => {
    const monday = startOfWeek(cursorDate);

    return Array.from({ length: 7 }, (_, index) => {
      const date = addDays(monday, index);
      const id = formatDateInput(date);

      return {
        id,
        label: formatGermanDate(date, { weekday: "short", day: "numeric", month: "numeric" }),
        slotLabel: formatGermanDate(date, { weekday: "long", day: "numeric", month: "long" }),
        date,
        appointments: appointments.filter((appointment) => formatDateInput(new Date(appointment.starts_at)) === id),
      };
    });
  }, [appointments, cursorDate]);

  return (
    <TimeGrid
      columns={columns}
      detail={(appointment) => appointment.resource_name}
      onSlotClick={(column, time) => onSlotClick(column.id, time)}
      onAppointmentClick={onAppointmentClick}
    />
  );
}
