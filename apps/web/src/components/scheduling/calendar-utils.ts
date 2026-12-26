import type { CSSProperties } from "react";
import {
  HOUR_END,
  HOUR_START,
  SLOT_MINUTES,
  type Appointment,
  type AppointmentStatus,
} from "@/lib/scheduling/types";

export const SLOT_HEIGHT_PX = 36;

export function startOfWeek(date: Date): Date {
  const copy = new Date(date);
  const day = copy.getDay();
  const diff = day === 0 ? -6 : 1 - day;
  copy.setDate(copy.getDate() + diff);
  copy.setHours(0, 0, 0, 0);

  return copy;
}

export function addDays(date: Date, days: number): Date {
  const copy = new Date(date);
  copy.setDate(copy.getDate() + days);

  return copy;
}

export function formatDateInput(date: Date): string {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
}

export function formatTimeInput(date: Date): string {
  return date.toTimeString().slice(0, 5);
}

export function toIsoDateTime(date: string, time: string): string {
  return new Date(`${date}T${time}:00`).toISOString();
}

export function slotLabels(): string[] {
  const labels: string[] = [];

  for (let hour = HOUR_START; hour < HOUR_END; hour++) {
    for (let minute = 0; minute < 60; minute += SLOT_MINUTES) {
      labels.push(`${String(hour).padStart(2, "0")}:${String(minute).padStart(2, "0")}`);
    }
  }

  return labels;
}

export function dayBounds(date: Date): { start: Date; end: Date } {
  const start = new Date(date);
  start.setHours(HOUR_START, 0, 0, 0);
  const end = new Date(date);
  end.setHours(HOUR_END, 0, 0, 0);

  return { start, end };
}

export function minutesFromDayStart(date: Date, dayStart: Date): number {
  return (date.getTime() - dayStart.getTime()) / 60000;
}

export function appointmentBlockStyle(
  appointment: Appointment,
  dayStart: Date,
  dayEnd: Date,
): CSSProperties | null {
  const start = new Date(appointment.starts_at);
  const end = new Date(appointment.ends_at);

  if (end <= dayStart || start >= dayEnd) {
    return null;
  }

  const totalMinutes = (HOUR_END - HOUR_START) * 60;
  const startMinutes = Math.max(0, minutesFromDayStart(start, dayStart));
  const endMinutes = Math.min(totalMinutes, minutesFromDayStart(end, dayStart));
  const top = (startMinutes / totalMinutes) * 100;
  const height = Math.max(6, ((endMinutes - startMinutes) / totalMinutes) * 100);

  return {
    top: `${top}%`,
    height: `${height}%`,
  };
}

export function formatGermanDate(date: Date, options?: Intl.DateTimeFormatOptions): string {
  return date.toLocaleDateString("de-DE", options);
}

export function formatGermanTimeRange(startsAt: string, endsAt: string): string {
  const start = new Date(startsAt);
  const end = new Date(endsAt);
  const time = (value: Date) =>
    value.toLocaleTimeString("de-DE", { hour: "2-digit", minute: "2-digit" });

  return `${time(start)} bis ${time(end)}`;
}

/** Fill and marker of an appointment; the text on it is always ink. */
export const appointmentTone: Record<AppointmentStatus, { background: string; mark: string }> = {
  angefragt: { background: "#fdeeb8", mark: "#f2b600" },
  geplant: { background: "#d6e7f3", mark: "#2f7cb0" },
  bestaetigt: { background: "#ffdcc7", mark: "#ff5f0a" },
  erschienen: { background: "#cdeadb", mark: "#1f8f5f" },
  no_show: { background: "#f8d3cf", mark: "#c0281d" },
  storniert: { background: "#dfe4e2", mark: "#66706c" },
};

type Laned = { appointment: Appointment; lane: number; lanes: number };

/** Appointments that overlap share the width of their column. */
export function assignLanes(appointments: Appointment[]): Laned[] {
  const sorted = [...appointments].sort((a, b) => a.starts_at.localeCompare(b.starts_at));
  const result: Laned[] = [];
  let group: Laned[] = [];
  let ends: string[] = [];

  const close = () => {
    for (const entry of group) entry.lanes = ends.length;
    result.push(...group);
    group = [];
    ends = [];
  };

  for (const appointment of sorted) {
    if (group.length && ends.every((end) => end <= appointment.starts_at)) close();
    const free = ends.findIndex((end) => end <= appointment.starts_at);
    const lane = free === -1 ? ends.length : free;
    ends[lane] = appointment.ends_at;
    group.push({ appointment, lane, lanes: 1 });
  }
  close();

  return result;
}

export function gridHeightPx(): number {
  return slotLabels().length * SLOT_HEIGHT_PX;
}

export function isSameDay(a: Date, b: Date): boolean {
  return formatDateInput(a) === formatDateInput(b);
}

export function isToday(date: Date): boolean {
  return isSameDay(date, new Date());
}

export function currentTimeIndicatorTop(dayStart: Date): number | null {
  const now = new Date();
  const dayEnd = new Date(dayStart);
  dayEnd.setHours(HOUR_END, 0, 0, 0);

  if (now < dayStart || now >= dayEnd) {
    return null;
  }

  const totalMinutes = (HOUR_END - HOUR_START) * 60;
  const elapsed = minutesFromDayStart(now, dayStart);

  return (elapsed / totalMinutes) * 100;
}
