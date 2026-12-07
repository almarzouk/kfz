"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  createAppointment,
  createWorkshopResource,
  fetchAppointments,
  fetchWorkshopResources,
  linkAppointmentWorkOrder,
  markAppointmentNoShow,
  schedulingKeys,
  updateAppointment,
} from "@/lib/scheduling/api";
import type { AppointmentInput, CalendarFilters, WorkshopResourceInput } from "@/lib/scheduling/types";

export function useWorkshopResources() {
  return useQuery({
    queryKey: schedulingKeys.resources(),
    queryFn: fetchWorkshopResources,
  });
}

export function useAppointments(filters: CalendarFilters, enabled = true) {
  return useQuery({
    queryKey: schedulingKeys.appointments(filters),
    queryFn: () => fetchAppointments(filters),
    enabled,
  });
}

export function useCreateWorkshopResource() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: WorkshopResourceInput) => createWorkshopResource(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: schedulingKeys.resources() });
    },
  });
}

export function useCreateAppointment() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: AppointmentInput) => createAppointment(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: schedulingKeys.all });
    },
  });
}

export function useUpdateAppointment() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, input }: { id: string; input: Partial<AppointmentInput> }) =>
      updateAppointment(id, input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: schedulingKeys.all });
    },
  });
}

export function useMarkAppointmentNoShow() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (id: string) => markAppointmentNoShow(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: schedulingKeys.all });
    },
  });
}

export function useLinkAppointmentWorkOrder() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, workOrderId }: { id: string; workOrderId: string }) =>
      linkAppointmentWorkOrder(id, workOrderId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: schedulingKeys.all });
    },
  });
}
