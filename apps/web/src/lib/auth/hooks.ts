"use client";

import { useQuery, useQueryClient } from "@tanstack/react-query";
import { authKeys, fetchAuthBootstrap, fetchMe } from "@/lib/auth/api";
import type { MePayload } from "@/lib/auth/types";
import { ApiClientError } from "@/lib/api";

export const authBootstrapKey = ["auth", "bootstrap"] as const;

export function useMe(options?: { enabled?: boolean }) {
  return useQuery({
    queryKey: authKeys.me,
    queryFn: fetchMe,
    enabled: options?.enabled ?? true,
    retry: (failureCount, error) => {
      if (error instanceof ApiClientError && [401, 423, 500].includes(error.status)) {
        return false;
      }

      return failureCount < 1;
    },
    staleTime: 60_000,
  });
}

/** Session probe that returns 200 when logged out — avoids 401 noise on auth pages. */
export function useAuthBootstrap(options?: { enabled?: boolean }) {
  const queryClient = useQueryClient();

  return useQuery({
    queryKey: authBootstrapKey,
    queryFn: async () => {
      const payload = await fetchAuthBootstrap();

      if (payload.authenticated) {
        const { authenticated: _authenticated, ...me } = payload;
        queryClient.setQueryData(authKeys.me, me satisfies MePayload);
      } else {
        queryClient.removeQueries({ queryKey: authKeys.me });
      }

      return payload;
    },
    enabled: options?.enabled ?? true,
    retry: false,
    staleTime: 30_000,
  });
}

export function usePermissions(): string[] {
  const { data } = useMe();

  return data?.permissions ?? [];
}

export function usePermission(permission: string): boolean {
  const permissions = usePermissions();

  return permissions.includes(permission);
}

export function useFeatures(): Record<string, boolean> {
  const { data } = useMe();

  return data?.features ?? {};
}

export function useFeature(feature: string): boolean {
  const features = useFeatures();

  return Boolean(features[feature]);
}

export function useMePayload(): MePayload | undefined {
  return useMe().data;
}

export function useInvalidateMe() {
  const queryClient = useQueryClient();

  return () => queryClient.invalidateQueries({ queryKey: authKeys.me });
}

export function useClearMe() {
  const queryClient = useQueryClient();

  return () => {
    queryClient.removeQueries({ queryKey: authKeys.me });
    queryClient.removeQueries({ queryKey: authBootstrapKey });
  };
}
