"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { HallMark, Input } from "@werkstattos/ui";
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
      setError(pairError instanceof Error ? pairError.message : "Der Code passt nicht. Bitte prüfen.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="station justify-center">
      <form
        className="mx-auto w-full max-w-lg"
        onSubmit={(event) => {
          event.preventDefault();
          if (code.trim().length === 8) void handlePair();
        }}
      >
        <HallMark className="size-16" />
        <h1 className="mt-6 text-4xl font-black tracking-[-0.035em]">Station koppeln</h1>
        <p className="mt-3 text-lg">
          Geben Sie den Code mit 8 Zeichen ein. Er steht in {branding.productName} unter Einstellungen, Kiosk-Stationen.
        </p>
        <Input
          value={code}
          onChange={(event) => setCode(event.target.value.toUpperCase())}
          aria-label="Code"
          placeholder="AB12CD34"
          maxLength={8}
          autoFocus
          autoComplete="off"
          className="mt-8 h-20 text-center text-4xl font-black"
        />
        {error ? (
          <p role="alert" className="station-alert">
            {error}
          </p>
        ) : null}
        <div className="station-actions">
          <button type="submit" className="station-go col-span-full" disabled={loading || code.trim().length !== 8}>
            {loading ? "Wird gekoppelt…" : "Station aktivieren"}
          </button>
        </div>
      </form>
    </main>
  );
}
