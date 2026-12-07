"use client";

import { useState } from "react";
import { Badge, Button, Input } from "@werkstattos/ui";
import { huStatusVariant } from "@/components/vehicles/vehicle-timeline";
import { useUpdateVehicle } from "@/lib/vehicles/hooks";
import type { Vehicle } from "@/lib/vehicles/types";

type VehicleHuPanelProps = {
  vehicle: Vehicle;
};

export function VehicleHuPanel({ vehicle }: VehicleHuPanelProps) {
  const updateVehicle = useUpdateVehicle(vehicle.id);
  const [editing, setEditing] = useState(false);
  const [dateValue, setDateValue] = useState(vehicle.next_hu_at ?? "");

  async function handleSave() {
    await updateVehicle.mutateAsync({
      next_hu_at: dateValue || undefined,
    });
    setEditing(false);
  }

  const huDue = vehicle.hu_due;

  return (
    <div className="rounded-xl border border-slate-200 bg-white p-4">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h2 className="font-semibold text-slate-900">Hauptuntersuchung (HU)</h2>
          <p className="mt-1 text-sm text-slate-600">
            Nächster Termin und Fälligkeitsstatus.
          </p>
        </div>
        {huDue ? (
          <Badge variant={huStatusVariant(huDue.status)}>{huDue.label}</Badge>
        ) : null}
      </div>

      {editing ? (
        <div className="mt-4 space-y-3">
          <Input
            type="date"
            value={dateValue}
            onChange={(event) => setDateValue(event.target.value)}
          />
          <div className="flex gap-2">
            <Button
              type="button"
              size="sm"
              disabled={updateVehicle.isPending}
              onClick={handleSave}
            >
              Speichern
            </Button>
            <Button
              type="button"
              size="sm"
              variant="outline"
              onClick={() => {
                setDateValue(vehicle.next_hu_at ?? "");
                setEditing(false);
              }}
            >
              Abbrechen
            </Button>
          </div>
        </div>
      ) : (
        <div className="mt-4 flex items-center justify-between gap-3">
          <p className="text-sm text-slate-700">
            {vehicle.next_hu_at
              ? new Intl.DateTimeFormat("de-DE", { dateStyle: "long" }).format(
                  new Date(vehicle.next_hu_at),
                )
              : "Noch kein HU-Termin hinterlegt"}
          </p>
          <Button type="button" size="sm" variant="outline" onClick={() => setEditing(true)}>
            Bearbeiten
          </Button>
        </div>
      )}
    </div>
  );
}
