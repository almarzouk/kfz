import type { APIRequestContext } from "@playwright/test";

const API_BASE = process.env.E2E_API_URL ?? "http://127.0.0.1:8000/api/v1";
const CSRF_COOKIE_URL = new URL("/sanctum/csrf-cookie", API_BASE).toString();

// Override against a deployed environment (the dev seeder accounts do not exist there).
export const E2E_EMAIL = process.env.E2E_EMAIL ?? "demo@zunfta.de";
export const E2E_PASSWORD = process.env.E2E_PASSWORD ?? "Password123!";

export async function loginViaApi(request: APIRequestContext, email: string, password: string) {
  await request.get(CSRF_COOKIE_URL);

  const response = await request.post(`${API_BASE}/auth/login`, {
    data: { email, password },
  });

  if (!response.ok()) {
    throw new Error(`Login failed: ${response.status()} ${await response.text()}`);
  }

  return response.json();
}

export async function createCustomer(request: APIRequestContext, name: { first: string; last: string }) {
  const response = await request.post(`${API_BASE}/customers`, {
    data: {
      type: "private",
      first_name: name.first,
      last_name: name.last,
      email: `${name.first.toLowerCase()}.${name.last.toLowerCase()}@e2e.test`,
      mobile: "+491701234567",
    },
  });

  if (!response.ok()) {
    throw new Error(`Create customer failed: ${await response.text()}`);
  }

  return response.json();
}

export async function createVehicle(request: APIRequestContext, customerId: string, plate: string) {
  const response = await request.post(`${API_BASE}/vehicles`, {
    data: {
      customer_id: customerId,
      plate,
      brand: "Volkswagen",
      model: "Golf",
      status: "active",
    },
  });

  if (!response.ok()) {
    throw new Error(`Create vehicle failed: ${await response.text()}`);
  }

  return response.json();
}

export async function createWorkOrder(
  request: APIRequestContext,
  customerId: string,
  vehicleId: string,
) {
  const response = await request.post(`${API_BASE}/work-orders`, {
    data: {
      customer_id: customerId,
      vehicle_id: vehicleId,
      priority: "normal",
    },
  });

  if (!response.ok()) {
    throw new Error(`Create work order failed: ${await response.text()}`);
  }

  return response.json();
}

export async function addWorkOrderItem(
  request: APIRequestContext,
  workOrderId: string,
  title: string,
) {
  const response = await request.post(`${API_BASE}/work-orders/${workOrderId}/items`, {
    data: {
      type: "labor",
      title,
      qty: 1,
      unit: "Std",
      unit_price_cents: 9900,
      vat_rate: 19,
      approval_status: "pending",
    },
  });

  if (!response.ok()) {
    throw new Error(`Add work order item failed: ${await response.text()}`);
  }

  return response.json();
}

export async function transitionWorkOrder(
  request: APIRequestContext,
  workOrderId: string,
  status: string,
) {
  const response = await request.post(`${API_BASE}/work-orders/${workOrderId}/transition-status`, {
    data: { status },
  });

  if (!response.ok()) {
    throw new Error(`Transition work order failed: ${await response.text()}`);
  }

  return response.json();
}

export async function issueApprovalLink(request: APIRequestContext, workOrderId: string) {
  const response = await request.post(`${API_BASE}/work-orders/${workOrderId}/approval-link`);

  if (!response.ok()) {
    throw new Error(`Issue approval link failed: ${await response.text()}`);
  }

  return response.json();
}

export async function createInvoiceFromWorkOrder(request: APIRequestContext, workOrderId: string) {
  const response = await request.post(`${API_BASE}/billing-documents/from-work-order/${workOrderId}`, {
    data: { type: "invoice" },
  });

  if (!response.ok()) {
    throw new Error(`Create invoice failed: ${await response.text()}`);
  }

  const body = await response.json();
  const documentId = body.data?.id ?? body.id;

  await request.patch(`${API_BASE}/billing-documents/${documentId}`, {
    data: {
      issue_date: new Date().toISOString().slice(0, 10),
      service_date: new Date().toISOString().slice(0, 10),
      due_date: new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10),
    },
  });

  const finalized = await request.post(`${API_BASE}/billing-documents/${documentId}/finalize`);

  if (!finalized.ok()) {
    throw new Error(`Finalize invoice failed: ${await finalized.text()}`);
  }

  return finalized.json();
}

export async function recordPayment(request: APIRequestContext, documentId: string, amountCents: number) {
  const response = await request.post(`${API_BASE}/billing-documents/${documentId}/payments`, {
    data: {
      method: "ueberweisung",
      amount_cents: amountCents,
      paid_at: new Date().toISOString().slice(0, 10),
    },
  });

  if (!response.ok()) {
    throw new Error(`Record payment failed: ${await response.text()}`);
  }

  return response.json();
}

type PlantafelAppointment = {
  id: string;
  title: string | null;
  resource_id: string | null;
  starts_at: string;
  ends_at: string;
};

type PlantafelPayload = {
  resources: Array<{ id: string; name: string }>;
  appointments: PlantafelAppointment[] | { data: PlantafelAppointment[] };
};

function asList<T>(value: T[] | { data?: T[] } | null | undefined): T[] {
  return Array.isArray(value) ? value : (value?.data ?? []);
}

export async function fetchPlantafel(request: APIRequestContext): Promise<PlantafelPayload> {
  const from = new Date();
  from.setHours(0, 0, 0, 0);
  const to = new Date(from);
  to.setDate(to.getDate() + 7);

  const response = await request.get(
    `${API_BASE}/plantafel?from=${encodeURIComponent(from.toISOString())}&to=${encodeURIComponent(to.toISOString())}`,
  );

  if (!response.ok()) {
    throw new Error(`Fetch plantafel failed: ${await response.text()}`);
  }

  const body = await response.json();
  return body.data as PlantafelPayload;
}

export async function createWorkshopResource(request: APIRequestContext, name: string) {
  const response = await request.post(`${API_BASE}/resources`, {
    data: { name, kind: "lift" },
  });

  if (!response.ok()) {
    throw new Error(`Create resource failed: ${await response.text()}`);
  }

  const body = await response.json();
  return body.data ?? body;
}

export async function createAppointment(
  request: APIRequestContext,
  payload: {
    resource_id: string;
    starts_at: string;
    ends_at: string;
    title: string;
  },
) {
  const response = await request.post(`${API_BASE}/appointments`, {
    data: {
      ...payload,
      status: "geplant",
    },
  });

  if (!response.ok()) {
    throw new Error(`Create appointment failed: ${await response.text()}`);
  }

  const body = await response.json();
  return body.data ?? body;
}

export function dayKey(date: Date): string {
  return date.toISOString().slice(0, 10);
}

export async function ensurePlantafelDragFixture(request: APIRequestContext) {
  let plantafel = await fetchPlantafel(request);

  if (plantafel.resources.length < 2) {
    await createWorkshopResource(request, "Hebebühne E2E A");
    await createWorkshopResource(request, "Hebebühne E2E B");
    plantafel = await fetchPlantafel(request);
  }

  const appointments = asList(plantafel.appointments);

  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  tomorrow.setHours(10, 0, 0, 0);
  const ends = new Date(tomorrow);
  ends.setHours(11, 0, 0, 0);

  let appointment =
    appointments.find(
      (item) =>
        item.resource_id === plantafel.resources[0]?.id &&
        item.starts_at.slice(0, 10) === dayKey(tomorrow),
    ) ?? null;

  if (!appointment) {
    appointment = await createAppointment(request, {
      resource_id: plantafel.resources[0].id,
      starts_at: tomorrow.toISOString(),
      ends_at: ends.toISOString(),
      title: "Plantafel E2E Termin",
    });
  }

  return {
    appointment,
    sourceResourceId: plantafel.resources[0].id,
    targetResourceId: plantafel.resources[1].id,
    day: dayKey(tomorrow),
  };
}

