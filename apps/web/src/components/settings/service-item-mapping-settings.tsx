"use client";

import { useState } from "react";
import { Button, Input, Select } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { useServiceItemMappings, useUpdateServiceItemMappings } from "@/lib/services/hooks";
import type { ServiceItemMapping } from "@/lib/services/types";

export function ServiceItemMappingSettings() {
  const { data, isLoading } = useServiceItemMappings();
  const updateMappings = useUpdateServiceItemMappings();
  const [rows, setRows] = useState<ServiceItemMapping[]>([]);

  // Load the fetched mappings into the editable rows whenever new mappings arrive.
  const [syncedMappings, setSyncedMappings] = useState<ServiceItemMapping[] | undefined>(undefined);
  if (data?.mappings && data.mappings !== syncedMappings) {
    setSyncedMappings(data.mappings);
    setRows(data.mappings);
  }

  if (isLoading || !data) {
    return <p className="text-sm text-slate-500">Lade Service-Zuordnungen…</p>;
  }

  function updateRow(index: number, patch: Partial<ServiceItemMapping>) {
    setRows((current) =>
      current.map((row, rowIndex) => (rowIndex === index ? { ...row, ...patch } : row)),
    );
  }

  function addRow() {
    const fallbackType = data?.service_types[0]?.value ?? "inspection";

    setRows((current) => [...current, { pattern: "", service_type: fallbackType }]);
  }

  function removeRow(index: number) {
    setRows((current) => current.filter((_, rowIndex) => rowIndex !== index));
  }

  async function handleSave() {
    await updateMappings.mutateAsync(rows.filter((row) => row.pattern.trim() !== ""));
  }

  return (
    <Can permission="settings.manage">
      <div className="space-y-4">
        <p className="text-sm text-slate-600">
          Positionstitel aus Aufträgen werden anhand dieser Muster einer Serviceart zugeordnet.
          Standardmuster (z. B. „Ölwechsel“) sind bereits hinterlegt.
        </p>

        <div className="space-y-3">
          {rows.map((row, index) => (
            <div key={`${index}-${row.pattern}`} className="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_1fr_auto]">
              <Input
                placeholder="Positionstitel enthält…"
                value={row.pattern}
                onChange={(event) => updateRow(index, { pattern: event.target.value })}
              />
              <Select
                value={row.service_type}
                onChange={(event) => updateRow(index, { service_type: event.target.value })}
              >
                {data.service_types.map((type) => (
                  <option key={type.value} value={type.value}>
                    {type.label}
                  </option>
                ))}
              </Select>
              <Button type="button" variant="outline" onClick={() => removeRow(index)}>
                Entfernen
              </Button>
            </div>
          ))}
        </div>

        <div className="flex flex-wrap gap-2">
          <Button type="button" variant="outline" onClick={addRow}>
            Zuordnung hinzufügen
          </Button>
          <Button type="button" disabled={updateMappings.isPending} onClick={handleSave}>
            Speichern
          </Button>
        </div>
      </div>
    </Can>
  );
}
