"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useMemo, useState } from "react";
import { Badge, Button, Input, Label } from "@werkstattos/ui";
import {
  useCompleteWorkOrder,
  useWorkOrderCompletionPreview,
} from "@/lib/services/hooks";
import { useWorkOrder } from "@/lib/work-orders/hooks";

type WorkOrderCompletionScreenProps = {
  workOrderId: string;
};

export function WorkOrderCompletionScreen({
  workOrderId,
}: WorkOrderCompletionScreenProps) {
  const router = useRouter();
  const { data: order, isLoading: orderLoading } = useWorkOrder(workOrderId);
  const { data: preview, isLoading: previewLoading } =
    useWorkOrderCompletionPreview(workOrderId);
  const completeWorkOrder = useCompleteWorkOrder(workOrderId);

  const [selectedTypes, setSelectedTypes] = useState<string[]>([]);
  const [today] = useState(() => new Date().toISOString().slice(0, 10));
  const [performedAt, setPerformedAt] = useState(today);
  const [mileageKm, setMileageKm] = useState("");

  const detectedTypes = useMemo(
    () =>
      preview?.detected_service_types.map((entry) => entry.service_type) ?? [],
    [preview],
  );

  // Preselect the detected service types whenever a new preview arrives.
  const [syncedDetectedTypes, setSyncedDetectedTypes] = useState<string[]>([]);
  if (detectedTypes !== syncedDetectedTypes) {
    setSyncedDetectedTypes(detectedTypes);
    if (detectedTypes.length > 0) {
      setSelectedTypes(detectedTypes);
    }
  }

  // An emptied date field falls back to today.
  if (!performedAt) {
    setPerformedAt(today);
  }

  if (orderLoading || previewLoading) {
    return <p className="px-6 py-8 text-sm text-slate-500">Lade Abschluss…</p>;
  }

  if (!order || !preview) {
    return (
      <p className="px-6 py-8 text-sm text-red-600">Auftrag nicht gefunden.</p>
    );
  }

  if (order.status !== "fertig_zur_abholung") {
    return (
      <div className="px-6 py-8">
        <p className="text-sm text-slate-600">
          Abschluss ist nur für Aufträge im Status „Fertig zur Abholung“
          möglich.
        </p>
        <Link
          href={`/auftraege/${order.id}`}
          className="mt-3 inline-block text-sm text-brand-700 hover:underline"
        >
          ← Zurück zum Auftrag
        </Link>
      </div>
    );
  }

  function toggleType(type: string) {
    setSelectedTypes((current) =>
      current.includes(type)
        ? current.filter((value) => value !== type)
        : [...current, type],
    );
  }

  async function handleComplete() {
    await completeWorkOrder.mutateAsync({
      service_types: selectedTypes,
      performed_at: performedAt || undefined,
      mileage_km: mileageKm ? Number(mileageKm) : undefined,
    });

    router.push(`/auftraege/${workOrderId}`);
  }

  return (
    <div className="flex h-full flex-col">
      <div className="border-b border-slate-200 bg-white px-6 py-4">
        <Link
          href={`/auftraege/${order.id}`}
          className="text-sm text-brand-700 hover:underline"
        >
          ← Auftrag {order.number}
        </Link>
        <h1 className="mt-2 text-xl font-semibold text-slate-900">
          Auftrag abschließen
        </h1>
        <p className="text-sm text-slate-600">
          Servicearten bestätigen und Wartungsplan aktualisieren.
        </p>
      </div>

      <div className="mx-auto w-full max-w-2xl space-y-6">
        {preview.nudge_no_services ? (
          <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Keine Serviceart automatisch erkannt. Bitte mindestens eine
            Serviceart auswählen, damit Erinnerungen und Automatisierungen
            funktionieren.
          </div>
        ) : null}

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="font-semibold text-slate-900">
            Erkannte Servicearten
          </h2>
          {preview.detected_service_types.length > 0 ? (
            <ul className="mt-3 space-y-2 text-sm text-slate-700">
              {preview.detected_service_types.map((entry) => (
                <li
                  key={entry.service_type}
                  className="flex items-center gap-2"
                >
                  <Badge variant="secondary">{entry.label}</Badge>
                  <span className="text-slate-500">
                    {entry.source === "tenant_mapping"
                      ? "Eigene Zuordnung"
                      : "Standard"}
                  </span>
                </li>
              ))}
            </ul>
          ) : (
            <p className="mt-3 text-sm text-slate-500">
              Keine Vorschläge aus den Positionen.
            </p>
          )}
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="font-semibold text-slate-900">
            Servicearten bestätigen
          </h2>
          <div className="mt-4 grid gap-2 sm:grid-cols-2">
            {preview.allowed_service_types.map((type) => {
              const checked = selectedTypes.includes(type.value);

              return (
                <label
                  key={type.value}
                  className={`flex cursor-pointer items-center gap-3 rounded-lg border px-3 py-2 text-sm ${
                    checked
                      ? "border-brand-300 bg-brand-50 text-brand-900"
                      : "border-slate-200 bg-white text-slate-700"
                  }`}
                >
                  <input
                    type="checkbox"
                    checked={checked}
                    onChange={() => toggleType(type.value)}
                    className="size-4 rounded border-slate-300"
                  />
                  {type.label}
                </label>
              );
            })}
          </div>
        </section>

        <section className="rounded-xl border border-slate-200 bg-white p-4">
          <h2 className="font-semibold text-slate-900">Abschlussdaten</h2>
          <div className="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
              <Label htmlFor="performed_at">Durchgeführt am</Label>
              <Input
                id="performed_at"
                type="date"
                value={performedAt}
                onChange={(event) => setPerformedAt(event.target.value)}
              />
            </div>
            <div>
              <Label htmlFor="mileage_km">Kilometerstand</Label>
              <Input
                id="mileage_km"
                type="number"
                min={0}
                placeholder="km"
                value={mileageKm}
                onChange={(event) => setMileageKm(event.target.value)}
              />
            </div>
          </div>
        </section>

        <div className="flex flex-wrap gap-3">
          <Button
            type="button"
            disabled={completeWorkOrder.isPending}
            onClick={handleComplete}
          >
            Auftrag abschließen
          </Button>
          <Button
            type="button"
            variant="outline"
            onClick={() => router.push(`/auftraege/${order.id}`)}
          >
            Abbrechen
          </Button>
        </div>
      </div>
    </div>
  );
}
