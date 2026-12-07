/** de-DE formatting helpers for the admin UI. */
const LOCALE = "de-DE";
const TIME_ZONE = "Europe/Berlin";

const numberFormat = new Intl.NumberFormat(LOCALE);
const currencyFormat = new Intl.NumberFormat(LOCALE, { style: "currency", currency: "EUR" });
const currencyCompact = new Intl.NumberFormat(LOCALE, {
  style: "currency",
  currency: "EUR",
  maximumFractionDigits: 0,
});
const dateFormat = new Intl.DateTimeFormat(LOCALE, { day: "2-digit", month: "2-digit", year: "numeric", timeZone: TIME_ZONE });
const dateTimeFormat = new Intl.DateTimeFormat(LOCALE, {
  day: "2-digit",
  month: "2-digit",
  year: "numeric",
  hour: "2-digit",
  minute: "2-digit",
  timeZone: TIME_ZONE,
});
const shortDateFormat = new Intl.DateTimeFormat(LOCALE, { day: "2-digit", month: "2-digit", timeZone: TIME_ZONE });

const DASH = "–";

export function formatNumber(value: number | null | undefined): string {
  return value === null || value === undefined ? DASH : numberFormat.format(value);
}

export function formatCents(cents: number | null | undefined, options: { compact?: boolean } = {}): string {
  if (cents === null || cents === undefined) {
    return DASH;
  }

  return (options.compact ? currencyCompact : currencyFormat).format(cents / 100);
}

function toDate(value: string | null | undefined): Date | null {
  if (!value) {
    return null;
  }

  const date = new Date(value);

  return Number.isNaN(date.getTime()) ? null : date;
}

export function formatDate(value: string | null | undefined): string {
  const date = toDate(value);

  return date ? dateFormat.format(date) : DASH;
}

export function formatDateTime(value: string | null | undefined): string {
  const date = toDate(value);

  return date ? dateTimeFormat.format(date) : DASH;
}

export function formatShortDate(value: string | null | undefined): string {
  const date = toDate(value);

  return date ? shortDateFormat.format(date) : DASH;
}

export function formatPercent(value: number | null | undefined): string {
  return value === null || value === undefined
    ? DASH
    : `${new Intl.NumberFormat(LOCALE, { maximumFractionDigits: 1 }).format(value)} %`;
}

export function formatBytes(bytes: number | null | undefined): string {
  if (bytes === null || bytes === undefined) {
    return DASH;
  }

  const units = ["B", "KB", "MB", "GB", "TB"];
  let value = bytes;
  let unit = 0;

  while (value >= 1024 && unit < units.length - 1) {
    value /= 1024;
    unit++;
  }

  return `${new Intl.NumberFormat(LOCALE, { maximumFractionDigits: unit === 0 ? 0 : 1 }).format(value)} ${units[unit]}`;
}

const relativeFormat = new Intl.RelativeTimeFormat(LOCALE, { numeric: "auto" });

export function formatRelative(value: string | null | undefined, now: Date = new Date()): string {
  const date = toDate(value);

  if (!date) {
    return DASH;
  }

  const seconds = Math.round((date.getTime() - now.getTime()) / 1000);
  const abs = Math.abs(seconds);

  if (abs < 60) return relativeFormat.format(seconds, "second");
  if (abs < 3600) return relativeFormat.format(Math.round(seconds / 60), "minute");
  if (abs < 86400) return relativeFormat.format(Math.round(seconds / 3600), "hour");
  if (abs < 86400 * 30) return relativeFormat.format(Math.round(seconds / 86400), "day");

  return formatDate(value);
}
