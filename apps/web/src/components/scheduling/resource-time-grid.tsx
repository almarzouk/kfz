"use client";

import { useMemo } from "react";
import { TimeGrid } from "@/components/scheduling/time-grid";
import type { Appointment, WorkshopResource } from "@/lib/scheduling/types";

type ResourceTimeGridProps = {
  date: Date;
  resources: WorkshopResource[];
  appointments: Appointment[];
  onSlotClick: (resourceId: string, time: string) => void;
  onAppointmentClick: (appointment: Appointment) => void;
};

export function ResourceTimeGrid({ date, resources, appointments, onSlotClick, onAppointmentClick }: ResourceTimeGridProps) {
  const columns = useMemo(
    () =>
      resources.map((resource) => ({
        id: resource.id,
        label: resource.name,
        slotLabel: resource.name,
        date,
        appointments: appointments.filter((appointment) => appointment.resource_id === resource.id),
      })),
    [appointments, date, resources],
  );

  return (
    <TimeGrid
      columns={columns}
      detail={(appointment) => appointment.vehicle_plate ?? appointment.customer_display_name}
      onSlotClick={(column, time) => onSlotClick(column.id, time)}
      onAppointmentClick={onAppointmentClick}
    />
  );
}
