"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  exchangePortalToken,
  cancelPortalSubscription,
  fetchPortalDashboard,
  fetchPortalInvoices,
  fetchPortalProfile,
  fetchPortalSession,
  fetchPortalSubscriptions,
  fetchPortalVehicleTimeline,
  fetchPortalVehicles,
  inviteCustomerToPortal,
  logoutPortal,
  requestPortalDeletion,
  requestPortalMagicLink,
  updatePortalConsent,
  updatePortalProfile,
  type ConsentChannel,
} from "@/lib/portal/api";

export const portalKeys = {
  all: ["portal"] as const,
  session: () => [...portalKeys.all, "session"] as const,
  dashboard: () => [...portalKeys.all, "dashboard"] as const,
  vehicles: () => [...portalKeys.all, "vehicles"] as const,
  vehicleTimeline: (id: string) => [...portalKeys.all, "vehicle-timeline", id] as const,
  invoices: () => [...portalKeys.all, "invoices"] as const,
  subscriptions: () => [...portalKeys.all, "subscriptions"] as const,
  profile: () => [...portalKeys.all, "profile"] as const,
};

export function usePortalSession() {
  return useQuery({
    queryKey: portalKeys.session(),
    queryFn: fetchPortalSession,
    retry: false,
  });
}

export function usePortalDashboard() {
  return useQuery({
    queryKey: portalKeys.dashboard(),
    queryFn: fetchPortalDashboard,
  });
}

export function usePortalVehicles() {
  return useQuery({
    queryKey: portalKeys.vehicles(),
    queryFn: fetchPortalVehicles,
  });
}

export function usePortalVehicleTimeline(vehicleId: string) {
  return useQuery({
    queryKey: portalKeys.vehicleTimeline(vehicleId),
    queryFn: () => fetchPortalVehicleTimeline(vehicleId),
    enabled: Boolean(vehicleId),
  });
}

export function usePortalInvoices() {
  return useQuery({
    queryKey: portalKeys.invoices(),
    queryFn: fetchPortalInvoices,
  });
}

export function usePortalSubscriptions() {
  return useQuery({
    queryKey: portalKeys.subscriptions(),
    queryFn: fetchPortalSubscriptions,
  });
}

export function useCancelPortalSubscription() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (subscriptionId: string) => cancelPortalSubscription(subscriptionId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: portalKeys.subscriptions() });
    },
  });
}

export function usePortalProfile() {
  return useQuery({
    queryKey: portalKeys.profile(),
    queryFn: fetchPortalProfile,
  });
}

export function useRequestPortalMagicLink() {
  return useMutation({
    mutationFn: ({ email, companySlug }: { email: string; companySlug: string }) =>
      requestPortalMagicLink(email, companySlug),
  });
}

export function useExchangePortalToken() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (token: string) => exchangePortalToken(token),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: portalKeys.all });
    },
  });
}

export function useLogoutPortal() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: logoutPortal,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: portalKeys.all });
    },
  });
}

export function useInviteCustomerToPortal(customerId: string) {
  return useMutation({
    mutationFn: () => inviteCustomerToPortal(customerId),
  });
}

export function useUpdatePortalProfile() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: updatePortalProfile,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: portalKeys.profile() });
      queryClient.invalidateQueries({ queryKey: portalKeys.session() });
    },
  });
}

export function useUpdatePortalConsent() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ channel, granted }: { channel: ConsentChannel; granted: boolean }) =>
      updatePortalConsent(channel, granted),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: portalKeys.profile() });
      queryClient.invalidateQueries({ queryKey: portalKeys.dashboard() });
    },
  });
}

export function useRequestPortalDeletion() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (reason?: string) => requestPortalDeletion(reason),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: portalKeys.profile() });
      queryClient.invalidateQueries({ queryKey: portalKeys.dashboard() });
    },
  });
}
