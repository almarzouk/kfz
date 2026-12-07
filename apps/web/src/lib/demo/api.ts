import { apiFetch } from "@/lib/api";
import {
  hasErrors,
  validateDemoCard,
  type DemoCardErrors,
  type DemoCardInput,
} from "@/lib/demo/card-validation";

export type DemoSmsType = "appointment_reminder" | "vehicle_ready" | "template";

export type DemoSmsRequest = {
  type: DemoSmsType;
  customer_id?: string;
  appointment_id?: string;
  vehicle_id?: string;
  template_key?: string;
};

export type DemoSms = {
  to: string;
  text: string;
  sender: string;
  type: DemoSmsType;
  template_key: string | null;
  characters: number;
  segments: number;
};

export type DemoPlanFeature = { key: string; label: string; description: string };

export type DemoPlan = {
  key: string;
  name: string;
  price_monthly_cents: number;
  price_yearly_cents: number;
  limits: Record<string, number | null>;
  features: DemoPlanFeature[];
};

export type DemoPlans = { current_plan: string | null; plans: DemoPlan[] };

export type DemoCheckoutResult = {
  demo: true;
  message: string;
  cycle: "monthly" | "yearly";
  plan: DemoPlan;
};

export const demoKeys = {
  plans: ["demo", "plans"] as const,
};

/** Renders an SMS on the server without sending it (demo login only). */
export async function previewDemoSms(input: DemoSmsRequest): Promise<DemoSms> {
  const body = await apiFetch<{ demo_sms: DemoSms }>("/demo/sms/preview", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return body.demo_sms;
}

export async function fetchDemoPlans(): Promise<DemoPlans> {
  return apiFetch<DemoPlans>("/demo/plans");
}

/**
 * Simulated checkout. Takes only the plan key by design: the request body is
 * built here from that single value, so card data cannot end up in it.
 */
export async function simulateDemoCheckout(planKey: string): Promise<DemoCheckoutResult> {
  return apiFetch<DemoCheckoutResult>("/demo/checkout", {
    method: "POST",
    body: JSON.stringify({ plan: planKey }),
  });
}

export type DemoCheckoutSubmit =
  | { ok: true; result: DemoCheckoutResult }
  | { ok: false; errors: DemoCardErrors };

/**
 * Validates the card locally and, if it passes, runs the simulated checkout.
 * The card values are only read for validation — never sent or stored.
 */
export async function submitDemoCheckout(
  planKey: string,
  card: DemoCardInput,
  now: Date = new Date(),
): Promise<DemoCheckoutSubmit> {
  const errors = validateDemoCard(card, now);

  if (hasErrors(errors)) {
    return { ok: false, errors };
  }

  return { ok: true, result: await simulateDemoCheckout(planKey) };
}
