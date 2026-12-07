"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { authKeys } from "@/lib/auth/api";
import {
  clockIn,
  clockOut,
  correctTimeEntry,
  fetchRunningTimer,
  fetchTimeEntries,
  fetchTimesheet,
  startWorkTimer,
  stopWorkTimer,
  timeKeys,
} from "@/lib/time/api";
import type { CorrectTimeEntryInput, TimeEntryFilters } from "@/lib/time/types";

function invalidateTimeQueries(queryClient: ReturnType<typeof useQueryClient>) {
  queryClient.invalidateQueries({ queryKey: timeKeys.all });
  queryClient.invalidateQueries({ queryKey: authKeys.me });
}

export function useRunningTimer(options?: { refetchInterval?: number }) {
  return useQuery({
    queryKey: timeKeys.running(),
    queryFn: fetchRunningTimer,
    refetchInterval: options?.refetchInterval ?? 30_000,
  });
}

export function useTimeEntries(filters: TimeEntryFilters = {}) {
  return useQuery({
    queryKey: timeKeys.entries(filters),
    queryFn: () => fetchTimeEntries(filters),
  });
}

export function useTimesheet(employeeId: string, month: string) {
  return useQuery({
    queryKey: timeKeys.timesheet(employeeId, month),
    queryFn: () => fetchTimesheet(employeeId, month),
    enabled: Boolean(employeeId && month),
  });
}

export function useClockIn() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: clockIn,
    onSuccess: () => invalidateTimeQueries(queryClient),
  });
}

export function useClockOut() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: clockOut,
    onSuccess: () => invalidateTimeQueries(queryClient),
  });
}

export function useStartWorkTimer() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (workOrderId: string) => startWorkTimer(workOrderId),
    onSuccess: () => invalidateTimeQueries(queryClient),
  });
}

export function useStopWorkTimer() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: stopWorkTimer,
    onSuccess: () => invalidateTimeQueries(queryClient),
  });
}

export function useCorrectTimeEntry() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, input }: { id: string; input: CorrectTimeEntryInput }) =>
      correctTimeEntry(id, input),
    onSuccess: () => invalidateTimeQueries(queryClient),
  });
}
