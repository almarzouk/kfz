"use client";

import { useQuery } from "@tanstack/react-query";
import { use, useState, type FormEvent } from "react";
import { Button, HallMark, Input, Label, Select } from "@werkstattos/ui";
import { SlotPicker, slotDay, slotRange, slotTime, type BookingService, type BookingSlot } from "@/components/booking/slot-picker";
import { apiFetchEnvelope } from "@/lib/api";

type Workshop = { company: { name: string }; services: BookingService[] };

export default function PublicBookingPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = use(params);
  const [serviceId, setServiceId] = useState("");
  const [slot, setSlot] = useState<BookingSlot | null>(null);
  const [state, setState] = useState<"open" | "sending" | "done" | "failed">("open");

  const workshop = useQuery({
    queryKey: ["public-booking", slug],
    queryFn: () => apiFetchEnvelope<Workshop>(`/public/booking/${slug}`).then((envelope) => envelope.data),
    retry: false,
  });
  const slots = useQuery({
    queryKey: ["public-booking", slug, "slots", serviceId],
    queryFn: () =>
      apiFetchEnvelope<BookingSlot[]>(`/public/booking/${slug}/slots?service_id=${serviceId}&${slotRange()}`).then(
        (envelope) => envelope.data,
      ),
    enabled: Boolean(serviceId),
  });

  async function book(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!slot) return;
    const form = new FormData(event.currentTarget);
    setState("sending");

    try {
      await apiFetchEnvelope(`/public/booking/${slug}`, {
        method: "POST",
        body: JSON.stringify({
          bookable_service_id: serviceId,
          starts_at: slot.starts_at,
          resource_id: slot.resource_id,
          customer_name: form.get("name"),
          email: form.get("email"),
          plate: form.get("plate"),
        }),
      });
      setState("done");
    } catch {
      setState("failed");
    }
  }

  return (
    <div className="concrete min-h-screen">
      <header className="beam on-steel">
        <div className="beam-top steel">
          <p className="beam-brand">
            <HallMark className="beam-mark" />
            <span>
              <b>{workshop.data?.company.name ?? "Werkstatt"}</b>
              <small>Termin online</small>
            </span>
          </p>
        </div>
      </header>

      <main className="mx-auto max-w-[1080px] px-4 py-8 sm:px-8">
        <h1 className="text-4xl font-black tracking-[-0.035em]">Termin buchen</h1>
        {workshop.isError ? (
          <p role="alert" className="mt-6 rounded-xl bg-white p-6 font-semibold">
            Diese Werkstatt nimmt gerade keine Online-Termine an. Bitte rufen Sie dort an.
          </p>
        ) : state === "done" && slot ? (
          <p role="status" className="mt-6 rounded-xl bg-white p-6 text-lg font-semibold">
            Ihr Termin wurde angefragt: {slotDay(slot.starts_at)} um {slotTime(slot.starts_at)} Uhr. Sie erhalten eine
            Bestätigung per E-Mail.
          </p>
        ) : (
          <form onSubmit={book} className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-[1fr_360px]">
            <div className="space-y-6 rounded-xl bg-white p-6">
              <div className="max-w-md space-y-2">
                <Label htmlFor="service">Was ist zu tun?</Label>
                <Select
                  id="service"
                  value={serviceId}
                  onChange={(event) => {
                    setServiceId(event.target.value);
                    setSlot(null);
                  }}
                >
                  <option value="">Bitte wählen…</option>
                  {workshop.data?.services.map((service) => (
                    <option key={service.id} value={service.id}>
                      {service.name}, {service.duration_minutes} Min.
                    </option>
                  ))}
                </Select>
              </div>
              <SlotPicker
                slots={slots.data}
                loading={slots.isLoading}
                hint={serviceId ? null : "Danach sehen Sie die freien Zeiten der nächsten sieben Tage."}
                value={slot}
                onChange={setSlot}
              />
            </div>

            <div className="space-y-5 self-start rounded-xl bg-white p-6">
              <div className="space-y-2">
                <Label htmlFor="name">Name</Label>
                <Input id="name" name="name" autoComplete="name" required />
              </div>
              <div className="space-y-2">
                <Label htmlFor="email">E-Mail</Label>
                <Input id="email" name="email" type="email" autoComplete="email" required />
              </div>
              <div className="space-y-2">
                <Label htmlFor="plate">Kennzeichen</Label>
                <Input id="plate" name="plate" autoCapitalize="characters" />
              </div>
              <Button type="submit" size="lg" className="w-full" disabled={!slot || state === "sending"}>
                {slot ? "Termin verbindlich anfragen" : "Erst eine Zeit wählen"}
              </Button>
              {state === "failed" ? (
                <p role="alert" className="text-sm font-semibold text-red-700">
                  Das hat nicht geklappt. Bitte prüfen Sie Ihre Angaben oder wählen Sie eine andere Zeit.
                </p>
              ) : null}
            </div>
          </form>
        )}
      </main>
    </div>
  );
}
