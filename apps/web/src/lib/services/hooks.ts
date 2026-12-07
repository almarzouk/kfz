import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  completeWorkOrder,
  fetchServiceItemMappings,
  fetchVehicleServiceSchedules,
  fetchWorkOrderCompletionPreview,
  serviceKeys,
  updateServiceItemMappings,
} from "@/lib/services/api";
import type { CompleteWorkOrderInput } from "@/lib/services/types";
import { workOrderKeys } from "@/lib/work-orders/api";
import { vehicleKeys } from "@/lib/vehicles/api";

export function useWorkOrderCompletionPreview(workOrderId: string) {
  return useQuery({
    queryKey: serviceKeys.completionPreview(workOrderId),
    queryFn: () => fetchWorkOrderCompletionPreview(workOrderId),
    enabled: Boolean(workOrderId),
  });
}

export function useCompleteWorkOrder(workOrderId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: CompleteWorkOrderInput) => completeWorkOrder(workOrderId, input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.all });
      queryClient.invalidateQueries({ queryKey: serviceKeys.all });
      queryClient.invalidateQueries({ queryKey: vehicleKeys.all });
    },
  });
}

export function useVehicleServiceSchedules(vehicleId: string) {
  return useQuery({
    queryKey: serviceKeys.schedules(vehicleId),
    queryFn: () => fetchVehicleServiceSchedules(vehicleId),
    enabled: Boolean(vehicleId),
  });
}

export function useServiceItemMappings() {
  return useQuery({
    queryKey: serviceKeys.mappings(),
    queryFn: fetchServiceItemMappings,
  });
}

export function useUpdateServiceItemMappings() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: updateServiceItemMappings,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: serviceKeys.mappings() });
    },
  });
}
