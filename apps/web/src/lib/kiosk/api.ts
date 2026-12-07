import { ApiClientError, apiFetch, apiFetchEnvelope } from "@/lib/api";
import type {
  CreateKioskStationResponse,
  KioskAction,
  KioskEmployee,
  PairKioskResponse,
  QueuedKioskEvent,
} from "@/lib/kiosk/types";

const KIOSK_BASE = "/api/v1/kiosk";

async function kioskFetch<T>(
  path: string,
  options: RequestInit & { token?: string | null } = {},
): Promise<T> {
  const { token, headers, ...rest } = options;
  const resolvedToken = token ?? null;

  const response = await fetch(`${KIOSK_BASE}${path}`, {
    ...rest,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(resolvedToken ? { Authorization: `Bearer ${resolvedToken}` } : {}),
      ...headers,
    },
  });

  if (!response.ok) {
    let message = response.statusText;
    try {
      const body = (await response.json()) as { message?: string };
      message = body.message ?? message;
    } catch {
      // ignore
    }

    throw new ApiClientError(message, response.status);
  }

  if (response.status === 204) {
    return undefined as T;
  }

  const envelope = (await response.json()) as { data: T };

  return envelope.data;
}

export async function pairKioskStation(pairingCode: string): Promise<PairKioskResponse> {
  return kioskFetch<PairKioskResponse>("/pair", {
    method: "POST",
    body: JSON.stringify({ pairing_code: pairingCode.toUpperCase() }),
  });
}

export async function fetchKioskSession(token: string) {
  return kioskFetch<{ station: PairKioskResponse["station"]; company_name?: string | null }>(
    "/session",
    { token },
  );
}

export async function identifyKioskEmployee(
  token: string,
  input: { badge_token?: string; pin?: string; employee_id?: string },
): Promise<KioskEmployee> {
  return kioskFetch<KioskEmployee>("/identify", {
    method: "POST",
    token,
    body: JSON.stringify(input),
  });
}

export async function submitKioskAction(
  token: string,
  input: {
    employee_id: string;
    action: KioskAction;
    work_order_id?: string;
    work_order_number?: string;
    occurred_at?: string;
  },
) {
  return kioskFetch<{ action: KioskAction; entry: unknown | null }>("/actions", {
    method: "POST",
    token,
    body: JSON.stringify(input),
  });
}

export async function syncKioskEvents(token: string, events: QueuedKioskEvent[]) {
  return kioskFetch<Array<{ client_event_id: string; status: string }>>("/events/sync", {
    method: "POST",
    token,
    body: JSON.stringify({ events }),
  });
}

export async function fetchKioskStations(): Promise<import("@/lib/kiosk/types").KioskStation[]> {
  return apiFetch<import("@/lib/kiosk/types").KioskStation[]>("/kiosk/stations");
}

export async function createKioskStation(name: string): Promise<CreateKioskStationResponse> {
  const envelope = await apiFetchEnvelope<CreateKioskStationResponse>("/kiosk/stations", {
    method: "POST",
    body: JSON.stringify({ name }),
  });

  return envelope.data;
}

export async function revokeKioskStation(id: string): Promise<void> {
  await apiFetch(`/kiosk/stations/${id}/revoke`, {
    method: "POST",
  });
}
