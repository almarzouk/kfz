"use client";

import { useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { apiFetchEnvelope } from "@/lib/api";

type Service = { id: string; name: string; duration_minutes: number };
type Slot = { starts_at: string; ends_at: string; resource_id: string; resource_name: string };

export default function PublicBookingPage({
  params,
}: {
  params: { slug: string };
}) {
  const { slug } = params;
  const [services, setServices] = useState<Service[]>([]);
  const [slots, setSlots] = useState<Slot[]>([]);
  const [serviceId, setServiceId] = useState("");
  const [slot, setSlot] = useState<Slot | null>(null);
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [plate, setPlate] = useState("");
  const [done, setDone] = useState(false);
  const [loading, setLoading] = useState(false);

  async function loadServices() {
    const envelope = await apiFetchEnvelope<{ services: Service[] }>(`/public/booking/${slug}`, {
      skipCsrf: true,
    });
    setServices(envelope.data.services as unknown as Service[]);
  }

  if (services.length === 0 && !loading) {
    void loadServices();
  }

  async function loadSlots(selected: string) {
    setServiceId(selected);
    setLoading(true);
    const from = new Date().toISOString();
    const to = new Date(Date.now() + 7 * 86400000).toISOString();
    const envelope = await apiFetchEnvelope<Slot[]>(
      `/public/booking/${slug}/slots?service_id=${selected}&from=${from}&to=${to}`,
      { skipCsrf: true },
    );
    setSlots(envelope.data);
    setLoading(false);
  }

  async function book() {
    if (!slot || !serviceId) return;
    setLoading(true);
    await apiFetchEnvelope(`/public/booking/${slug}`, {
      method: "POST",
      skipCsrf: true,
      body: JSON.stringify({
        bookable_service_id: serviceId,
        starts_at: slot.starts_at,
        resource_id: slot.resource_id,
        customer_name: name,
        email,
        plate,
      }),
    });
    setDone(true);
    setLoading(false);
  }

  return (
    <div className="mx-auto max-w-lg space-y-6 px-4 py-10">
      <h1 className="text-2xl font-semibold text-slate-900">Termin buchen</h1>
      {done ? (
        <p className="text-sm text-green-700">Ihr Termin wurde angefragt. Sie erhalten eine Bestätigung per E-Mail.</p>
      ) : (
        <>
          <label className="block text-sm">
            Leistung
            <select
              className="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"
              value={serviceId}
              onChange={(e) => void loadSlots(e.target.value)}
            >
              <option value="">Bitte wählen…</option>
              {services.map((service) => (
                <option key={service.id} value={service.id}>
                  {service.name} ({service.duration_minutes} Min.)
                </option>
              ))}
            </select>
          </label>
          {slots.length > 0 ? (
            <label className="block text-sm">
              Termin
              <select
                className="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"
                onChange={(e) => setSlot(slots[Number(e.target.value)] ?? null)}
              >
                <option value="">Slot wählen…</option>
                {slots.map((item, index) => (
                  <option key={item.starts_at} value={index}>
                    {new Date(item.starts_at).toLocaleString("de-DE")} · {item.resource_name}
                  </option>
                ))}
              </select>
            </label>
          ) : null}
          <Input placeholder="Name" value={name} onChange={(e) => setName(e.target.value)} />
          <Input placeholder="E-Mail" value={email} onChange={(e) => setEmail(e.target.value)} />
          <Input placeholder="Kennzeichen" value={plate} onChange={(e) => setPlate(e.target.value)} />
          <Button disabled={loading || !slot} onClick={() => void book()}>
            Termin verbindlich anfragen
          </Button>
        </>
      )}
    </div>
  );
}
