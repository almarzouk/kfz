export type TimeEntryKind = "attendance" | "break" | "work";

export type TimeEntrySource = "mobile" | "kiosk" | "manual" | "auto";

export type TimeEntry = {
  id: string;
  employee_id: string;
  employee_name?: string | null;
  kind: TimeEntryKind;
  work_order_id?: string | null;
  work_order_number?: string | null;
  work_order_item_id?: string | null;
  started_at: string;
  ended_at?: string | null;
  duration_seconds: number;
  source: TimeEntrySource;
  adjusted_from_id?: string | null;
  adjusted_by?: string | null;
  adjustment_note?: string | null;
  is_running: boolean;
  created_at?: string | null;
};

export type TimesheetWarning = {
  date: string;
  code: string;
  message: string;
};

export type Timesheet = {
  employee_id: string;
  month: string;
  target_minutes: number;
  totals: {
    attendance: number;
    break: number;
    work: number;
    all: number;
  };
  warnings: TimesheetWarning[];
  entries: TimeEntry[];
};

export type TimeEntryFilters = {
  employee_id?: string;
  from?: string;
  to?: string;
  kind?: TimeEntryKind;
};

export type CorrectTimeEntryInput = {
  started_at: string;
  ended_at?: string | null;
  adjustment_note: string;
};

export const TIME_ENTRY_KIND_LABELS: Record<TimeEntryKind, string> = {
  attendance: "Anwesenheit",
  break: "Pause",
  work: "Auftrag",
};

export function formatDurationMinutes(totalMinutes: number): string {
  const hours = Math.floor(totalMinutes / 60);
  const minutes = totalMinutes % 60;

  if (hours === 0) {
    return `${minutes} min`;
  }

  return `${hours} h ${minutes.toString().padStart(2, "0")} min`;
}

export function formatDurationSeconds(totalSeconds: number): string {
  const hours = Math.floor(totalSeconds / 3600);
  const minutes = Math.floor((totalSeconds % 3600) / 60);
  const seconds = totalSeconds % 60;

  if (hours > 0) {
    return `${hours}:${minutes.toString().padStart(2, "0")}:${seconds.toString().padStart(2, "0")}`;
  }

  return `${minutes}:${seconds.toString().padStart(2, "0")}`;
}
