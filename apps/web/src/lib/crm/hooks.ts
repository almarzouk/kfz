"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  checkDuplicateCustomers,
  createCustomer,
  crmKeys,
  fetchCustomer,
  fetchCustomerConsents,
  fetchCustomerTimeline,
  fetchCustomers,
  recordCustomerConsent,
  updateCustomer,
} from "@/lib/crm/api";
import type { ConsentInput, CustomerInput, CustomerListFilters } from "@/lib/crm/types";

export function useCustomers(filters: CustomerListFilters) {
  return useQuery({
    queryKey: crmKeys.customerList(filters),
    queryFn: () => fetchCustomers(filters),
    placeholderData: (previous) => previous,
  });
}

export function useCustomer(id: string) {
  return useQuery({
    queryKey: crmKeys.customerDetail(id),
    queryFn: () => fetchCustomer(id),
    enabled: Boolean(id),
  });
}

export function useDuplicateCheck(
  phone?: string,
  mobile?: string,
  enabled = false,
  excludeId?: string,
) {
  return useQuery({
    queryKey: crmKeys.duplicateCheck(phone, mobile, excludeId),
    queryFn: () => checkDuplicateCustomers(phone, mobile, excludeId),
    enabled: enabled && Boolean(phone || mobile),
  });
}

export function useCreateCustomer() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: CustomerInput) => createCustomer(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: crmKeys.customers() });
    },
  });
}

export function useUpdateCustomer() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, input }: { id: string; input: CustomerInput }) =>
      updateCustomer(id, input),
    onSuccess: (result) => {
      queryClient.invalidateQueries({ queryKey: crmKeys.customers() });
      queryClient.invalidateQueries({
        queryKey: crmKeys.customerDetail(result.data.id),
      });
    },
  });
}

export function useCustomerConsents(customerId: string) {
  return useQuery({
    queryKey: crmKeys.customerConsents(customerId),
    queryFn: () => fetchCustomerConsents(customerId),
    enabled: Boolean(customerId),
  });
}

export function useCustomerTimeline(customerId: string) {
  return useQuery({
    queryKey: crmKeys.customerTimeline(customerId),
    queryFn: () => fetchCustomerTimeline(customerId),
    enabled: Boolean(customerId),
  });
}

export function useRecordConsent(customerId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: ConsentInput) => recordCustomerConsent(customerId, input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: crmKeys.customerConsents(customerId) });
      queryClient.invalidateQueries({ queryKey: crmKeys.customerTimeline(customerId) });
    },
  });
}
