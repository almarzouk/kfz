import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { authKeys } from "@/lib/auth/api";
import {
  featureSettingsKeys,
  fetchFeatureSettings,
  updateFeatureFlag,
} from "@/lib/settings/features-api";

export function useFeatureSettings() {
  return useQuery({
    queryKey: featureSettingsKeys.all,
    queryFn: fetchFeatureSettings,
  });
}

export function useUpdateFeatureFlag() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: updateFeatureFlag,
    onSuccess: (data) => {
      queryClient.setQueryData(featureSettingsKeys.all, data);
      void queryClient.invalidateQueries({ queryKey: authKeys.me });
    },
  });
}
