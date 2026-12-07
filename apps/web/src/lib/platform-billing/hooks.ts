"use client";

import { useMutation, useQuery } from "@tanstack/react-query";
import {
  createCheckoutSession,
  createPortalSession,
  fetchPlatformBillingSummary,
  platformBillingKeys,
} from "@/lib/platform-billing/api";

export function usePlatformBillingSummary() {
  return useQuery({
    queryKey: platformBillingKeys.summary,
    queryFn: fetchPlatformBillingSummary,
    staleTime: 30_000,
  });
}

export function useCheckout() {
  return useMutation({
    mutationFn: createCheckoutSession,
    onSuccess: (data) => {
      window.location.href = data.url;
    },
  });
}

export function useBillingPortal() {
  return useMutation({
    mutationFn: createPortalSession,
    onSuccess: (data) => {
      window.location.href = data.url;
    },
  });
}
