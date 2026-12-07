"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { pairKioskStation } from "@/lib/kiosk/api";
import { setKioskSession } from "@/lib/kiosk/storage";
import { branding } from "@/lib/branding";

export default function StationPairPage() {
  const router = useRouter();
  const [code, setCode] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  async function handlePair() {
    setLoading(true);
    setError(null);

    try {
      const result = await pairKioskStation(code.trim());
      setKioskSession({
        token: result.station_token,
        stationName: result.station.name,
        companyName: result.company_name,
      });
      router.replace("/station/kiosk");
    } catch (pairError) {
      setError(pairError instanceof Error ? pairError.message : "Pairing fehlgeschlagen.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="mx-auto flex min-h-screen w-full max-w-xl flex-col justify-center px-6 py-12">
      <div className="rounded-3xl border border-white/10 bg-white/5 p-8 backdrop-blur">
        <p className="text-sm uppercase tracking-[0.2em] text-slate-400">
          {branding.productName} Kiosk
        </p>
        <h1 className="mt-3 text-3xl font-bold tracking-tight">Station koppeln</h1>
        <p className="mt-2 text-slate-300">
          Geben Sie den 8-stelligen Pairing-Code aus den Einstellungen ein.
        </p>

        <div className="mt-8 space-y-4">
          <Input
            value={code}
            onChange={(event) => setCode(event.target.value.toUpperCase())}
            placeholder="AB12CD34"
            maxLength={8}
            className="h-16 text-center font-mono text-2xl uppercase tracking-[0.3em] text-slate-900"
          />
          {error ? <p className="text-sm text-rose-300">{error}</p> : null}
          <Button
            size="lg"
            className="h-14 w-full text-lg"
            disabled={loading || code.trim().length !== 8}
            loading={loading}
            onClick={() => void handlePair()}
          >
            Station aktivieren
          </Button>
        </div>
      </div>
    </main>
  );
}
