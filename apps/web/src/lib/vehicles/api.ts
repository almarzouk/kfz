import {
  apiFetch,
  apiFetchEnvelope,
  demoModeErrorFrom,
  ensureCsrfCookie,
  getApiBaseUrl,
} from "@/lib/api";
import type {
  KbaLookupResult,
  MileageLog,
  PaginatedVehicles,
  Vehicle,
  VehicleDocument,
  VehicleDocumentDownload,
  VehicleInput,
  VehicleListFilters,
  VehicleMutationResult,
  VehicleTimelineItem,
} from "@/lib/vehicles/types";

export const vehicleKeys = {
  all: ["vehicles"] as const,
  list: (filters: VehicleListFilters) => [...vehicleKeys.all, "list", filters] as const,
  detail: (id: string) => [...vehicleKeys.all, "detail", id] as const,
  duplicateCheck: (plate?: string, excludeId?: string) =>
    [...vehicleKeys.all, "duplicate", plate, excludeId] as const,
  kbaLookup: (hsn?: string, tsn?: string) =>
    [...vehicleKeys.all, "kba", hsn, tsn] as const,
  timeline: (id: string) => [...vehicleKeys.all, "timeline", id] as const,
  documents: (id: string) => [...vehicleKeys.all, "documents", id] as const,
};

function buildQuery(filters: VehicleListFilters): string {
  const params = new URLSearchParams();

  if (filters.q) params.set("q", filters.q);
  if (filters.customer_id) params.set("customer_id", filters.customer_id);
  if (filters.status) params.set("status", filters.status);
  if (filters.page) params.set("page", String(filters.page));
  if (filters.per_page) params.set("per_page", String(filters.per_page));

  const query = params.toString();

  return query ? `?${query}` : "";
}

export async function fetchVehicles(
  filters: VehicleListFilters = {},
): Promise<PaginatedVehicles> {
  const response = await fetch(`${getApiBaseUrl()}/vehicles${buildQuery(filters)}`, {
    credentials: "include",
    headers: { Accept: "application/json" },
  });

  if (!response.ok) {
    throw new Error("Failed to load vehicles");
  }

  return response.json() as Promise<PaginatedVehicles>;
}

export async function fetchVehicle(id: string): Promise<Vehicle> {
  return apiFetch<Vehicle>(`/vehicles/${id}`);
}

export async function createVehicle(input: VehicleInput): Promise<VehicleMutationResult> {
  const envelope = await apiFetchEnvelope<Vehicle, { duplicate_warnings?: Vehicle[] }>(
    "/vehicles",
    {
      method: "POST",
      body: JSON.stringify(input),
    },
  );

  return { data: envelope.data, meta: envelope.meta };
}

export async function updateVehicle(
  id: string,
  input: Partial<VehicleInput>,
): Promise<VehicleMutationResult> {
  const envelope = await apiFetchEnvelope<Vehicle, { duplicate_warnings?: Vehicle[] }>(
    `/vehicles/${id}`,
    {
      method: "PATCH",
      body: JSON.stringify(input),
    },
  );

  return { data: envelope.data, meta: envelope.meta };
}

export async function checkDuplicatePlates(
  plate: string,
  excludeId?: string,
): Promise<Vehicle[]> {
  const params = new URLSearchParams({ plate });

  if (excludeId) params.set("exclude_id", excludeId);

  return apiFetch<Vehicle[]>(`/vehicles/duplicate-check?${params.toString()}`);
}

export async function lookupKbaType(hsn: string, tsn?: string): Promise<KbaLookupResult | null> {
  const params = new URLSearchParams({ hsn });

  if (tsn) {
    params.set("tsn", tsn);
  }

  const envelope = await apiFetchEnvelope<KbaLookupResult | null, { found: boolean }>(
    `/kba-types/lookup?${params.toString()}`,
    { skipCsrf: true },
  );

  return envelope.meta?.found ? envelope.data ?? null : null;
}

export async function recordVehicleMileage(
  vehicleId: string,
  km: number,
): Promise<{ data: MileageLog; meta?: { warning?: string | null } }> {
  return apiFetchEnvelope<MileageLog, { warning?: string | null }>(
    `/vehicles/${vehicleId}/mileage`,
    {
      method: "POST",
      body: JSON.stringify({ km, source: "manual" }),
    },
  );
}

export async function transferVehicle(
  vehicleId: string,
  toCustomerId: string,
  notes?: string,
): Promise<VehicleMutationResult> {
  type TransferMeta = NonNullable<VehicleMutationResult["meta"]>;

  const envelope = await apiFetchEnvelope<Vehicle, TransferMeta>(
    `/vehicles/${vehicleId}/transfer`,
    {
      method: "POST",
      body: JSON.stringify({ to_customer_id: toCustomerId, notes }),
    },
  );

  return { data: envelope.data, meta: envelope.meta };
}

export async function fetchVehicleTimeline(vehicleId: string): Promise<VehicleTimelineItem[]> {
  return apiFetch<VehicleTimelineItem[]>(`/vehicles/${vehicleId}/timeline`);
}

export async function fetchVehicleDocuments(vehicleId: string): Promise<VehicleDocument[]> {
  return apiFetch<VehicleDocument[]>(`/vehicles/${vehicleId}/documents`);
}

function readCookie(name: string): string | null {
  if (typeof document === "undefined") {
    return null;
  }

  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));

  return match ? decodeURIComponent(match[1]) : null;
}

export async function uploadVehicleDocument(
  vehicleId: string,
  file: File,
  title: string,
  category = "other",
): Promise<VehicleDocument> {
  const formData = new FormData();
  formData.append("file", file);
  formData.append("title", title);
  formData.append("category", category);

  await ensureCsrfCookie();

  const xsrf = readCookie("XSRF-TOKEN");
  const response = await fetch(`${getApiBaseUrl()}/vehicles/${vehicleId}/documents`, {
    method: "POST",
    credentials: "include",
    headers: {
      Accept: "application/json",
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
    },
    body: formData,
  });

  if (!response.ok) {
    throw (await demoModeErrorFrom(response)) ?? new Error("Dokument konnte nicht hochgeladen werden.");
  }

  const body = (await response.json()) as { data: VehicleDocument };

  return body.data;
}

export async function fetchVehicleDocumentDownloadUrl(
  vehicleId: string,
  documentId: string,
): Promise<VehicleDocumentDownload> {
  return apiFetch<VehicleDocumentDownload>(
    `/vehicles/${vehicleId}/documents/${documentId}/download`,
  );
}
