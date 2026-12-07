import { apiFetch, apiFetchEnvelope } from "@/lib/api";
import type {
  InspectionReport,
  InspectionReportInput,
  InspectionReportPatch,
} from "@/lib/inspections/types";

export const inspectionKeys = {
  all: ["inspections"] as const,
  detail: (id: string) => [...inspectionKeys.all, id] as const,
};

export async function createInspectionReport(
  input: InspectionReportInput,
): Promise<InspectionReport> {
  const envelope = await apiFetchEnvelope<InspectionReport>("/inspection-reports", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function fetchInspectionReport(id: string): Promise<InspectionReport> {
  return apiFetch<InspectionReport>(`/inspection-reports/${id}`);
}

export async function updateInspectionReport(
  id: string,
  input: InspectionReportPatch,
): Promise<InspectionReport> {
  const envelope = await apiFetchEnvelope<InspectionReport>(`/inspection-reports/${id}`, {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function completeInspectionReport(id: string): Promise<InspectionReport> {
  const envelope = await apiFetchEnvelope<InspectionReport>(`/inspection-reports/${id}/complete`, {
    method: "POST",
  });

  return envelope.data;
}

export function inspectionPdfUrl(id: string): string {
  return `/api/v1/inspection-reports/${id}/pdf`;
}

export async function openInspectionPdf(id: string): Promise<void> {
  const response = await fetch(inspectionPdfUrl(id), {
    credentials: "include",
    headers: { Accept: "application/pdf" },
  });

  if (!response.ok) {
    throw new Error("PDF konnte nicht geladen werden.");
  }

  const blob = await response.blob();
  const objectUrl = URL.createObjectURL(blob);
  window.open(objectUrl, "_blank", "noopener,noreferrer");
  window.setTimeout(() => URL.revokeObjectURL(objectUrl), 60_000);
}
