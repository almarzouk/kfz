import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  billingKeys,
  fetchBillingDocument,
  fetchBillingDocuments,
  finalizeBillingDocument,
  sendBillingDocument,
  updateBillingDocument,
} from "@/lib/billing/api";
import type {
  BillingDocumentListFilters,
  BillingDocumentUpdateInput,
} from "@/lib/billing/types";

export function useBillingDocuments(filters: BillingDocumentListFilters = {}) {
  return useQuery({
    queryKey: billingKeys.list(filters),
    queryFn: () => fetchBillingDocuments(filters),
  });
}

export function useBillingDocument(id: string) {
  return useQuery({
    queryKey: billingKeys.detail(id),
    queryFn: () => fetchBillingDocument(id),
    enabled: Boolean(id),
  });
}

export function useUpdateBillingDocument(id: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: BillingDocumentUpdateInput) => updateBillingDocument(id, input),
    onSuccess: (document) => {
      queryClient.setQueryData(billingKeys.detail(id), document);
      queryClient.invalidateQueries({ queryKey: billingKeys.all });
    },
  });
}

export function useFinalizeBillingDocument(id: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () => finalizeBillingDocument(id),
    onSuccess: (document) => {
      queryClient.setQueryData(billingKeys.detail(id), document);
      queryClient.invalidateQueries({ queryKey: billingKeys.all });
    },
  });
}

export function useSendBillingDocument(id: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () => sendBillingDocument(id),
    onSuccess: (document) => {
      queryClient.setQueryData(billingKeys.detail(id), document);
      queryClient.invalidateQueries({ queryKey: billingKeys.all });
    },
  });
}
