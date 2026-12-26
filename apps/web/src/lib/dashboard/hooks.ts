import { useQuery } from "@tanstack/react-query";
import { dashboardKeys, fetchDashboard } from "@/lib/dashboard/api";

export function useDashboard(options?: { enabled?: boolean }) {
  return useQuery({
    queryKey: dashboardKeys.summary(),
    queryFn: fetchDashboard,
    refetchInterval: 60_000,
    enabled: options?.enabled ?? true,
  });
}
