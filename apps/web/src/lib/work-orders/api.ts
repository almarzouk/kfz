import {
  apiFetch,
  apiFetchEnvelope,
  demoModeErrorFrom,
  ensureCsrfCookie,
  getApiBaseUrl,
} from "@/lib/api";
import type {
  PaginatedWorkOrders,
  StatusTransitionsMeta,
  WorkOrder,
  WorkOrderComment,
  WorkOrderInput,
  WorkOrderItem,
  WorkOrderListFilters,
  WorkOrderMedia,
  WorkOrderMediaKind,
  WorkOrderStatus,
  WorkOrderTask,
} from "@/lib/work-orders/types";

export const workOrderKeys = {
  all: ["work-orders"] as const,
  list: (filters: WorkOrderListFilters) => [...workOrderKeys.all, "list", filters] as const,
  detail: (id: string) => [...workOrderKeys.all, "detail", id] as const,
  transitions: () => [...workOrderKeys.all, "transitions"] as const,
  items: (id: string) => [...workOrderKeys.all, "items", id] as const,
  tasks: (id: string) => [...workOrderKeys.all, "tasks", id] as const,
  media: (id: string) => [...workOrderKeys.all, "media", id] as const,
  comments: (id: string) => [...workOrderKeys.all, "comments", id] as const,
};

function buildQuery(filters: WorkOrderListFilters): string {
  const params = new URLSearchParams();

  if (filters.q) params.set("q", filters.q);
  if (filters.status) params.set("status", filters.status);
  if (filters.customer_id) params.set("customer_id", filters.customer_id);
  if (filters.vehicle_id) params.set("vehicle_id", filters.vehicle_id);
  if (filters.page) params.set("page", String(filters.page));
  if (filters.per_page) params.set("per_page", String(filters.per_page));

  const query = params.toString();

  return query ? `?${query}` : "";
}

export async function fetchWorkOrders(
  filters: WorkOrderListFilters = {},
): Promise<PaginatedWorkOrders> {
  const response = await fetch(`${getApiBaseUrl()}/work-orders${buildQuery(filters)}`, {
    credentials: "include",
    headers: { Accept: "application/json" },
  });

  if (!response.ok) {
    throw new Error("Failed to load work orders");
  }

  return response.json() as Promise<PaginatedWorkOrders>;
}

export async function fetchWorkOrder(id: string): Promise<WorkOrder> {
  return apiFetch<WorkOrder>(
    `/work-orders/${id}?include=customer,vehicle,status_events,items,tasks,media,comments`,
  );
}

export async function fetchStatusTransitions(): Promise<StatusTransitionsMeta> {
  return apiFetch<StatusTransitionsMeta>("/work-orders/status-transitions");
}

export async function createWorkOrder(input: WorkOrderInput): Promise<WorkOrder> {
  const envelope = await apiFetchEnvelope<WorkOrder>("/work-orders", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function transitionWorkOrderStatus(
  id: string,
  status: WorkOrderStatus,
  note?: string,
): Promise<WorkOrder> {
  const envelope = await apiFetchEnvelope<WorkOrder>(
    `/work-orders/${id}/transition-status`,
    {
      method: "POST",
      body: JSON.stringify({ status, note }),
    },
  );

  return envelope.data;
}

export async function fetchWorkOrderItems(workOrderId: string): Promise<WorkOrderItem[]> {
  return apiFetch<WorkOrderItem[]>(`/work-orders/${workOrderId}/items`);
}

function readCookie(name: string): string | null {
  if (typeof document === "undefined") {
    return null;
  }

  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));

  return match ? decodeURIComponent(match[1]) : null;
}

export async function fetchWorkOrderTasks(workOrderId: string): Promise<WorkOrderTask[]> {
  return apiFetch<WorkOrderTask[]>(`/work-orders/${workOrderId}/tasks`);
}

export async function createWorkOrderTask(
  workOrderId: string,
  title: string,
): Promise<WorkOrderTask> {
  const envelope = await apiFetchEnvelope<WorkOrderTask>(`/work-orders/${workOrderId}/tasks`, {
    method: "POST",
    body: JSON.stringify({ title }),
  });

  return envelope.data;
}

export async function toggleWorkOrderTaskDone(
  workOrderId: string,
  taskId: string,
  done?: boolean,
): Promise<WorkOrderTask> {
  const envelope = await apiFetchEnvelope<WorkOrderTask>(
    `/work-orders/${workOrderId}/tasks/${taskId}/toggle-done`,
    {
      method: "POST",
      body: JSON.stringify(done === undefined ? {} : { done }),
    },
  );

  return envelope.data;
}

export async function deleteWorkOrderTask(workOrderId: string, taskId: string): Promise<void> {
  await apiFetch(`/work-orders/${workOrderId}/tasks/${taskId}`, { method: "DELETE" });
}

export async function fetchWorkOrderMedia(workOrderId: string): Promise<WorkOrderMedia[]> {
  return apiFetch<WorkOrderMedia[]>(`/work-orders/${workOrderId}/media`);
}

export async function uploadWorkOrderMedia(
  workOrderId: string,
  file: File,
  options: {
    kind?: WorkOrderMediaKind;
    caption?: string;
    shareWithCustomer?: boolean;
  } = {},
): Promise<WorkOrderMedia> {
  const formData = new FormData();
  formData.append("file", file);

  if (options.kind) {
    formData.append("kind", options.kind);
  }

  if (options.caption) {
    formData.append("caption", options.caption);
  }

  if (options.shareWithCustomer) {
    formData.append("share_with_customer", "1");
  }

  await ensureCsrfCookie();

  const xsrf = readCookie("XSRF-TOKEN");
  const response = await fetch(`${getApiBaseUrl()}/work-orders/${workOrderId}/media`, {
    method: "POST",
    credentials: "include",
    headers: {
      Accept: "application/json",
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
    },
    body: formData,
  });

  if (!response.ok) {
    throw (await demoModeErrorFrom(response)) ?? new Error("Medien konnten nicht hochgeladen werden.");
  }

  const body = (await response.json()) as { data: WorkOrderMedia };

  return body.data;
}

export async function updateWorkOrderMedia(
  workOrderId: string,
  mediaId: string,
  patch: { caption?: string; share_with_customer?: boolean; kind?: WorkOrderMediaKind },
): Promise<WorkOrderMedia> {
  const envelope = await apiFetchEnvelope<WorkOrderMedia>(
    `/work-orders/${workOrderId}/media/${mediaId}`,
    {
      method: "PATCH",
      body: JSON.stringify(patch),
    },
  );

  return envelope.data;
}

export async function downloadWorkOrderMedia(
  workOrderId: string,
  mediaId: string,
): Promise<{ url: string; filename: string }> {
  const envelope = await apiFetchEnvelope<{
    url: string;
    filename: string;
  }>(`/work-orders/${workOrderId}/media/${mediaId}/download`);

  return envelope.data;
}

export async function fetchWorkOrderComments(workOrderId: string): Promise<WorkOrderComment[]> {
  return apiFetch<WorkOrderComment[]>(`/work-orders/${workOrderId}/comments`);
}

export async function createWorkOrderComment(
  workOrderId: string,
  body: string,
): Promise<WorkOrderComment> {
  const envelope = await apiFetchEnvelope<WorkOrderComment>(
    `/work-orders/${workOrderId}/comments`,
    {
      method: "POST",
      body: JSON.stringify({ body }),
    },
  );

  return envelope.data;
}
