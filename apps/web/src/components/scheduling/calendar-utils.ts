import type { CSSProperties } from "react";
import {
  HOUR_END,
  HOUR_START,
  SLOT_MINUTES,
  type Appointment,
  type AppointmentStatus,
} from "@/lib/scheduling/types";

export const SLOT_HEIGHT_PX = 44;
export const RESOURCE_COLUMN_MIN_WIDTH = 160;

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

  return `${time(start)} – ${time(end)}`;
}

export const appointmentEventStyles: Record<
  AppointmentStatus,
  { container: string; accent: string }
> = {
  angefragt: {
    container: "border-amber-200 bg-amber-50 text-amber-950",
    accent: "bg-amber-400",
  },
  geplant: {
    container: "border-sky-200 bg-sky-50 text-sky-950",
    accent: "bg-sky-400",
  },
  bestaetigt: {
    container: "border-brand-200 bg-brand-50 text-brand-950",
    accent: "bg-brand-500",
  },
  erschienen: {
    container: "border-emerald-200 bg-emerald-50 text-emerald-950",
    accent: "bg-emerald-500",
  },
  no_show: {
    container: "border-rose-200 bg-rose-50 text-rose-950 opacity-80",
    accent: "bg-rose-500",
  },
  storniert: {
    container: "border-slate-200 bg-slate-100 text-slate-500 line-through opacity-70",
    accent: "bg-slate-400",
  },
};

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
