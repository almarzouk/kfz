import { apiFetch, apiFetchEnvelope } from "@/lib/api";
import type {
  Appointment,
  AppointmentInput,
  CalendarFilters,
  WorkshopResource,
  WorkshopResourceInput,
} from "@/lib/scheduling/types";

export const schedulingKeys = {
  all: ["scheduling"] as const,
  resources: () => [...schedulingKeys.all, "resources"] as const,
  appointments: (filters: CalendarFilters) =>
    [...schedulingKeys.all, "appointments", filters] as const,
  appointment: (id: string) => [...schedulingKeys.all, "appointment", id] as const,
};

function buildCalendarQuery(filters: CalendarFilters): string {
  const params = new URLSearchParams({
    from: filters.from,
    to: filters.to,
  });

  if (filters.resource_id) {
    params.set("resource_id", filters.resource_id);
  }

  return `?${params.toString()}`;
}

export async function fetchWorkshopResources(): Promise<WorkshopResource[]> {
  const envelope = await apiFetchEnvelope<WorkshopResource[]>("/resources");

  return envelope.data;
}

export async function createWorkshopResource(
  input: WorkshopResourceInput,
): Promise<WorkshopResource> {
  const envelope = await apiFetchEnvelope<WorkshopResource>("/resources", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function fetchAppointments(filters: CalendarFilters): Promise<Appointment[]> {
  const envelope = await apiFetchEnvelope<Appointment[]>(
    `/appointments${buildCalendarQuery(filters)}`,
  );

  return envelope.data;
}

export async function createAppointment(input: AppointmentInput): Promise<Appointment> {
  const envelope = await apiFetchEnvelope<Appointment>("/appointments", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function updateAppointment(
  id: string,
  input: Partial<AppointmentInput>,
): Promise<Appointment> {
  const envelope = await apiFetchEnvelope<Appointment>(`/appointments/${id}`, {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function markAppointmentNoShow(id: string): Promise<Appointment> {
  const envelope = await apiFetchEnvelope<Appointment>(`/appointments/${id}/mark-no-show`, {
    method: "POST",
  });

  return envelope.data;
}

export async function linkAppointmentWorkOrder(
  id: string,
  workOrderId: string,
): Promise<Appointment> {
  const envelope = await apiFetchEnvelope<Appointment>(`/appointments/${id}/link-work-order`, {
    method: "POST",
    body: JSON.stringify({ work_order_id: workOrderId }),
  });

  return envelope.data;
}

export async function fetchAppointment(id: string): Promise<Appointment> {
  return apiFetch<Appointment>(`/appointments/${id}`);
}
