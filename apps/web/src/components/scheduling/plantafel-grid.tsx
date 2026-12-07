"use client";

import { Fragment, useMemo, useState } from "react";
import {
  DndContext,
  DragOverlay,
  PointerSensor,
  useDraggable,
  useDroppable,
  useSensor,
  useSensors,
  type DragEndEvent,
  type DragStartEvent,
} from "@dnd-kit/core";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { ApiClientError, apiFetch } from "@/lib/api";

type Resource = { id: string; name: string };

type Appointment = {
  id: string;
  title: string | null;
  resource_id: string | null;
  starts_at: string;
  ends_at: string;
  customer_display_name?: string | null;
  vehicle_plate?: string | null;
};

type PlantafelGridProps = {
  resources: Resource[];
  appointments: Appointment[];
  rangeFrom: Date;
  dayCount?: number;
};

function dayKey(date: Date): string {
  return date.toISOString().slice(0, 10);
}

function addDays(date: Date, days: number): Date {
  const next = new Date(date);
  next.setDate(next.getDate() + days);
  return next;
}

function AppointmentChip({ appointment }: { appointment: Appointment }) {
  const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({
    id: appointment.id,
    data: { appointment },
  });

  const style = transform
    ? { transform: `translate3d(${transform.x}px, ${transform.y}px, 0)` }
    : undefined;

  const start = new Date(appointment.starts_at);

  return (
    <div
      ref={setNodeRef}
      style={style}
      data-testid={`plantafel-appointment-${appointment.id}`}
      className={`rounded-md border border-brand-200 bg-brand-50 px-2 py-1 text-xs ${
        isDragging ? "opacity-40" : "cursor-grab active:cursor-grabbing"
      }`}
      {...listeners}
      {...attributes}
    >
      <p className="font-medium text-brand-900">{appointment.title ?? appointment.customer_display_name ?? "Termin"}</p>
      <p className="text-brand-700">
        {start.toLocaleTimeString("de-DE", { hour: "2-digit", minute: "2-digit" })}
        {appointment.vehicle_plate ? ` · ${appointment.vehicle_plate}` : ""}
      </p>
    </div>
  );
}

function GridCell({
  resourceId,
  day,
  appointments,
}: {
  resourceId: string;
  day: Date;
  appointments: Appointment[];
}) {
  const dropId = `${resourceId}:${dayKey(day)}`;
  const { setNodeRef, isOver } = useDroppable({ id: dropId, data: { resourceId, day } });

  const cellAppointments = appointments.filter(
    (appointment) =>
      appointment.resource_id === resourceId && appointment.starts_at.slice(0, 10) === dayKey(day),
  );

  return (
    <div
      ref={setNodeRef}
      data-testid={`plantafel-cell-${resourceId}-${dayKey(day)}`}
      className={`min-h-20 border border-slate-100 p-1 ${isOver ? "bg-brand-50/80" : "bg-white"}`}
    >
      <div className="space-y-1">
        {cellAppointments.map((appointment) => (
          <AppointmentChip key={appointment.id} appointment={appointment} />
        ))}
      </div>
    </div>
  );
}

export function PlantafelGrid({
  resources = [],
  appointments = [],
  rangeFrom,
  dayCount = 7,
}: PlantafelGridProps) {
  const queryClient = useQueryClient();
  const [activeId, setActiveId] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 6 } }));

  const days = useMemo(
    () => Array.from({ length: dayCount }, (_, index) => addDays(rangeFrom, index)),
    [dayCount, rangeFrom],
  );

  const activeAppointment = appointments.find((appointment) => appointment.id === activeId) ?? null;

  const reschedule = useMutation({
    mutationFn: async (payload: {
      id: string;
      resource_id: string;
      starts_at: string;
      ends_at: string;
    }) =>
      apiFetch(`/appointments/${payload.id}`, {
        method: "PATCH",
        body: JSON.stringify({
          resource_id: payload.resource_id,
          starts_at: payload.starts_at,
          ends_at: payload.ends_at,
        }),
      }),
    onSuccess: async () => {
      setError(null);
      await queryClient.invalidateQueries({ queryKey: ["plantafel"] });
    },
    onError: (mutationError: unknown) => {
      if (mutationError instanceof ApiClientError) {
        setError(mutationError.message);
        return;
      }

      setError("Termin konnte nicht verschoben werden.");
    },
  });

  function handleDragEnd(event: DragEndEvent) {
    setActiveId(null);

    const appointment = event.active.data.current?.appointment as Appointment | undefined;
    const drop = event.over?.data.current as { resourceId?: string; day?: Date } | undefined;

    if (!appointment || !drop?.resourceId || !drop.day) {
      return;
    }

    const originalStart = new Date(appointment.starts_at);
    const originalEnd = new Date(appointment.ends_at);
    const durationMs = originalEnd.getTime() - originalStart.getTime();

    const nextStart = new Date(drop.day);
    nextStart.setHours(originalStart.getHours(), originalStart.getMinutes(), 0, 0);
    const nextEnd = new Date(nextStart.getTime() + durationMs);

    if (
      appointment.resource_id === drop.resourceId &&
      appointment.starts_at.slice(0, 10) === dayKey(drop.day)
    ) {
      return;
    }

    reschedule.mutate({
      id: appointment.id,
      resource_id: drop.resourceId,
      starts_at: nextStart.toISOString(),
      ends_at: nextEnd.toISOString(),
    });
  }

  const now = new Date();
  const showNowLine = days.some((day) => dayKey(day) === dayKey(now));

  return (
    <div className="space-y-3">
      {error ? (
        <p className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>
      ) : null}

      <DndContext
        sensors={sensors}
        onDragStart={(event: DragStartEvent) => setActiveId(String(event.active.id))}
        onDragEnd={handleDragEnd}
      >
        <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
          <div
            className="grid min-w-[960px]"
            style={{ gridTemplateColumns: `160px repeat(${dayCount}, minmax(120px, 1fr))` }}
          >
            <div className="border-b border-slate-200 bg-slate-50 p-2 text-xs font-semibold uppercase text-slate-500">
              Ressource
            </div>
            {days.map((day) => (
              <div
                key={dayKey(day)}
                className="border-b border-l border-slate-200 bg-slate-50 p-2 text-center text-xs font-semibold text-slate-600"
              >
                {day.toLocaleDateString("de-DE", { weekday: "short", day: "2-digit", month: "2-digit" })}
              </div>
            ))}

            {resources.map((resource) => (
              <Fragment key={resource.id}>
                <div className="border-b border-slate-200 bg-slate-50/60 p-3 text-sm font-medium text-slate-900">
                  {resource.name}
                </div>
                {days.map((day) => (
                  <GridCell
                    key={`${resource.id}-${dayKey(day)}`}
                    resourceId={resource.id}
                    day={day}
                    appointments={appointments}
                  />
                ))}
              </Fragment>
            ))}
          </div>

          {showNowLine ? (
            <p className="border-t border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
              Jetzt: {now.toLocaleTimeString("de-DE", { hour: "2-digit", minute: "2-digit" })}
            </p>
          ) : null}
        </div>

        <DragOverlay>
          {activeAppointment ? (
            <div className="rounded-md border border-brand-300 bg-brand-100 px-2 py-1 text-xs">
              {activeAppointment.title ?? activeAppointment.customer_display_name ?? "Termin"}
            </div>
          ) : null}
        </DragOverlay>
      </DndContext>
    </div>
  );
}
