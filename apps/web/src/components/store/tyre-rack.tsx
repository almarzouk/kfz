"use client";

import { useMemo } from "react";

export type TyreSet = {
  id: string;
  season: string;
  wheels?: { position: string; tread_mm?: number | null }[] | null;
  location_code: string | null;
  label_token: string;
  stored_at: string | null;
  status: string;
  vehicle?: { id: string; plate: string | null };
  customer?: { id: string; name: string | null };
};

export const seasonLabel = (season: string) => (season === "winter" ? "Winterräder" : "Sommerräder");

/** Thinnest tyre of the set in mm; below 3 mm the customer needs new ones. */
export function thinnest(set: TyreSet): number | null {
  const depths = (set.wheels ?? []).flatMap((wheel) => (wheel.tread_mm == null ? [] : [Number(wheel.tread_mm)]));

  return depths.length ? Math.min(...depths) : null;
}

function Tyres({ worn }: { worn: boolean }) {
  return (
    <svg viewBox="0 0 72 40" aria-hidden>
      {[12, 28, 44, 60].map((x) => (
        <g key={x}>
          <rect x={x - 7} y="2" width="14" height="36" rx="4" fill="#1c2120" />
          <path d={`M${x - 3.500} 4v32M${x} 4v32M${x + 3.500} 4v32`} stroke={worn ? "#f2b600" : "#59625f"} strokeWidth="1.500" strokeDasharray="3.500 1.500" />
        </g>
      ))}
    </svg>
  );
}

/** The racks from the front, one compartment per place number. */
export function TyreRack({ sets, picked, onPick }: { sets: TyreSet[]; picked: string; onPick: (id: string) => void }) {
  const racks = useMemo(() => {
    const byRack = new Map<string, Map<number, TyreSet>>();
    for (const set of sets) {
      const match = /^(.*?)[\s-]*(\d+)$/.exec(set.location_code ?? "");
      if (!match) continue;
      const rack = byRack.get(match[1]) ?? new Map<number, TyreSet>();
      rack.set(Number(match[2]), set);
      byRack.set(match[1], rack);
    }

    return [...byRack]
      .sort(([a], [b]) => a.localeCompare(b, "de"))
      .map(([name, places]) => {
        const last = Math.min(48, Math.max(...places.keys()));

        return { name, places: Array.from({ length: Math.ceil(last / 4) * 4 }, (_, i) => ({ number: i + 1, set: places.get(i + 1) })) };
      });
  }, [sets]);

  if (racks.length === 0) return null;

  return (
    <div className="racks">
      {racks.map((rack) => (
        <section key={rack.name} aria-label={`Regal ${rack.name}`}>
          <h2>Regal {rack.name}</h2>
          <ul>
            {rack.places.map(({ number, set }) => {
              const depth = set ? thinnest(set) : null;

              return (
                <li key={number}>
                  {set ? (
                    <button type="button" aria-pressed={picked === set.id} onClick={() => onPick(set.id)}>
                      <Tyres worn={depth !== null && depth < 3} />
                      <span>
                        <small>{number}</small>
                        {set.vehicle?.plate ?? "Ohne Auto"}
                      </span>
                    </button>
                  ) : (
                    <span className="rack-empty">
                      <small>{number}</small>
                    </span>
                  )}
                </li>
              );
            })}
          </ul>
        </section>
      ))}
    </div>
  );
}
