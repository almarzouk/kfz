import { apiFetch, apiFetchEnvelope } from "@/lib/api";
import type {
  Availability,
  AvailabilityFilters,
  AvailabilityInput,
  EmployeeInput,
  EmployeeProfile,
  EmployeeQualification,
  QualificationInput,
} from "@/lib/team/types";

export const teamKeys = {
  all: ["team"] as const,
  employees: () => [...teamKeys.all, "employees"] as const,
  employeeList: (q?: string) => [...teamKeys.employees(), "list", q ?? ""] as const,
  employeeDetail: (id: string) => [...teamKeys.employees(), "detail", id] as const,
  availabilities: (filters: AvailabilityFilters) =>
    [...teamKeys.all, "availabilities", filters] as const,
};

function buildAvailabilityQuery(filters: AvailabilityFilters): string {
  const params = new URLSearchParams();
  params.set("from", filters.from);
  params.set("to", filters.to);

  if (filters.employee_id) {
    params.set("employee_id", filters.employee_id);
  }

  if (filters.absences_only) {
    params.set("absences_only", "1");
  }

  return `?${params.toString()}`;
}

export async function fetchEmployees(q?: string): Promise<EmployeeProfile[]> {
  const params = q ? `?q=${encodeURIComponent(q)}` : "";

  return apiFetch<EmployeeProfile[]>(`/employees${params}`);
}

export async function fetchEmployee(id: string): Promise<EmployeeProfile> {
  return apiFetch<EmployeeProfile>(`/employees/${id}`);
}

export async function createEmployee(input: EmployeeInput): Promise<EmployeeProfile> {
  const envelope = await apiFetchEnvelope<EmployeeProfile>("/employees", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function updateEmployee(
  id: string,
  input: Partial<EmployeeInput>,
): Promise<EmployeeProfile> {
  const envelope = await apiFetchEnvelope<EmployeeProfile>(`/employees/${id}`, {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function setEmployeePin(id: string, pin: string): Promise<EmployeeProfile> {
  const envelope = await apiFetchEnvelope<EmployeeProfile>(`/employees/${id}/pin`, {
    method: "POST",
    body: JSON.stringify({ pin }),
  });

  return envelope.data;
}

export function employeeBadgePdfUrl(id: string): string {
  return `/api/v1/employees/${id}/badge.pdf`;
}

export async function createQualification(
  employeeId: string,
  input: QualificationInput,
): Promise<EmployeeQualification> {
  const envelope = await apiFetchEnvelope<EmployeeQualification>(
    `/employees/${employeeId}/qualifications`,
    {
      method: "POST",
      body: JSON.stringify(input),
    },
  );

  return envelope.data;
}

export async function deleteQualification(
  employeeId: string,
  qualificationId: string,
): Promise<void> {
  await apiFetch(`/employees/${employeeId}/qualifications/${qualificationId}`, {
    method: "DELETE",
  });
}

export async function fetchAvailabilities(
  filters: AvailabilityFilters,
): Promise<Availability[]> {
  return apiFetch<Availability[]>(`/availabilities${buildAvailabilityQuery(filters)}`);
}

export async function createAvailability(input: AvailabilityInput): Promise<Availability> {
  const envelope = await apiFetchEnvelope<Availability>("/availabilities", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function approveAvailability(id: string): Promise<Availability> {
  const envelope = await apiFetchEnvelope<Availability>(`/availabilities/${id}/approve`, {
    method: "POST",
  });

  return envelope.data;
}
