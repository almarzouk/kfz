"use client";

import { useState } from "react";
import {
  DndContext,
  DragOverlay,
  KeyboardSensor,
  PointerSensor,
  useDraggable,
  useDroppable,
  useSensor,
  useSensors,
  type DragEndEvent,
} from "@dnd-kit/core";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Alert, LiftBay } from "@werkstattos/ui";
import { ApiClientError, apiFetch } from "@/lib/api";
import { PLACES, type HallBay } from "@/lib/hall/model";
import type { DayJob } from "@/lib/hall/hooks";
import { CLOSING, OPENING, clock, dayLabel, instantOf, localTime, weekday } from "@/lib/hall/time";

type PlantafelGridProps = {
  bays: HallBay[];
  jobs: DayJob[];
  days: string[];
};

const busyMinutes = (jobs: DayJob[]) =>
  jobs.reduce((sum, job) => sum + Math.max(0, Math.min(CLOSING, job.end) - Math.max(OPENING, job.start)), 0);

function Ticket({ job, lifted }: { job: DayJob; lifted?: boolean }) {
  return (
    <span className="plan-ticket" data-lifted={lifted || undefined}>
      <span className="plan-ticket-top">
        <i style={{ background: PLACES[job.place].color }} aria-hidden />
        <b>{clock(job.start)}</b>
        <span>{job.plate ?? job.customer}</span>
      </span>
      <span className="plan-ticket-title">{job.title}</span>
    </span>
  );
}

function DraggableTicket({ job }: { job: DayJob }) {
  const { attributes, listeners, setNodeRef, isDragging } = useDraggable({ id: job.id, data: { job } });

  return (
    <div
      ref={setNodeRef}
      data-testid={`plantafel-appointment-${job.id}`}
      data-dragging={isDragging || undefined}
      className="plan-handle"
      title={`${clock(job.start)} bis ${clock(job.end)}, ${job.title}${job.customer ? `, ${job.customer}` : ""}`}
      {...listeners}
      {...attributes}
    >
      <Ticket job={job} />
    </div>
  );
}

function Cell({ bay, day, jobs }: { bay: HallBay; day: string; jobs: DayJob[] }) {
  const { setNodeRef, isOver } = useDroppable({ id: `${bay.id}:${day}`, data: { bay: bay.id, day } });

  return (
    <div
      ref={setNodeRef}
      data-testid={`plantafel-cell-${bay.id}-${day}`}
      data-over={isOver || undefined}
      data-weekend={weekday(day) % 6 === 0 || undefined}
      className="plan-cell"
    >
      {jobs.map((job) => (
        <DraggableTicket key={job.id} job={job} />
      ))}
    </div>
  );
}

export function PlantafelGrid({ bays, jobs, days }: PlantafelGridProps) {
  const queryClient = useQueryClient();
  const [active, setActive] = useState<DayJob | null>(null);
  const [error, setError] = useState<string | null>(null);
  const today = localTime(new Date()).day;
  const sensors = useSensors(
    useSensor(PointerSensor, { activationConstraint: { distance: 6 } }),
    useSensor(KeyboardSensor),
  );

  const reschedule = useMutation({
    mutationFn: async (move: { id: string; resource_id: string; starts_at: string; ends_at: string }) => {
      const { id, ...body } = move;

      return apiFetch(`/appointments/${id}`, { method: "PATCH", body: JSON.stringify(body) });
    },
    onSuccess: async () => {
      setError(null);
      await queryClient.invalidateQueries({ queryKey: ["hall"] });
    },
    onError: (failure: unknown) =>
      setError(failure instanceof ApiClientError ? failure.message : "Termin konnte nicht verschoben werden."),
  });

  function handleDragEnd(event: DragEndEvent) {
    setActive(null);
    const job = event.active.data.current?.job as DayJob | undefined;
    const target = event.over?.data.current as { bay: string; day: string } | undefined;
    if (!job || !target || (job.bay === target.bay && job.day === target.day)) return;

    const start = instantOf(target.day, job.start);
    reschedule.mutate({
      id: job.id,
      resource_id: target.bay,
      starts_at: start.toISOString(),
      ends_at: new Date(start.getTime() + (job.end - job.start) * 60_000).toISOString(),
    });
  }

  const open = days.filter((day) => weekday(day) % 6 !== 0).length * (CLOSING - OPENING);

  return (
    <div className="space-y-3">
      {error ? <Alert variant="destructive">{error}</Alert> : null}

      <DndContext
        sensors={sensors}
        accessibility={{
          screenReaderInstructions: {
            draggable: "Mit der Leertaste aufnehmen, mit den Pfeiltasten verschieben, mit der Leertaste ablegen, mit Escape abbrechen.",
          },
        }}
        onDragStart={(event) => setActive((event.active.data.current?.job as DayJob) ?? null)}
        onDragCancel={() => setActive(null)}
        onDragEnd={handleDragEnd}
      >
        {/* The board scrolls sideways on small screens, so it takes the keyboard focus. */}
        <div className="plan" tabIndex={0} role="region" aria-label="Wochenplan der Bühnen">
          <div className="plan-grid" style={{ gridTemplateColumns: `var(--bay) repeat(${days.length}, minmax(0, 1fr))` }}>
            <span className="plan-corner" />
            {days.map((day) => (
              <div key={day} className="plan-day" data-today={day === today || undefined}>
                {dayLabel(day, "short")}
                {day === today ? <span>heute</span> : null}
              </div>
            ))}

            {bays.map((bay, i) => {
              const own = jobs.filter((job) => job.bay === bay.id && days.includes(job.day)).sort((a, b) => a.start - b.start);
              const load = open ? Math.round((busyMinutes(own) / open) * 100) : 0;

              return (
                <div key={bay.id} className="contents">
                  <div className="plan-bay">
                    <LiftBay number={i + 1} car={null} lamp="#aab3b0" lift={own.length ? 0.5 : 0} inside={0} />
                    <b>{bay.name}</b>
                    <span className="plan-load" aria-hidden>
                      <i style={{ width: `${Math.min(100, load)}%` }} />
                    </span>
                    <small>{load} % belegt</small>
                  </div>
                  {days.map((day) => (
                    <Cell key={day} bay={bay} day={day} jobs={own.filter((job) => job.day === day)} />
                  ))}
                </div>
              );
            })}
          </div>
        </div>

        <DragOverlay dropAnimation={null}>{active ? <Ticket job={active} lifted /> : null}</DragOverlay>
      </DndContext>
    </div>
  );
}
