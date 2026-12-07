import { apiFetch, apiFetchEnvelope } from "@/lib/api";

export type DatevAccountMapping = {
  revenue_19: string;
  revenue_7: string;
  revenue_0: string;
  debitor_default: string;
  bank: string;
  cash: string;
};

export type DatevSettings = {
  berater_nr: string;
  mandant_nr: string;
  accounts: DatevAccountMapping;
  locked_periods: Record<string, { exported_at: string; checksum: string }>;
};

export const datevKeys = {
  all: ["datev"] as const,
  settings: () => [...datevKeys.all, "settings"] as const,
};

export async function fetchDatevSettings(): Promise<DatevSettings> {
  return apiFetch<DatevSettings>("/settings/datev");
}

export async function updateDatevSettings(
  input: Pick<DatevSettings, "berater_nr" | "mandant_nr" | "accounts">,
): Promise<DatevSettings> {
  const envelope = await apiFetchEnvelope<DatevSettings>("/settings/datev", {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return envelope.data;
}
