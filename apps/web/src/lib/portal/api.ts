import { apiFetch, apiFetchEnvelope } from "@/lib/api";

export type PortalBranding = {
  name: string;
  logo_url: string | null;
  primary_color: string;
  secondary_color: string;
};

export type PortalSession = {
  authenticated: boolean;
  account?: {
    id: string;
    email: string;
    name: string | null;
    customer_id: string;
  };
  company?: {
    id: string;
    name: string;
    slug: string;
  };
  branding?: PortalBranding;
};

export type PortalDashboard = {
  customer_name: string;
  vehicles_count: number;
  open_invoices_count: number;
  pending_deletion_request: boolean;
  consents: Record<string, { granted: boolean }>;
};

export type PortalVehicle = {
  id: string;
  plate: string;
  brand: string | null;
  model: string | null;
  variant: string | null;
  next_hu_at: string | null;
  status: string;
};

/** Where the car of the customer is right now. */
export type PortalStep = "planned" | "inspection" | "approval" | "work" | "pickup";

export type PortalVisit = {
  vehicle_id: string;
  plate: string;
  brand: string | null;
  model: string | null;
  color: string | null;
  next_hu_at: string | null;
  order: { number: string; step: PortalStep; updated_at: string | null } | null;
  appointment: { id: string; title: string; starts_at: string; ends_at: string } | null;
};

export type PortalTimelineItem = {
  id: string;
  type: string;
  icon: string;
  occurred_at: string;
  title: string;
  summary: string | null;
  meta: Record<string, unknown>;
};

export type PortalInvoice = {
  id: string;
  type: string;
  number: string | null;
  status: string;
  issue_date: string | null;
  due_date: string | null;
  totals: { gross_cents?: number } | null;
  vehicle?: { plate: string | null };
  has_pdf: boolean;
};

export type PortalSubscription = {
  id: string;
  status: string;
  started_at: string | null;
  current_period_end: string | null;
  cancel_at: string | null;
  product_snapshot: { name?: string; price_cents?: number };
  vehicle?: { plate: string | null } | null;
};

export type PortalProfile = {
  account: { id: string; email: string; name: string | null };
  customer: {
    id: string;
    display_name: string;
    email: string | null;
    phone: string | null;
    mobile: string | null;
    preferred_channel: string | null;
    anonymized_at: string | null;
  };
  consents: Record<string, { granted: boolean; changed_at: string | null }>;
  deletion_request: { id: string; status: string; requested_at: string } | null;
};

export type ConsentChannel = "email_marketing" | "sms" | "whatsapp" | "phone";

export async function requestPortalMagicLink(email: string, companySlug: string): Promise<void> {
  await apiFetchEnvelope("/portal/auth/magic-link", {
    method: "POST",
    body: JSON.stringify({ email, company_slug: companySlug }),
  });
}

export async function exchangePortalToken(token: string): Promise<PortalSession> {
  const envelope = await apiFetchEnvelope<PortalSession>("/portal/auth/exchange", {
    method: "POST",
    body: JSON.stringify({ token }),
  });

  return envelope.data;
}

export async function fetchPortalSession(): Promise<PortalSession> {
  const envelope = await apiFetchEnvelope<PortalSession>("/portal/session");

  return envelope.data;
}

export async function fetchPortalDashboard(): Promise<PortalDashboard> {
  const envelope = await apiFetchEnvelope<PortalDashboard>("/portal/dashboard");

  return envelope.data;
}

export async function fetchPortalVehicles(): Promise<PortalVehicle[]> {
  const envelope = await apiFetchEnvelope<PortalVehicle[]>("/portal/vehicles");

  return envelope.data;
}

export async function fetchPortalVisits(): Promise<PortalVisit[]> {
  const envelope = await apiFetchEnvelope<PortalVisit[]>("/portal/visits");

  return envelope.data;
}

export async function fetchPortalVehicleTimeline(vehicleId: string): Promise<{
  vehicle: PortalVehicle;
  items: PortalTimelineItem[];
}> {
  const envelope = await apiFetchEnvelope<{
    vehicle: PortalVehicle;
    items: PortalTimelineItem[];
  }>(`/portal/vehicles/${vehicleId}/timeline`);

  return envelope.data;
}

export async function fetchPortalInvoices(): Promise<PortalInvoice[]> {
  const envelope = await apiFetchEnvelope<PortalInvoice[]>("/portal/invoices");

  return envelope.data;
}

export async function fetchPortalSubscriptions(): Promise<PortalSubscription[]> {
  const envelope = await apiFetchEnvelope<PortalSubscription[]>("/portal/subscriptions");

  return envelope.data;
}

export async function cancelPortalSubscription(subscriptionId: string): Promise<{
  message?: string;
}> {
  const response = await apiFetch<{ data?: unknown; message?: string }>(
    `/portal/subscriptions/${subscriptionId}/cancel`,
    { method: "POST" },
  );

  return { message: response.message };
}

export function portalInvoicePdfUrl(invoiceId: string): string {
  const base = process.env.NEXT_PUBLIC_API_URL ?? "/api/v1";

  return `${base.replace(/\/$/, "")}/portal/invoices/${invoiceId}/pdf`;
}

export async function openPortalInvoicePdf(invoiceId: string): Promise<void> {
  const response = await fetch(portalInvoicePdfUrl(invoiceId), {
    credentials: "include",
    headers: { Accept: "application/pdf" },
  });

  if (!response.ok) {
    throw new Error("PDF konnte nicht geladen werden.");
  }

  const blob = await response.blob();
  const objectUrl = URL.createObjectURL(
    new Blob([blob], { type: "application/pdf" }),
  );
  window.open(objectUrl, "_blank", "noopener,noreferrer");
  window.setTimeout(() => URL.revokeObjectURL(objectUrl), 60_000);
}

export async function fetchPortalProfile(): Promise<PortalProfile> {
  const envelope = await apiFetchEnvelope<PortalProfile>("/portal/profile");

  return envelope.data;
}

export async function updatePortalProfile(input: {
  email?: string | null;
  phone?: string | null;
  mobile?: string | null;
  preferred_channel?: string | null;
}): Promise<PortalProfile> {
  const envelope = await apiFetchEnvelope<PortalProfile>("/portal/profile", {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function updatePortalConsent(channel: ConsentChannel, granted: boolean): Promise<PortalProfile["consents"]> {
  const envelope = await apiFetchEnvelope<PortalProfile["consents"]>("/portal/consents", {
    method: "POST",
    body: JSON.stringify({ channel, granted }),
  });

  return envelope.data;
}

export function portalExportUrl(): string {
  const base = process.env.NEXT_PUBLIC_API_URL ?? "/api/v1";

  return `${base.replace(/\/$/, "")}/portal/gdpr/export`;
}

export async function requestPortalDeletion(reason?: string): Promise<void> {
  await apiFetchEnvelope("/portal/gdpr/deletion-request", {
    method: "POST",
    body: JSON.stringify({ reason }),
  });
}

export async function logoutPortal(): Promise<void> {
  await apiFetch("/portal/auth/logout", { method: "POST" });
}

export async function inviteCustomerToPortal(customerId: string): Promise<{ url: string }> {
  const envelope = await apiFetchEnvelope<{ url: string }>(`/customers/${customerId}/portal-invite`, {
    method: "POST",
  });

  return envelope.data;
}

export function formatEuro(cents: number): string {
  return new Intl.NumberFormat("de-DE", {
    style: "currency",
    currency: "EUR",
  }).format(cents / 100);
}
