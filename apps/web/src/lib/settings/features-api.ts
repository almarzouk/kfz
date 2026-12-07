import { apiFetch, apiFetchEnvelope } from "@/lib/api";

export type FeatureFlagSource = "kill_switch" | "override" | "plan" | "default";

export type FeatureFlagItem = {
  key: string;
  label: string;
  description: string;
  enabled: boolean;
  source: FeatureFlagSource;
  plan_enabled: boolean | null;
  required_plan: string | null;
  has_override: boolean;
  locked: boolean;
  can_toggle: boolean;
};

export type FeatureSettings = {
  plan_key: string | null;
  features: FeatureFlagItem[];
};

export const featureSettingsKeys = {
  all: ["settings", "features"] as const,
};

export async function fetchFeatureSettings(): Promise<FeatureSettings> {
  return apiFetch<FeatureSettings>("/settings/features");
}

export async function updateFeatureFlag(input: {
  feature: string;
  enabled: boolean | null;
}): Promise<FeatureSettings> {
  const envelope = await apiFetchEnvelope<FeatureSettings>("/settings/features", {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return envelope.data;
}
