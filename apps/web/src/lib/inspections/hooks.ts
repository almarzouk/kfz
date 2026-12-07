"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  completeInspectionReport,
  createInspectionReport,
  fetchInspectionReport,
  inspectionKeys,
  updateInspectionReport,
} from "@/lib/inspections/api";
import type { InspectionReportInput, InspectionReportPatch } from "@/lib/inspections/types";

export function useInspectionReport(id?: string) {
  return useQuery({
    queryKey: inspectionKeys.detail(id ?? ""),
    queryFn: () => fetchInspectionReport(id ?? ""),
    enabled: Boolean(id),
  });
}

export function useCreateInspectionReport() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: InspectionReportInput) => createInspectionReport(input),
    onSuccess: (report) => {
      queryClient.setQueryData(inspectionKeys.detail(report.id), report);
    },
  });
}

export function useUpdateInspectionReport(id: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: InspectionReportPatch) => updateInspectionReport(id, input),
    onSuccess: (report) => {
      queryClient.setQueryData(inspectionKeys.detail(report.id), report);
    },
  });
}

export function useCompleteInspectionReport(id: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () => completeInspectionReport(id),
    onSuccess: (report) => {
      queryClient.setQueryData(inspectionKeys.detail(report.id), report);
      queryClient.invalidateQueries({ queryKey: inspectionKeys.all });
    },
  });
}
