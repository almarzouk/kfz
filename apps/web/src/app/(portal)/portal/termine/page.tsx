"use client";

import { useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { PortalShell } from "@/components/portal/portal-shell";
import { apiFetchEnvelope } from "@/lib/api";
import { usePortalSession } from "@/lib/portal/hooks";

type Service = { id: string; name: string; duration_minutes: number };
type Slot = { starts_at: string; resource_id: string; resource_name: string };

export default function PortalBookingPage() {
  const { data: session } = usePortalSession();
  const [services, setServices] = useState<Service[]>([]);
  const [slots, setSlots] = useState<Slot[]>([]);
  const [serviceId, setServiceId] = useState("");
  const [slot, setSlot] = useState<Slot | null>(null);
  const [vehicleId, setVehicleId] = useState("");
  const [done, setDone] = useState(false);

  if (session?.authenticated && services.length === 0) {
    void apiFetchEnvelope<Service[]>("/portal/booking/services").then((envelope) => setServices(envelope.data));
  }

  async function loadSlots(id: string) {
    setServiceId(id);
    const from = new Date().toISOString();
    const to = new Date(Date.now() + 7 * 86400000).toISOString();
    const envelope = await apiFetchEnvelope<Slot[]>(
      `/portal/booking/slots?service_id=${id}&from=${from}&to=${to}`,
    );
    setSlots(envelope.data);
  }

  async function book() {
    if (!slot) return;
    await apiFetchEnvelope("/portal/booking", {
      method: "POST",
      body: JSON.stringify({
        bookable_service_id: serviceId,
        starts_at: slot.starts_at,
        resource_id: slot.resource_id,
        vehicle_id: vehicleId || undefined,
      }),
    });
    setDone(true);
  }

  if (!session?.authenticated) return null;

  return (
    <PortalShell branding={session.branding}>
      <div className="mx-auto max-w-lg space-y-4 px-4 py-8">
        <h1 className="text-xl font-semibold">Termin buchen</h1>
        {done ? (
          <p className="text-sm text-green-700">Termin wurde gebucht.</p>
        ) : (
          <>
            <select className="w-full rounded-lg border px-3 py-2" onChange={(e) => void loadSlots(e.target.value)}>
              <option value="">Leistung wählen…</option>
              {services.map((s) => (
                <option key={s.id} value={s.id}>{s.name}</option>
              ))}
            </select>
            <select className="w-full rounded-lg border px-3 py-2" onChange={(e) => setSlot(slots[Number(e.target.value)] ?? null)}>
              <option value="">Zeit wählen…</option>
              {slots.map((s, i) => (
                <option key={s.starts_at} value={i}>{new Date(s.starts_at).toLocaleString("de-DE")}</option>
              ))}
            </select>
            <Input placeholder="Fahrzeug-ID (optional)" value={vehicleId} onChange={(e) => setVehicleId(e.target.value)} />
            <Button onClick={() => void book()}>Buchen</Button>
          </>
        )}
      </div>
    </PortalShell>
  );
}
