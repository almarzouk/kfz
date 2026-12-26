import type { WorkOrderStatus } from "@/lib/work-orders/types";

export const WORK_ORDER_STATUS_LABELS: Record<WorkOrderStatus, string> = {
  anfrage: "Anfrage",
  termin_geplant: "Termin",
  fahrzeug_angenommen: "Angenommen",
  diagnose: "Diagnose",
  kva_versendet: "KVA wartet",
  freigabe_erhalten: "Freigabe",
  in_arbeit: "In Arbeit",
  qualitaetskontrolle: "QS",
  fertig_zur_abholung: "Fertig",
  abgeschlossen: "Abgeschlossen",
  storniert: "Storniert",
  abgelehnt: "Abgelehnt",
};

const HAPPY_PATH_ORDER: WorkOrderStatus[] = [
  "anfrage",
  "termin_geplant",
  "fahrzeug_angenommen",
  "diagnose",
  "kva_versendet",
  "freigabe_erhalten",
  "in_arbeit",
  "qualitaetskontrolle",
  "fertig_zur_abholung",
  "abgeschlossen",
];

const DESTRUCTIVE_STATUSES = new Set<WorkOrderStatus>(["storniert", "abgelehnt"]);

export function getWorkOrderStatusLabel(
  status: WorkOrderStatus,
  labels: Partial<Record<WorkOrderStatus, string>> = {},
): string {
  return labels[status] ?? WORK_ORDER_STATUS_LABELS[status] ?? status;
}

/** The vehicle history writes the raw value ("Status: in_arbeit"); people read the label. */
export function readableSummary(summary: string): string {
  const status = summary.match(/^Status: (\w+)$/)?.[1];

  return status ? `Status: ${getWorkOrderStatusLabel(status as WorkOrderStatus)}` : summary;
}

export function sortAllowedStatuses(statuses: WorkOrderStatus[]): WorkOrderStatus[] {
  return [...statuses].sort((left, right) => {
    const leftDestructive = DESTRUCTIVE_STATUSES.has(left);
    const rightDestructive = DESTRUCTIVE_STATUSES.has(right);

    if (leftDestructive !== rightDestructive) {
      return leftDestructive ? 1 : -1;
    }

    return HAPPY_PATH_ORDER.indexOf(left) - HAPPY_PATH_ORDER.indexOf(right);
  });
}

export function isDestructiveStatus(status: WorkOrderStatus): boolean {
  return DESTRUCTIVE_STATUSES.has(status);
}
