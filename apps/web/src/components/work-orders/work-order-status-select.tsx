"use client";

import { useMemo, useState } from "react";
import { Button, Label, Select } from "@werkstattos/ui";
import { useStatusTransitions } from "@/lib/work-orders/hooks";
import {
  getWorkOrderStatusLabel,
  isDestructiveStatus,
  sortAllowedStatuses,
} from "@/lib/work-orders/status-labels";
import type { WorkOrderStatus } from "@/lib/work-orders/types";

type WorkOrderStatusSelectProps = {
  current: WorkOrderStatus;
  currentLabel?: string | null;
  allowed: WorkOrderStatus[];
  onSelect: (status: WorkOrderStatus) => void;
  disabled?: boolean;
};

export function WorkOrderStatusSelect({
  current,
  currentLabel,
  allowed,
  onSelect,
  disabled = false,
}: WorkOrderStatusSelectProps) {
  const { data: transitions } = useStatusTransitions();
  const [selectedStatus, setSelectedStatus] = useState<WorkOrderStatus>(current);

  // Follow the current status when it changes from outside.
  const [syncedCurrent, setSyncedCurrent] = useState(current);
  if (syncedCurrent !== current) {
    setSyncedCurrent(current);
    setSelectedStatus(current);
  }

  const labelMap = useMemo(() => {
    const map: Partial<Record<WorkOrderStatus, string>> = {};

    for (const entry of transitions?.board_statuses ?? []) {
      map[entry.value] = entry.label;
    }

    return map;
  }, [transitions?.board_statuses]);

  const nextStatuses = useMemo(() => sortAllowedStatuses(allowed), [allowed]);

  const dropdownOptions = useMemo(() => {
    const options = [current, ...nextStatuses.filter((status) => status !== current)];

    return options;
  }, [current, nextStatuses]);

  const resolvedCurrentLabel = currentLabel ?? getWorkOrderStatusLabel(current, labelMap);
  const hasChanges = selectedStatus !== current;

  function handleApply() {
    if (!hasChanges) {
      return;
    }

    if (isDestructiveStatus(selectedStatus)) {
      const label = getWorkOrderStatusLabel(selectedStatus, labelMap);
      const confirmed = window.confirm(
        `Auftrag wirklich auf „${label}" setzen? Dieser Schritt kann den Ablauf beeinflussen.`,
      );

      if (!confirmed) {
        setSelectedStatus(current);
        return;
      }
    }

    onSelect(selectedStatus);
  }

  if (nextStatuses.length === 0) {
    return (
      <div className="space-y-2">
        <Label htmlFor="order-status">Status</Label>
        <Select id="order-status" value={current} disabled className="bg-slate-50">
          <option value={current}>{resolvedCurrentLabel}</option>
        </Select>
        <p className="text-[13px] text-slate-500">Keine weiteren Statuswechsel möglich.</p>
      </div>
    );
  }

  return (
    <div className="space-y-3">
      <div className="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
        <div className="space-y-2">
          <Label htmlFor="order-status">Status</Label>
          <Select
            id="order-status"
            value={selectedStatus}
            disabled={disabled}
            onChange={(event) => setSelectedStatus(event.target.value as WorkOrderStatus)}
          >
            {dropdownOptions.map((status) => {
              const label = getWorkOrderStatusLabel(status, labelMap);
              const isCurrent = status === current;

              return (
                <option key={status} value={status}>
                  {isCurrent ? `${label} (aktuell)` : label}
                </option>
              );
            })}
          </Select>
        </div>

        <Button
          type="button"
          className="w-full sm:w-auto"
          disabled={disabled || !hasChanges}
          onClick={handleApply}
        >
          Übernehmen
        </Button>
      </div>

      <p className="text-[13px] text-slate-500">
        Aktuell: {resolvedCurrentLabel}. Weitere erlaubte Schritte stehen in der Liste.
      </p>
    </div>
  );
}
