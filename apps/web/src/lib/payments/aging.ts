/** Age of unpaid invoices, the same words and colours on the dashboard and under Zahlungen. */
export const AGING_BUCKETS = ["current", "days_1_30", "days_31_60", "days_61_90", "days_90_plus"] as const;
export type AgingBucket = (typeof AGING_BUCKETS)[number];

/** Not due yet is blue, then darker the longer the money is missing. */
export const AGING: Record<AgingBucket, { label: string; color: string }> = {
  current: { label: "Noch nicht fällig", color: "#2f7cb0" },
  days_1_30: { label: "1 bis 30 Tage überfällig", color: "#f0a07a" },
  days_31_60: { label: "31 bis 60 Tage überfällig", color: "#e0703c" },
  days_61_90: { label: "61 bis 90 Tage überfällig", color: "#b8401c" },
  days_90_plus: { label: "Über 90 Tage überfällig", color: "#7a2110" },
};
