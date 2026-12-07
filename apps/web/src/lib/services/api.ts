import { apiFetch, apiFetchEnvelope } from "@/lib/api";
import type {
  CompleteWorkOrderInput,
  CompleteWorkOrderResult,
  ServiceItemMappingSettings,
  ServiceSchedule,
  WorkOrderCompletionPreview,
} from "@/lib/services/types";

export const serviceKeys = {
  all: ["services"] as const,
  completionPreview: (workOrderId: string) =>
    [...serviceKeys.all, "completion-preview", workOrderId] as const,
  schedules: (vehicleId: string) => [...serviceKeys.all, "schedules", vehicleId] as const,
  mappings: () => [...serviceKeys.all, "mappings"] as const,
};

export async function fetchWorkOrderCompletionPreview(
  workOrderId: string,
): Promise<WorkOrderCompletionPreview> {
  return apiFetch<WorkOrderCompletionPreview>(
    `/work-orders/${workOrderId}/completion-preview`,
  );
}

export async function completeWorkOrder(
  workOrderId: string,
  input: CompleteWorkOrderInput,
): Promise<CompleteWorkOrderResult> {
  const envelope = await apiFetchEnvelope<CompleteWorkOrderResult>(
    `/work-orders/${workOrderId}/complete`,
    {
      method: "POST",
      body: JSON.stringify(input),
    },
  );

  return envelope.data;
}

export async function fetchVehicleServiceSchedules(
  vehicleId: string,
): Promise<ServiceSchedule[]> {
  return apiFetch<ServiceSchedule[]>(`/vehicles/${vehicleId}/service-schedules`);
}

export async function fetchServiceItemMappings(): Promise<ServiceItemMappingSettings> {
  return apiFetch<ServiceItemMappingSettings>("/service-item-mappings");
}

export async function updateServiceItemMappings(
  mappings: ServiceItemMappingSettings["mappings"],
): Promise<ServiceItemMappingSettings["mappings"]> {
  const envelope = await apiFetchEnvelope<{ mappings: ServiceItemMappingSettings["mappings"] }>(
    "/service-item-mappings",
    {
      method: "PATCH",
      body: JSON.stringify({ mappings }),
    },
  );

  return envelope.data.mappings;
}
