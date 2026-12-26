"use client";

import { useEffect, useState } from "react";
import { Badge, Button, Card, Input, PageHeader } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import {
  createKioskStation,
  fetchKioskStations,
  revokeKioskStation,
} from "@/lib/kiosk/api";
import type { KioskStation } from "@/lib/kiosk/types";

export function KioskStationSettings() {
  const [stations, setStations] = useState<KioskStation[]>([]);
  const [name, setName] = useState("");
  const [pairingCode, setPairingCode] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [pending, setPending] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function loadStations() {
    setLoading(true);
    setError(null);

    try {
      setStations(await fetchKioskStations());
    } catch (loadError) {
      setError(loadError instanceof Error ? loadError.message : "Laden fehlgeschlagen.");
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    // Initial load: state starts as loading, so only async results set state here.
    let cancelled = false;

    fetchKioskStations()
      .then((nextStations) => {
        if (!cancelled) setStations(nextStations);
      })
      .catch((loadError: unknown) => {
        if (!cancelled) {
          setError(loadError instanceof Error ? loadError.message : "Laden fehlgeschlagen.");
        }
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });

    return () => {
      cancelled = true;
    };
  }, []);

  async function handleCreate() {
    if (!name.trim()) {
      return;
    }

    setPending(true);
    setError(null);

    try {
      const result = await createKioskStation(name.trim());
      setPairingCode(result.pairing_code);
      setName("");
      await loadStations();
    } catch (createError) {
      setError(createError instanceof Error ? createError.message : "Erstellen fehlgeschlagen.");
    } finally {
      setPending(false);
    }
  }

  async function handleRevoke(id: string) {
    setPending(true);
    setError(null);

    try {
      await revokeKioskStation(id);
      await loadStations();
    } catch (revokeError) {
      setError(revokeError instanceof Error ? revokeError.message : "Widerruf fehlgeschlagen.");
    } finally {
      setPending(false);
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Kiosk-Stationen"
        description="Wandtablets koppeln, Pairing-Codes ausgeben und Stationen widerrufen."
      />

      <Can permission="settings.manage">
        <Card className="space-y-4 p-6">
          <h2 className="text-lg font-extrabold tracking-tight text-slate-900">Neue Station koppeln</h2>
          <div className="flex flex-wrap gap-3">
            <Input
              className="max-w-md"
              placeholder="Name, z. B. Hebebühne Tablet"
              value={name}
              onChange={(event) => setName(event.target.value)}
            />
            <Button disabled={pending || !name.trim()} loading={pending} onClick={() => void handleCreate()}>
              Pairing-Code erzeugen
            </Button>
          </div>
          {pairingCode ? (
            <div className="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3">
              <p className="text-sm text-brand-800">
                Pairing-Code (15 Min. gültig):{" "}
                <span className="tabular-nums text-lg font-bold tracking-[0.25em]">{pairingCode}</span>
              </p>
              <p className="mt-1 text-sm text-brand-700">
                Am Tablet unter <code className="rounded bg-white/70 px-1">/station/pair</code> eingeben.
              </p>
            </div>
          ) : null}
        </Card>
      </Can>

      {error ? <p className="text-sm text-rose-600">{error}</p> : null}

      <Card className="overflow-hidden">
        <div className="border-b border-slate-100 px-6 py-4">
          <h2 className="font-semibold text-slate-900">Stationen</h2>
        </div>
        <div className="divide-y divide-slate-100">
          {loading ? (
            <p className="px-6 py-8 text-sm text-slate-500">Lade Stationen…</p>
          ) : stations.length === 0 ? (
            <p className="px-6 py-8 text-sm text-slate-500">Noch keine Kiosk-Stationen eingerichtet.</p>
          ) : (
            stations.map((station) => (
              <div
                key={station.id}
                className="flex flex-wrap items-center justify-between gap-4 px-6 py-4"
              >
                <div>
                  <p className="font-medium text-slate-900">{station.name}</p>
                  <p className="text-sm text-slate-500">
                    {station.last_seen_at
                      ? `Zuletzt aktiv: ${new Date(station.last_seen_at).toLocaleString("de-DE")}`
                      : "Noch nicht gekoppelt"}
                  </p>
                </div>
                <div className="flex items-center gap-3">
                  <Badge variant={station.revoked_at ? "destructive" : station.is_active ? "success" : "warning"} dot>
                    {station.revoked_at ? "Widerrufen" : station.is_active ? "Aktiv" : "Wartet auf Pairing"}
                  </Badge>
                  {!station.revoked_at && station.is_active ? (
                    <Can permission="settings.manage">
                      <Button
                        size="sm"
                        variant="outline"
                        disabled={pending}
                        onClick={() => void handleRevoke(station.id)}
                      >
                        Widerrufen
                      </Button>
                    </Can>
                  ) : null}
                </div>
              </div>
            ))
          )}
        </div>
      </Card>
    </div>
  );
}
