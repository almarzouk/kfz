"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { ActionLink, RecordHeader } from "@/components/layout/record-header";
import { VehicleDocuments } from "@/components/vehicles/vehicle-documents";
import { VehicleHuPanel } from "@/components/vehicles/vehicle-hu-panel";
import { VehicleServiceSchedulesPanel } from "@/components/vehicles/vehicle-service-schedules-panel";
import { VehicleTimeline } from "@/components/vehicles/vehicle-timeline";
import { VehicleForm } from "@/components/vehicles/vehicle-form";
import { useRecordMileage, useVehicle } from "@/lib/vehicles/hooks";

type VehicleDetailShellProps = {
  vehicleId: string;
};

export function VehicleDetailShell({ vehicleId }: VehicleDetailShellProps) {
  const router = useRouter();
  const { data: vehicle, isLoading, isError } = useVehicle(vehicleId);
  const recordMileage = useRecordMileage(vehicleId);
  const [kmInput, setKmInput] = useState("");
  const [mileageWarning, setMileageWarning] = useState<string | null>(null);
  const [editing, setEditing] = useState(false);

  if (isLoading) {
    return <p className="px-6 py-8 text-sm text-slate-500">Lade Fahrzeug…</p>;
  }

  if (isError || !vehicle) {
    return (
      <h1 className="text-xl font-extrabold text-red-700">Fahrzeug nicht gefunden.</h1>
    );
  }

  const title =
    [vehicle.brand, vehicle.model].filter(Boolean).join(" ") || "Fahrzeug";

  async function handleMileageSubmit() {
    const km = Number(kmInput);

    if (!Number.isFinite(km) || km < 0) return;

    const result = await recordMileage.mutateAsync(km);
    setMileageWarning(result.meta?.warning ?? null);
    setKmInput("");
  }

  return (
    <div className="space-y-5">
      <RecordHeader
        title={vehicle.plate}
        car={{ model: title, color: vehicle.color, plate: vehicle.plate }}
        facts={[
          title,
          <Link key="customer" href={`/kunden/${vehicle.customer_id}`}>
            {vehicle.customer_display_name ?? "Kunde öffnen"}
          </Link>,
          vehicle.latest_mileage_km ? `${vehicle.latest_mileage_km.toLocaleString("de-DE")} km` : null,
        ]}
        actions={
          <>
            <Button variant="secondary" onClick={() => setEditing((value) => !value)}>
              {editing ? "Bearbeiten abbrechen" : "Bearbeiten"}
            </Button>
            <Can permission="inspections.perform">
              <ActionLink href={`/annahme?vehicle_id=${vehicle.id}&customer_id=${vehicle.customer_id}`}>Fahrzeug annehmen</ActionLink>
            </Can>
          </>
        }
      />

      <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div className="space-y-5">
          <section className="rounded-xl bg-white p-6">
            {editing ? (
              <VehicleForm
                initial={vehicle}
                onSuccess={() => setEditing(false)}
              />
            ) : (
              <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <dt className="text-[13px] text-slate-500">
                    HSN / TSN
                  </dt>
                  <dd className="tabular-nums text-slate-900">
                    {[vehicle.hsn, vehicle.tsn].filter(Boolean).join(" / ") ||
                      "–"}
                  </dd>
                </div>
                <div>
                  <dt className="text-[13px] text-slate-500">FIN</dt>
                  <dd className="tabular-nums text-slate-900">
                    {vehicle.vin ?? "–"}
                  </dd>
                </div>
                <div>
                  <dt className="text-[13px] text-slate-500">Variante</dt>
                  <dd>{vehicle.variant ?? "–"}</dd>
                </div>
                <div>
                  <dt className="text-[13px] text-slate-500">
                    Nächste HU
                  </dt>
                  <dd>{vehicle.hu_due?.label ?? vehicle.next_hu_at ?? "–"}</dd>
                </div>
                <div className="sm:col-span-2">
                  <dt className="text-[13px] text-slate-500">Notizen</dt>
                  <dd className="whitespace-pre-wrap text-slate-700">
                    {vehicle.notes ?? "–"}
                  </dd>
                </div>
              </dl>
            )}
          </section>

          <VehicleTimeline vehicleId={vehicleId} />
        </div>

        <section className="space-y-4">
          <VehicleHuPanel vehicle={vehicle} />
          <VehicleServiceSchedulesPanel vehicleId={vehicleId} />

          <VehicleDocuments vehicleId={vehicleId} />
          <div className="rounded-xl bg-white p-4">
            <h2 className="font-semibold text-slate-900">Kilometerstand</h2>
            <p className="mt-1 text-sm text-slate-600">
              Aktuell:{" "}
              {vehicle.latest_mileage_km
                ? `${vehicle.latest_mileage_km.toLocaleString("de-DE")} km`
                : "noch nicht erfasst"}
            </p>
            <div className="mt-3 flex gap-2">
              <Input
                type="number"
                min={0}
                placeholder="km"
                value={kmInput}
                onChange={(event) => setKmInput(event.target.value)}
              />
              <Button
                type="button"
                disabled={recordMileage.isPending}
                onClick={handleMileageSubmit}
              >
                Erfassen
              </Button>
            </div>
            {mileageWarning ? (
              <p className="mt-2 text-sm text-amber-700">{mileageWarning}</p>
            ) : null}
          </div>

          <div className="rounded-xl bg-white p-4">
            <h2 className="font-semibold text-slate-900">Kunde</h2>
            <p className="mt-1 text-sm text-slate-600">
              {vehicle.customer_display_name}
            </p>
            <Button
              className="mt-3"
              variant="outline"
              size="sm"
              onClick={() =>
                router.push(`/kunden/${vehicle.customer_id}?tab=vehicles`)
              }
            >
              Zum Kunden
            </Button>
          </div>
        </section>
      </div>
    </div>
  );
}
