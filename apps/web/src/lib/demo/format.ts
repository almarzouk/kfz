export function formatEuro(cents: number): string {
  return new Intl.NumberFormat("de-DE", { style: "currency", currency: "EUR" }).format(cents / 100);
}

export function formatLimit(value: number | null | undefined, unit: string): string {
  return `${value === null || value === undefined ? "Unbegrenzt" : value.toLocaleString("de-DE")} ${unit}`;
}
