import { apiFetch, apiFetchEnvelope } from "@/lib/api";
import type {
  CorrectTimeEntryInput,
  TimeEntry,
  TimeEntryFilters,
  Timesheet,
} from "@/lib/time/types";

export const timeKeys = {
  all: ["time"] as const,
  running: () => [...timeKeys.all, "running"] as const,
  entries: (filters: TimeEntryFilters) => [...timeKeys.all, "entries", filters] as const,
  timesheet: (employeeId: string, month: string) =>
    [...timeKeys.all, "timesheet", employeeId, month] as const,
};

function buildQuery(params: Record<string, string | undefined>): string {
  const search = new URLSearchParams();

  for (const [key, value] of Object.entries(params)) {
    if (value) {
      search.set(key, value);
    }
  }

  const query = search.toString();

  return query ? `?${query}` : "";
}

export async function fetchRunningTimer(): Promise<TimeEntry | null> {
  const envelope = await apiFetchEnvelope<TimeEntry | null>("/time-entries/running");

  return envelope.data;
}

export async function fetchTimeEntries(filters: TimeEntryFilters = {}): Promise<TimeEntry[]> {
  return apiFetch<TimeEntry[]>(
    `/time-entries${buildQuery({
      employee_id: filters.employee_id,
      from: filters.from,
      to: filters.to,
      kind: filters.kind,
    })}`,
  );
}

export async function fetchTimesheet(employeeId: string, month: string): Promise<Timesheet> {
  return apiFetch<Timesheet>(
    `/time-entries/timesheet${buildQuery({ employee_id: employeeId, month })}`,
  );
}

export async function clockIn(): Promise<TimeEntry> {
  const envelope = await apiFetchEnvelope<TimeEntry>("/time-entries/clock-in", {
    method: "POST",
  });

  return envelope.data;
}

export async function clockOut(): Promise<TimeEntry> {
  const envelope = await apiFetchEnvelope<TimeEntry>("/time-entries/clock-out", {
    method: "POST",
  });

  return envelope.data;
}

export async function startWorkTimer(workOrderId: string): Promise<TimeEntry> {
  const envelope = await apiFetchEnvelope<TimeEntry>("/time-entries/work/start", {
    method: "POST",
    body: JSON.stringify({ work_order_id: workOrderId }),
  });

  return envelope.data;
}

export async function stopWorkTimer(): Promise<TimeEntry | null> {
  const envelope = await apiFetchEnvelope<TimeEntry | null>("/time-entries/work/stop", {
    method: "POST",
  });

  return envelope.data;
}

export async function correctTimeEntry(
  id: string,
  input: CorrectTimeEntryInput,
): Promise<TimeEntry> {
  const envelope = await apiFetchEnvelope<TimeEntry>(`/time-entries/${id}/correct`, {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export function timesheetExportUrl(employeeId: string, month: string): string {
  const params = new URLSearchParams({
    employee_id: employeeId,
    month,
  });

  return `/api/v1/time-entries/export.csv?${params.toString()}`;
}
