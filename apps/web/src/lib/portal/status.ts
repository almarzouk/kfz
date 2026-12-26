import type { PortalInvoice } from "@/lib/portal/api";

const INVOICE_STATUS: Record<string, string> = {
  finalized: "offen",
  sent: "offen",
  partially_paid: "teilweise bezahlt",
  paid: "bezahlt",
  overdue: "überfällig",
  cancelled: "storniert",
};

export const invoiceStatus = (status: string) => INVOICE_STATUS[status] ?? status;

const OPEN = new Set(["finalized", "sent", "partially_paid", "overdue"]);

export const isOpenInvoice = (invoice: PortalInvoice) => invoice.type === "invoice" && OPEN.has(invoice.status);

const SUBSCRIPTION_STATUS: Record<string, string> = {
  active: "läuft",
  paused: "pausiert",
  past_due: "Zahlung offen",
  cancelled: "gekündigt",
  ended: "beendet",
};

export const subscriptionStatus = (status: string) => SUBSCRIPTION_STATUS[status] ?? status;

export const portalDate = (value: string | null | undefined, options?: Intl.DateTimeFormatOptions) =>
  value
    ? new Date(value.length === 10 ? `${value}T12:00:00` : value).toLocaleDateString(
        "de-DE",
        options ?? { day: "numeric", month: "long", year: "numeric", timeZone: "Europe/Berlin" },
      )
    : "–";
