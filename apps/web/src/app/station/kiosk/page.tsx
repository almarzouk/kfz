"use client";

import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { Check, Delete } from "lucide-react";
import { HallMark, Input, ToolIcon } from "@werkstattos/ui";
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
      <main className="station items-center justify-center">
        <p className="font-semibold">Kiosk wird vorbereitet…</p>
      </main>
    );
  }

  const canIdentify = !pending && (badge.trim() !== "" || pin.length >= 4);

  return (
    <main className="station">
      <header className="station-head">
        <HallMark className="size-12" />
        <div>
          <h1>{stationName || "Kiosk-Station"}</h1>
          <p>{companyName || "Werkstatt"}</p>
        </div>
        {offlineCount > 0 ? <span className="station-offline">{offlineCount} offline gespeichert</span> : null}
        <button
          type="button"
          className="station-quiet ml-auto"
          onClick={() => {
            clearKioskSession();
            router.replace("/station/pair");
          }}
        >
          Entkoppeln
        </button>
      </header>

      {screen === "identify" ? (
        <form
          className="station-identify"
          onSubmit={(event) => {
            event.preventDefault();
            if (canIdentify) void handleIdentify();
          }}
        >
          <div>
            <h2>Badge scannen oder PIN eingeben</h2>
            <label className="mt-8 block font-semibold">
              Badge
              <Input value={badge} onChange={(event) => setBadge(event.target.value)} autoFocus autoComplete="off" className="mt-2 h-16 text-xl" />
            </label>
            <label className="mt-6 block font-semibold">
              PIN, 4 bis 6 Ziffern
              <Input
                value={pin}
                type="password"
                autoComplete="off"
                onChange={(event) => setPin(event.target.value.replace(/\D/g, "").slice(0, 6))}
                inputMode="numeric"
                className="mt-2 h-16 text-center text-3xl font-black"
              />
            </label>
            {message ? (
              <p role="alert" className="station-alert">
                {message}
              </p>
            ) : null}
          </div>
          <div className="station-pad">
            {["1", "2", "3", "4", "5", "6", "7", "8", "9"].map((digit) => (
              <button key={digit} type="button" onClick={() => setPin((value) => (value + digit).slice(0, 6))}>
                {digit}
              </button>
            ))}
            <button type="button" aria-label="Letzte Ziffer löschen" onClick={() => setPin((value) => value.slice(0, -1))}>
              <Delete className="size-8" />
            </button>
            <button type="button" onClick={() => setPin((value) => (value + "0").slice(0, 6))}>
              0
            </button>
            <button type="submit" className="station-go" disabled={!canIdentify}>
              Weiter
            </button>
          </div>
        </form>
      ) : null}

      {screen === "actions" && employee ? (
        <section className="station-body">
          <h2>Hallo {employee.display_name}</h2>
          <div className="station-actions">
            <button type="button" disabled={pending} onClick={() => void runAction("kommen")}>
              Kommen
            </button>
            <button type="button" disabled={pending} onClick={() => void runAction("pause")}>
              Pause
            </button>
            <button type="button" disabled={pending} onClick={() => void runAction("gehen")}>
              Gehen
            </button>
            <button type="button" className="station-go" disabled={pending} onClick={() => setScreen("order")}>
              <ToolIcon name="clipboard-list" className="size-9" />
              Auftrag starten
            </button>
          </div>
          {message ? (
            <p role="alert" className="station-alert">
              {message}
            </p>
          ) : null}
          <button type="button" className="station-quiet mt-8" onClick={() => resetToIdentify()}>
            Anderen Mitarbeiter wählen
          </button>
        </section>
      ) : null}

      {screen === "order" && employee ? (
        <form
          className="station-body"
          onSubmit={(event) => {
            event.preventDefault();
            if (orderNumber.trim()) void runAction("work_start", orderNumber.trim());
          }}
        >
          <h2>Auftragsnummer scannen</h2>
          <Input
            value={orderNumber}
            onChange={(event) => setOrderNumber(event.target.value)}
            autoFocus
            aria-label="Auftragsnummer"
            placeholder="A-2026-00006"
            className="mt-8 h-16 text-xl"
          />
          {message ? (
            <p role="alert" className="station-alert">
              {message}
            </p>
          ) : null}
          <div className="station-actions">
            <button type="button" onClick={() => setScreen("actions")}>
              Zurück
            </button>
            <button type="submit" className="station-go" disabled={pending || !orderNumber.trim()}>
              Auftrag starten
            </button>
          </div>
        </form>
      ) : null}

      {screen === "success" ? (
        <section className="station-body text-center" role="status">
          <span className="station-done">
            <Check className="size-16" strokeWidth={4} aria-hidden />
          </span>
          <h2 className="mt-8">Gespeichert</h2>
          <p className="mt-3 text-lg">In 5 Sekunden ist die Station wieder frei.</p>
        </section>
      ) : null}
    </main>
  );
}
