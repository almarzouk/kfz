"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  fetchOnboarding,
  onboardingKeys,
  updateOnboarding,
  type OnboardingUpdateInput,
} from "@/lib/onboarding/api";
import { authKeys } from "@/lib/auth/api";

export function useOnboarding() {
  return useQuery({
    queryKey: onboardingKeys.detail,
    queryFn: fetchOnboarding,
  });
}

export function useUpdateOnboarding() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: OnboardingUpdateInput) => updateOnboarding(input),
    onSuccess: (data) => {
      queryClient.setQueryData(onboardingKeys.detail, data);
      queryClient.invalidateQueries({ queryKey: authKeys.me });
    },
  });
}
