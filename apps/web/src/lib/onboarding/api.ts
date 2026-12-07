import { apiFetch } from "@/lib/api";
import type { MeOnboarding } from "@/lib/auth/types";

export interface OnboardingDetail extends MeOnboarding {
  data: Record<string, unknown>;
}

export interface WorkshopDataInput {
  name: string;
  legal_name?: string;
  phone?: string;
  email?: string;
  website?: string;
  address?: {
    street?: string;
    postal_code?: string;
    city?: string;
  };
}

export interface OpeningHoursInput {
  mon?: [string, string] | null;
  tue?: [string, string] | null;
  wed?: [string, string] | null;
  thu?: [string, string] | null;
  fri?: [string, string] | null;
  sat?: [string, string] | null;
  sun?: [string, string] | null;
}

export interface OnboardingUpdateInput {
  workshop_data?: WorkshopDataInput;
  logo?: { url?: string; skipped?: boolean };
  opening_hours?: OpeningHoursInput;
  tax_number?: {
    tax_number?: string;
    vat_id?: string;
    is_kleinunternehmer?: boolean;
  };
  invite_team?: {
    emails?: string[];
    skipped?: boolean;
  };
}

export const onboardingKeys = {
  detail: ["onboarding"] as const,
};

export async function fetchOnboarding(): Promise<OnboardingDetail> {
  return apiFetch<OnboardingDetail>("/onboarding", { skipCsrf: true });
}

export async function updateOnboarding(
  input: OnboardingUpdateInput,
): Promise<OnboardingDetail> {
  return apiFetch<OnboardingDetail>("/onboarding", {
    method: "PATCH",
    body: JSON.stringify(input),
  });
}
