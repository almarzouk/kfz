"use client";

import { useMemo, useRef, useState } from "react";
import { cn } from "../lib/utils";
import { CarOutline } from "../workshop/car-outline";

export type DamageView = "front" | "rear" | "left" | "right" | "top";
export type DamageSeverity = "minor" | "moderate" | "major";

export type DamageMarker = {
  id: string;
  x: number;
  y: number;
  view: DamageView;
  type: string;
  severity: DamageSeverity;
};

export type VehicleDamageMapProps = {
  markers: DamageMarker[];
  onChange: (markers: DamageMarker[]) => void;
  className?: string;
  /** Side shown first. */
  initialView?: DamageView;
};

const VIEWS: { id: DamageView; label: string }[] = [
  { id: "top", label: "Draufsicht" },
  { id: "front", label: "Vorne" },
  { id: "rear", label: "Hinten" },
  { id: "left", label: "Links" },
  { id: "right", label: "Rechts" },
];

const DAMAGE_TYPES = ["Kratzer", "Delle", "Steinschlag", "Rost"] as const;

const SEVERITY_STYLES: Record<DamageSeverity, string> = {
  minor: "bg-amber-400",
  moderate: "bg-brand-500",
  major: "bg-rose-600",
};

const SEVERITY_LABELS: Record<DamageSeverity, string> = { minor: "leicht", moderate: "mittel", major: "schwer" };

function createMarkerId(): string {
  return `dmg_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
}

export function VehicleDamageMap({ markers, onChange, className, initialView = "top" }: VehicleDamageMapProps) {
  const mapRef = useRef<HTMLDivElement>(null);
  const [activeView, setActiveView] = useState<DamageView>(initialView);
  const [pendingType, setPendingType] = useState<(typeof DAMAGE_TYPES)[number]>("Kratzer");
  const [pendingSeverity, setPendingSeverity] = useState<DamageSeverity>("minor");

  const viewMarkers = useMemo(
    () => markers.filter((marker) => marker.view === activeView),
    [activeView, markers],
  );

  function placeMarker(clientX: number, clientY: number) {
    const element = mapRef.current;

    if (!element) {
      return;
    }

    const rect = element.getBoundingClientRect();
    const x = ((clientX - rect.left) / rect.width) * 100;
    const y = ((clientY - rect.top) / rect.height) * 100;

    if (x < 0 || x > 100 || y < 0 || y > 100) {
      return;
    }

    onChange([
      ...markers,
      {
        id: createMarkerId(),
        x: Math.round(x * 100) / 100,
        y: Math.round(y * 100) / 100,
        view: activeView,
        type: pendingType,
        severity: pendingSeverity,
      },
    ]);
  }

  function handleMapClick(event: React.MouseEvent<HTMLDivElement>) {
    placeMarker(event.clientX, event.clientY);
  }

  function removeMarker(id: string) {
    onChange(markers.filter((marker) => marker.id !== id));
  }

  return (
    <div className={cn("space-y-4", className)}>
      <div className="flex flex-wrap gap-2">
        {VIEWS.map((view) => (
          <button
            key={view.id}
            type="button"
            onClick={() => setActiveView(view.id)}
            className={cn(
              "min-h-11 rounded-md px-3.5 py-2 text-sm font-semibold transition-colors",
              activeView === view.id
                ? "bg-slate-800 text-white"
                : "bg-slate-100 text-slate-700 hover:bg-slate-200",
            )}
            aria-pressed={activeView === view.id}
          >
            {view.label}
          </button>
        ))}
      </div>

      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <label className="block text-sm font-semibold text-slate-800">
          Schadenstyp
          <select
            className="mt-1.5 min-h-11 w-full rounded-lg border border-slate-400 bg-white px-3 text-base font-normal sm:text-[15px]"
            value={pendingType}
            onChange={(event) => setPendingType(event.target.value as (typeof DAMAGE_TYPES)[number])}
          >
            {DAMAGE_TYPES.map((type) => (
              <option key={type} value={type}>
                {type}
              </option>
            ))}
          </select>
        </label>
        <label className="block text-sm font-semibold text-slate-800">
          Schweregrad
          <select
            className="mt-1.5 min-h-11 w-full rounded-lg border border-slate-400 bg-white px-3 text-base font-normal sm:text-[15px]"
            value={pendingSeverity}
            onChange={(event) => setPendingSeverity(event.target.value as DamageSeverity)}
          >
            <option value="minor">Leicht</option>
            <option value="moderate">Mittel</option>
            <option value="major">Schwer</option>
          </select>
        </label>
      </div>

      <div
        ref={mapRef}
        role="button"
        tabIndex={0}
        onClick={handleMapClick}
        className="concrete relative aspect-[2/1] max-h-80 w-full cursor-crosshair touch-manipulation overflow-hidden rounded-xl"
        aria-label={`Tippen, um Schaden zu setzen: ${VIEWS.find((view) => view.id === activeView)?.label}`}
      >
        <CarOutline view={activeView} className="pointer-events-none absolute inset-[7%] h-[86%] w-[86%]" />
        {viewMarkers.map((marker) => (
          <span
            key={marker.id}
            className={cn(
              "pointer-events-none absolute h-6 w-6 -translate-x-1/2 -translate-y-1/2 rounded-full border-[3px] border-white shadow-[0_0_0_2px_#1c2120]",
              SEVERITY_STYLES[marker.severity],
            )}
            style={{ left: `${marker.x}%`, top: `${marker.y}%` }}
            title={`${marker.type} (${SEVERITY_LABELS[marker.severity]})`}
          />
        ))}
        <p className="pointer-events-none absolute bottom-2 left-0 right-0 text-center text-[13px] font-medium text-slate-700">
          Tippen, um Schaden zu setzen
        </p>
      </div>

      {markers.length > 0 ? (
        <ul className="space-y-2 text-sm">
          {markers.map((marker) => (
            <li
              key={marker.id}
              className="flex min-h-11 items-center justify-between gap-2 rounded-lg bg-slate-100 px-3 py-1"
            >
              <span>
                {marker.type}, {SEVERITY_LABELS[marker.severity]}, {VIEWS.find((view) => view.id === marker.view)?.label}
              </span>
              <button
                type="button"
                className="min-h-11 min-w-11 rounded-lg px-2 text-sm font-semibold text-rose-600 hover:bg-rose-50"
                onClick={() => removeMarker(marker.id)}
              >
                Entfernen
              </button>
            </li>
          ))}
        </ul>
      ) : null}
    </div>
  );
}
