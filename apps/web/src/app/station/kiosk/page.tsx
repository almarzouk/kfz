"use client";

import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { fetchKioskSession } from "@/lib/kiosk/api";
import { identifyKioskEmployee } from "@/lib/kiosk/api";
import {
  clearKioskSession,
  getKioskCompanyName,
  getKioskStationName,
  getKioskToken,
  readOfflineQueue,
} from "@/lib/kiosk/storage";
import {
  flushOfflineQueue,
  performKioskAction,
  playKioskSuccessTone,
} from "@/lib/kiosk/offline-queue";
import type { KioskAction, KioskEmployee } from "@/lib/kiosk/types";

type Screen = "identify" | "actions" | "order" | "success";

export default function KioskPage() {
  const router = useRouter();
  const [ready, setReady] = useState(false);
  const [employee, setEmployee] = useState<KioskEmployee | null>(null);
  const [screen, setScreen] = useState<Screen>("identify");
  const [badge, setBadge] = useState("");
  const [pin, setPin] = useState("");
  const [orderNumber, setOrderNumber] = useState("");
  const [message, setMessage] = useState<string | null>(null);
  const [pending, setPending] = useState(false);
  const [offlineCount, setOfflineCount] = useState(0);

  const stationName = getKioskStationName();
  const companyName = getKioskCompanyName();

  useEffect(() => {
    const token = getKioskToken();

    if (!token) {
      router.replace("/station/pair");
      return;
    }

    void (async () => {
      try {
        await fetchKioskSession(token);
        await flushOfflineQueue(token);
        setOfflineCount(readOfflineQueue().length);
        setReady(true);
      } catch {
        clearKioskSession();
        router.replace("/station/pair");
      }
    })();
  }, [router]);

  function resetToIdentify(delayMs = 0) {
    window.setTimeout(() => {
      setEmployee(null);
      setBadge("");
      setPin("");
      setOrderNumber("");
      setScreen("identify");
      setMessage(null);
    }, delayMs);
  }

  async function handleIdentify() {
    const token = getKioskToken();

    if (!token) {
      return;
    }

    setPending(true);
    setMessage(null);

    try {
      const identified = await identifyKioskEmployee(token, {
        badge_token: badge.trim() || undefined,
        pin: pin.trim() || undefined,
      });
      setEmployee(identified);
      setScreen("actions");
    } catch (error) {
      setMessage(error instanceof Error ? error.message : "Mitarbeiter nicht erkannt.");
    } finally {
      setPending(false);
    }
  }

  async function runAction(action: KioskAction, workOrderNumber?: string) {
    if (!employee) {
      return;
    }

    setPending(true);
    setMessage(null);

    try {
      await performKioskAction({
        employeeId: employee.id,
        action,
        workOrderNumber,
      });
      playKioskSuccessTone();
      setScreen("success");
      setOfflineCount(readOfflineQueue().length);
      resetToIdentify(5000);
    } catch (error) {
      const text = error instanceof Error ? error.message : "Aktion fehlgeschlagen.";
      setMessage(text);
      setOfflineCount(readOfflineQueue().length);

      if (text.includes("Offline gespeichert")) {
        playKioskSuccessTone();
        setScreen("success");
        resetToIdentify(5000);
      }
    } finally {
      setPending(false);
    }
  }

  if (!ready) {
    return (
      <main className="flex min-h-screen items-center justify-center text-slate-300">
        Kiosk wird vorbereitet…
      </main>
    );
  }

  return (
    <main className="mx-auto flex min-h-screen w-full max-w-5xl flex-col px-6 py-8">
      <header className="flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-6">
        <div>
          <p className="text-sm uppercase tracking-[0.18em] text-slate-400">
            {companyName || "Werkstatt"}
          </p>
          <h1 className="text-2xl font-bold">{stationName || "Kiosk-Station"}</h1>
        </div>
        <div className="flex items-center gap-3">
          {offlineCount > 0 ? (
            <span className="rounded-full bg-amber-500/20 px-3 py-1 text-sm text-amber-200">
              {offlineCount} offline
            </span>
          ) : null}
          <Button
            variant="outline"
            className="border-white/20 bg-transparent text-white hover:bg-white/10"
            onClick={() => {
              clearKioskSession();
              router.replace("/station/pair");
            }}
          >
            Entkoppeln
          </Button>
        </div>
      </header>

      {screen === "identify" ? (
        <section className="mt-10 space-y-6">
          <div>
            <h2 className="text-3xl font-bold">Badge scannen oder PIN eingeben</h2>
            <p className="mt-2 text-slate-300">Mitarbeiter identifizieren, dann Aktion wählen.</p>
          </div>
          <Input
            value={badge}
            onChange={(event) => setBadge(event.target.value)}
            placeholder="Badge-Token"
            className="h-16 text-lg text-slate-900"
          />
          <Input
            value={pin}
            onChange={(event) => setPin(event.target.value.replace(/\D/g, "").slice(0, 6))}
            inputMode="numeric"
            placeholder="PIN (4–6 Ziffern)"
            className="h-16 text-center font-mono text-2xl tracking-[0.4em] text-slate-900"
          />
          {message ? <p className="text-rose-300">{message}</p> : null}
          <Button
            size="lg"
            className="h-16 w-full text-xl"
            disabled={pending || (!badge.trim() && pin.trim().length < 4)}
            loading={pending}
            onClick={() => void handleIdentify()}
          >
            Weiter
          </Button>
        </section>
      ) : null}

      {screen === "actions" && employee ? (
        <section className="mt-10 space-y-6">
          <div className="rounded-2xl border border-white/10 bg-white/5 p-6">
            <p className="text-sm uppercase tracking-[0.18em] text-slate-400">Angemeldet als</p>
            <h2 className="mt-2 text-3xl font-bold">{employee.display_name}</h2>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <ActionButton label="Kommen" onClick={() => void runAction("kommen")} disabled={pending} />
            <ActionButton label="Pause" onClick={() => void runAction("pause")} disabled={pending} />
            <ActionButton label="Gehen" onClick={() => void runAction("gehen")} disabled={pending} />
            <ActionButton
              label="Auftrag starten"
              onClick={() => setScreen("order")}
              disabled={pending}
            />
          </div>

          {message ? <p className="text-amber-200">{message}</p> : null}

          <Button
            variant="outline"
            className="border-white/20 bg-transparent text-white hover:bg-white/10"
            onClick={() => resetToIdentify()}
          >
            Anderen Mitarbeiter wählen
          </Button>
        </section>
      ) : null}

      {screen === "order" && employee ? (
        <section className="mt-10 space-y-6">
          <h2 className="text-3xl font-bold">Auftragsnummer scannen</h2>
          <Input
            value={orderNumber}
            onChange={(event) => setOrderNumber(event.target.value)}
            placeholder="z. B. A-2026-00006"
            className="h-16 text-lg text-slate-900"
          />
          <div className="grid gap-4 sm:grid-cols-2">
            <Button
              size="lg"
              className="h-16 text-xl"
              disabled={pending || !orderNumber.trim()}
              loading={pending}
              onClick={() => void runAction("work_start", orderNumber.trim())}
            >
              Auftrag starten
            </Button>
            <Button
              size="lg"
              variant="outline"
              className="h-16 border-white/20 bg-transparent text-xl text-white hover:bg-white/10"
              onClick={() => setScreen("actions")}
            >
              Zurück
            </Button>
          </div>
        </section>
      ) : null}

      {screen === "success" ? (
        <section className="mt-16 flex flex-col items-center text-center">
          <div className="flex h-24 w-24 items-center justify-center rounded-full bg-emerald-500/20 text-4xl">
            ✓
          </div>
          <h2 className="mt-6 text-3xl font-bold">Gespeichert</h2>
          <p className="mt-2 text-slate-300">Zurück zum Start in 5 Sekunden…</p>
        </section>
      ) : null}
    </main>
  );
}

function ActionButton({
  label,
  onClick,
  disabled,
}: {
  label: string;
  onClick: () => void;
  disabled?: boolean;
}) {
  return (
    <button
      type="button"
      disabled={disabled}
      onClick={onClick}
      className="min-h-[120px] rounded-3xl border border-white/10 bg-brand-500 text-2xl font-bold text-white transition hover:bg-brand-400 disabled:opacity-60"
    >
      {label}
    </button>
  );
}
