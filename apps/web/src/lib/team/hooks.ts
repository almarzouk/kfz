"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  approveAvailability,
  createAvailability,
  createEmployee,
  createQualification,
  deleteQualification,
  fetchAvailabilities,
  fetchEmployee,
  fetchEmployees,
  setEmployeePin,
  teamKeys,
  updateEmployee,
} from "@/lib/team/api";
import type {
  AvailabilityFilters,
  AvailabilityInput,
  EmployeeInput,
  QualificationInput,
} from "@/lib/team/types";

export function useEmployees(q?: string) {
  return useQuery({
    queryKey: teamKeys.employeeList(q),
    queryFn: () => fetchEmployees(q),
  });
}

export function useEmployee(id: string) {
  return useQuery({
    queryKey: teamKeys.employeeDetail(id),
    queryFn: () => fetchEmployee(id),
    enabled: Boolean(id),
  });
}

export function useAvailabilities(filters: AvailabilityFilters) {
  return useQuery({
    queryKey: teamKeys.availabilities(filters),
    queryFn: () => fetchAvailabilities(filters),
    enabled: Boolean(filters.from && filters.to),
  });
}

export function useCreateEmployee() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: EmployeeInput) => createEmployee(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: teamKeys.employees() });
    },
  });
}

export function useUpdateEmployee(id: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: Partial<EmployeeInput>) => updateEmployee(id, input),
    onSuccess: (employee) => {
      queryClient.setQueryData(teamKeys.employeeDetail(id), employee);
      queryClient.invalidateQueries({ queryKey: teamKeys.employees() });
    },
  });
}

export function useSetEmployeePin(id: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (pin: string) => setEmployeePin(id, pin),
    onSuccess: (employee) => {
      queryClient.setQueryData(teamKeys.employeeDetail(id), employee);
    },
  });
}

export function useCreateQualification(employeeId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: QualificationInput) => createQualification(employeeId, input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: teamKeys.employeeDetail(employeeId) });
    },
  });
}

export function useDeleteQualification(employeeId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (qualificationId: string) => deleteQualification(employeeId, qualificationId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: teamKeys.employeeDetail(employeeId) });
    },
  });
}

export function useCreateAvailability() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: AvailabilityInput) => createAvailability(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: teamKeys.all });
    },
  });
}

export function useApproveAvailability() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (id: string) => approveAvailability(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: teamKeys.all });
    },
  });
}
