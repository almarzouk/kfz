export function formatCents(cents?: number | null): string {
  if (cents === null || cents === undefined) {
    return "—";
  }

  return new Intl.NumberFormat("de-DE", {
    style: "currency",
    currency: "EUR",
  }).format(cents / 100);
}
