import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  datevKeys,
  fetchDatevSettings,
  updateDatevSettings,
  type DatevSettings,
} from "@/lib/datev/api";

export function useDatevSettings() {
  return useQuery({
    queryKey: datevKeys.settings(),
    queryFn: fetchDatevSettings,
  });
}

export function useUpdateDatevSettings() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: Pick<DatevSettings, "berater_nr" | "mandant_nr" | "accounts">) =>
      updateDatevSettings(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: datevKeys.settings() });
    },
  });
}
