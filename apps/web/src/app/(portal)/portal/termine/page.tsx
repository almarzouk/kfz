"use client";

import { useQuery } from "@tanstack/react-query";
import { useState } from "react";
import { Button, Select } from "@werkstattos/ui";
import { SlotPicker, slotDay, slotRange, slotTime, type BookingService, type BookingSlot } from "@/components/booking/slot-picker";
import { PortalShell } from "@/components/portal/portal-shell";
import { apiFetchEnvelope } from "@/lib/api";
import { usePortalSession, usePortalVehicles } from "@/lib/portal/hooks";

export default function PortalBookingPage() {
  const { data: session } = usePortalSession();
  const signedIn = Boolean(session?.authenticated);
  const { data: vehicles } = usePortalVehicles();
  const [serviceId, setServiceId] = useState("");
  const [slot, setSlot] = useState<BookingSlot | null>(null);
  const [vehicleId, setVehicleId] = useState("");
  const [state, setState] = useState<"open" | "sending" | "done" | "failed">("open");

  const services = useQuery({
    queryKey: ["portal", "booking", "services"],
    queryFn: () => apiFetchEnvelope<BookingService[]>("/portal/booking/services").then((envelope) => envelope.data),
    enabled: signedIn,
  });
  const slots = useQuery({
    queryKey: ["portal", "booking", "slots", serviceId],
    queryFn: () =>
      apiFetchEnvelope<BookingSlot[]>(`/portal/booking/slots?service_id=${serviceId}&${slotRange()}`).then(
        (envelope) => envelope.data,
      ),
    enabled: signedIn && Boolean(serviceId),
  });

  async function book() {
    if (!slot) return;
    setState("sending");

    try {
      await apiFetchEnvelope("/portal/booking", {
        method: "POST",
        body: JSON.stringify({
          bookable_service_id: serviceId,
          starts_at: slot.starts_at,
          resource_id: slot.resource_id,
          vehicle_id: vehicleId || undefined,
        }),
      });
      setState("done");
    } catch {
      setState("failed");
    }
  }

  if (!signedIn) return null;

  return (
    <PortalShell branding={session?.branding}>
      <div className="portal-main">
        <h1>Termin buchen</h1>
        {state === "done" && slot ? (
          <p role="status" className="mycar-none mt-6">
            Termin wurde gebucht: {slotDay(slot.starts_at)} um {slotTime(slot.starts_at)} Uhr.
          </p>
        ) : (
          <div className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-[360px_1fr]">
            <div className="space-y-5 rounded-xl bg-white p-6">
              <label className="block space-y-2 font-semibold">
                <span>Was ist zu tun?</span>
                <Select
                  value={serviceId}
                  onChange={(event) => {
                    setServiceId(event.target.value);
                    setSlot(null);
                  }}
                >
                  <option value="">Leistung wählen…</option>
                  {services.data?.map((service) => (
                    <option key={service.id} value={service.id}>
                      {service.name}, {service.duration_minutes} Min.
                    </option>
                  ))}
                </Select>
              </label>
              <label className="block space-y-2 font-semibold">
                <span>Für welches Auto?</span>
                <Select value={vehicleId} onChange={(event) => setVehicleId(event.target.value)}>
                  <option value="">Noch offen</option>
                  {vehicles?.map((vehicle) => (
                    <option key={vehicle.id} value={vehicle.id}>
                      {vehicle.plate}, {[vehicle.brand, vehicle.model].filter(Boolean).join(" ")}
                    </option>
                  ))}
                </Select>
              </label>
              <Button size="lg" className="w-full" disabled={!slot || state === "sending"} onClick={() => void book()}>
                {slot ? `${slotTime(slot.starts_at)} Uhr buchen` : "Erst eine Zeit wählen"}
              </Button>
              {state === "failed" ? (
                <p role="alert" className="text-sm font-semibold text-red-700">
                  Die Buchung hat nicht geklappt. Vielleicht war die Zeit gerade weg, bitte eine andere wählen.
                </p>
              ) : null}
            </div>

            <div className="rounded-xl bg-white p-6">
              <SlotPicker
                slots={slots.data}
                loading={slots.isLoading}
                hint={
                  serviceId
                    ? null
                    : services.data && services.data.length === 0
                      ? "Die Werkstatt bietet gerade keine Online-Termine an."
                      : "Die freien Zeiten der nächsten sieben Tage erscheinen hier, sobald die Leistung feststeht."
                }
                value={slot}
                onChange={setSlot}
              />
            </div>
          </div>
        )}
      </div>
    </PortalShell>
  );
}
