"use client";

import { useMemo, useState } from "react";
import { Button, Input, useUrlState } from "@werkstattos/ui";
import { AbsenceCalendarOverlay } from "@/components/scheduling/absence-calendar-overlay";
import { AppointmentDetailPanel } from "@/components/scheduling/appointment-detail-panel";
import {
  AppointmentFormDialog,
  type AppointmentFormState,
} from "@/components/scheduling/appointment-form-dialog";
import { CalendarToolbar } from "@/components/scheduling/calendar-toolbar";
import { ResourceTimeGrid } from "@/components/scheduling/resource-time-grid";
import { WeekTimeGrid } from "@/components/scheduling/week-time-grid";
import {
  addDays,
  appointmentTone,
  formatDateInput,
  formatTimeInput,
  startOfWeek,
  toIsoDateTime,
} from "@/components/scheduling/calendar-utils";
import {
  useAppointments,
  useCreateAppointment,
  useCreateWorkshopResource,
  useMarkAppointmentNoShow,
  useWorkshopResources,
} from "@/lib/scheduling/hooks";
import { dayLabel, localTime } from "@/lib/hall/time";
import { useAvailabilities } from "@/lib/team/hooks";
import type { Appointment, AppointmentStatus } from "@/lib/scheduling/types";

type ViewMode = "day" | "week";

const LEGEND: [AppointmentStatus, string][] = [
  ["angefragt", "Angefragt"],
  ["geplant", "Geplant"],
  ["bestaetigt", "Bestätigt"],
  ["erschienen", "Erschienen"],
  ["no_show", "Nicht erschienen"],
];

function createDefaultForm(date: Date): AppointmentFormState {
  const start = new Date(date);
  start.setMinutes(0, 0, 0);
  start.setHours(9);
  const end = new Date(start);
  end.setHours(start.getHours() + 1);

  return {
    title: "",
    date: formatDateInput(date),
    starts_at: formatTimeInput(start),
    ends_at: formatTimeInput(end),
    resource_id: "",
    notes: "",
  };
}

export function AppointmentCalendar() {
  const [view, setView] = useUrlState<ViewMode>("ansicht", "day", ["day", "week"]);
  const [day, setDay] = useUrlState<string>("tag", "");
  const cursorDate = useMemo(() => (/^\d{4}-\d{2}-\d{2}$/.test(day) ? new Date(`${day}T12:00:00`) : new Date()), [day]);
  const setCursorDate = (date: Date) => setDay(formatDateInput(date) === formatDateInput(new Date()) ? "" : formatDateInput(date));
  const [createOpen, setCreateOpen] = useState(false);
  const [selectedAppointment, setSelectedAppointment] = useState<Appointment | null>(null);
  const [resourceName, setResourceName] = useState("");
  const [showResourceForm, setShowResourceForm] = useState(false);
  const [form, setForm] = useState<AppointmentFormState>(() => createDefaultForm(new Date()));

  const weekStart = startOfWeek(cursorDate);
  const weekEnd = addDays(weekStart, 7);
  const filters =
    view === "day"
      ? { from: formatDateInput(cursorDate), to: formatDateInput(addDays(cursorDate, 1)) }
      : { from: formatDateInput(weekStart), to: formatDateInput(weekEnd) };

  const { data: resources = [], isLoading: resourcesLoading } = useWorkshopResources();
  const { data: appointments = [], isLoading: appointmentsLoading } = useAppointments(filters);
  const { data: absences = [] } = useAvailabilities({
    from: filters.from,
    to: filters.to,
    absences_only: true,
  });
  const createResource = useCreateWorkshopResource();
  const createAppointment = useCreateAppointment();
  const markNoShow = useMarkAppointmentNoShow();

  const activeResources = useMemo(
    () => [...resources].sort((left, right) => left.sort - right.sort),
    [resources],
  );

  function openCreateDialog(options?: { resourceId?: string; date?: string; time?: string }) {
    const nextDate = options?.date ?? formatDateInput(cursorDate);
    const base = createDefaultForm(new Date(`${nextDate}T12:00:00`));

    setForm({
      ...base,
      date: nextDate,
      resource_id: options?.resourceId ?? base.resource_id,
      starts_at: options?.time ?? base.starts_at,
      ends_at: options?.time
        ? `${String(Number(options.time.split(":")[0]) + 1).padStart(2, "0")}:${options.time.split(":")[1]}`
        : base.ends_at,
    });
    setCreateOpen(true);
  }

  async function handleCreateResource() {
    if (!resourceName.trim()) {
      return;
    }

    await createResource.mutateAsync({
      name: resourceName.trim(),
      kind: "lift",
      sort: resources.length,
    });
    setResourceName("");
    setShowResourceForm(false);
  }

  async function handleCreateAppointment() {
    if (!form.resource_id || !form.title.trim() || !form.date) {
      return;
    }

    await createAppointment.mutateAsync({
      title: form.title.trim(),
      resource_id: form.resource_id,
      starts_at: toIsoDateTime(form.date, form.starts_at),
      ends_at: toIsoDateTime(form.date, form.ends_at),
      notes: form.notes || null,
      status: "geplant",
    });

    setCreateOpen(false);
    setForm(createDefaultForm(cursorDate));
  }

  async function handleMarkNoShow(id: string) {
    await markNoShow.mutateAsync(id);
    setSelectedAppointment(null);
  }

  const isLoading = resourcesLoading || appointmentsLoading;
  // On a day off the calendar offers the next day that has work.
  const emptyDay = view === "day" && !isLoading && appointments.length === 0;
  const { data: ahead = [] } = useAppointments(
    { from: filters.to, to: formatDateInput(addDays(cursorDate, 15)) },
    emptyDay,
  );
  const nextDay = emptyDay ? ahead.map((entry) => localTime(entry.starts_at).day).sort()[0] : undefined;
  const dayGrid = (
    <ResourceTimeGrid
      date={cursorDate}
      resources={activeResources}
      appointments={appointments}
      onSlotClick={(resourceId, time) => openCreateDialog({ resourceId, time })}
      onAppointmentClick={setSelectedAppointment}
    />
  );

  return (
    <div className="space-y-4">
      <CalendarToolbar
        view={view}
        cursorDate={cursorDate}
        onViewChange={setView}
        onDateChange={setCursorDate}
        onCreateClick={() => openCreateDialog()}
      />

      <AbsenceCalendarOverlay absences={absences} />

      <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3">
        <ul className="hall-legend" aria-label="Farben">
          {LEGEND.map(([status, label]) => (
            <li key={status}>
              <i style={{ background: appointmentTone[status].mark }} aria-hidden />
              {label}
            </li>
          ))}
        </ul>

        <Button variant="ghost" size="sm" onClick={() => setShowResourceForm((current) => !current)}>
          {showResourceForm ? "Schließen" : "Bühne hinzufügen"}
        </Button>
      </div>

      {showResourceForm ? (
        <div className="flex flex-wrap items-end gap-2 rounded-xl bg-white p-4">
          <div className="min-w-[220px] flex-1">
            <label htmlFor="new-bay" className="app-label mb-1.5 block">
              Neue Bühne oder neuer Arbeitsplatz
            </label>
            <Input
              id="new-bay"
              placeholder="Hebebühne 3"
              value={resourceName}
              onChange={(event) => setResourceName(event.target.value)}
            />
          </div>
          <Button
            variant="secondary"
            onClick={handleCreateResource}
            disabled={createResource.isPending || !resourceName.trim()}
          >
            Hinzufügen
          </Button>
        </div>
      ) : null}

      {isLoading ? (
        <div className="app-card flex h-64 items-center justify-center text-sm text-slate-500">
          Kalender wird geladen…
        </div>
      ) : activeResources.length === 0 ? (
        <div className="app-card flex flex-col items-center justify-center gap-4 p-12 text-center">
          <p className="text-sm text-slate-500">
            Legen Sie mindestens eine Bühne an, dann können Sie Termine planen.
          </p>
          <Button onClick={() => setShowResourceForm(true)}>Erste Bühne anlegen</Button>
        </div>
      ) : appointments.length === 0 && view === "day" ? (
        <>
          <div role="status" className="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl bg-white px-4 py-3">
            <p className="font-semibold">An diesem Tag steht nichts im Kalender. Ein Klick auf eine Uhrzeit legt einen Termin an.</p>
            {nextDay ? (
              <Button variant="secondary" onClick={() => setDay(nextDay)}>
                Nächster Tag mit Terminen: {dayLabel(nextDay)}
              </Button>
            ) : null}
          </div>
          {dayGrid}
        </>
      ) : view === "day" ? (
        dayGrid
      ) : (
        <WeekTimeGrid
          cursorDate={cursorDate}
          appointments={appointments}
          onSlotClick={(date, time) => openCreateDialog({ date, time })}
          onAppointmentClick={setSelectedAppointment}
        />
      )}

      <AppointmentFormDialog
        open={createOpen}
        form={form}
        resources={activeResources}
        isPending={createAppointment.isPending}
        onClose={() => setCreateOpen(false)}
        onChange={setForm}
        onSubmit={handleCreateAppointment}
      />

      <AppointmentDetailPanel
        appointment={selectedAppointment}
        isMarkingNoShow={markNoShow.isPending}
        onClose={() => setSelectedAppointment(null)}
        onMarkNoShow={handleMarkNoShow}
      />
    </div>
  );
}
