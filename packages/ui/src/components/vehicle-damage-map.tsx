"use client";

import { useMemo, useRef, useState } from "react";
import { cn } from "../lib/utils";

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
  moderate: "bg-orange-500",
  major: "bg-rose-500",
};

function createMarkerId(): string {
  return `dmg_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
}

export function VehicleDamageMap({ markers, onChange, className }: VehicleDamageMapProps) {
  const mapRef = useRef<HTMLDivElement>(null);
  const [activeView, setActiveView] = useState<DamageView>("top");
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

  function handleMapTouch(event: React.TouchEvent<HTMLDivElement>) {
    const touch = event.changedTouches[0];

    if (!touch) {
      return;
    }

    placeMarker(touch.clientX, touch.clientY);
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
              "min-h-11 rounded-lg border px-3 py-2 text-sm font-medium transition",
              activeView === view.id
                ? "border-brand-500 bg-brand-50 text-brand-700"
                : "border-slate-200 bg-white text-slate-600",
            )}
          >
            {view.label}
          </button>
        ))}
      </div>

      <div className="grid gap-3 sm:grid-cols-2">
        <label className="block text-sm font-medium text-slate-700">
          Schadenstyp
          <select
            className="mt-1.5 min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm"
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
        <label className="block text-sm font-medium text-slate-700">
          Schweregrad
          <select
            className="mt-1.5 min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm"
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
        onTouchEnd={handleMapTouch}
        className="relative h-56 w-full overflow-hidden rounded-xl border border-slate-300 bg-gradient-to-b from-slate-50 to-indigo-50 touch-manipulation"
        aria-label={`Schaden auf ${activeView} markieren`}
      >
        <div className="pointer-events-none absolute inset-x-12 inset-y-10 rounded-[28px] border-2 border-slate-400/80 bg-white/40" />
        {viewMarkers.map((marker) => (
          <span
            key={marker.id}
            className={cn(
              "pointer-events-none absolute h-4 w-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white",
              SEVERITY_STYLES[marker.severity],
            )}
            style={{ left: `${marker.x}%`, top: `${marker.y}%` }}
            title={`${marker.type} (${marker.severity})`}
          />
        ))}
        <p className="pointer-events-none absolute bottom-2 left-0 right-0 text-center text-xs text-slate-500">
          Tippen, um Schaden zu setzen
        </p>
      </div>

      {markers.length > 0 ? (
        <ul className="space-y-2 text-sm">
          {markers.map((marker) => (
            <li
              key={marker.id}
              className="flex min-h-11 items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2"
            >
              <span>
                {marker.type} · {marker.view} · {marker.x}% / {marker.y}%
              </span>
              <button
                type="button"
                className="min-h-11 min-w-11 rounded-lg text-sm font-medium text-rose-600 hover:bg-rose-50"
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
