"use client";

import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import { EmptyState, LicensePlate, PageHeader, SearchInput, Skeleton, useUrlState } from "@werkstattos/ui";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { TyreRack, seasonLabel, thinnest, type TyreSet } from "@/components/store/tyre-rack";
import { apiFetchEnvelope } from "@/lib/api";
import { formatDeDate } from "@/lib/format-date";

const WHEELS: Record<string, string> = { VL: "vorne links", VR: "vorne rechts", HL: "hinten links", HR: "hinten rechts" };
const depthText = (value: number) => `${value.toLocaleString("de-DE", { minimumFractionDigits: 1 })} mm`;

export default function TireHotelPage() {
  return (
    <FeatureGate feature="tire_hotel" fallback={<UpsellCard feature="tire_hotel" />}>
      <TireHotel />
    </FeatureGate>
  );
}

function TireHotel() {
  const [picked, setPicked] = useUrlState<string>("satz", "");
  const [search, setSearch] = useUrlState<string>("q", "");
  const { data: sets = [], isLoading, isError } = useQuery({
    queryKey: ["tire-storages"],
    queryFn: async () => (await apiFetchEnvelope<TyreSet[]>("/tire-storages?stored_only=1")).data,
  });

  const plain = (value: string) => value.toLowerCase().replace(/[^a-z0-9äöüß]/g, "");
  const shown = search ? sets.filter((set) => plain(`${set.vehicle?.plate ?? ""}${set.customer?.name ?? ""}`).includes(plain(search))) : sets;
  const set = shown.find((entry) => entry.id === picked) ?? shown[0];
  const worn = sets.filter((entry) => (thinnest(entry) ?? 9) < 3).length;

  return (
    <div className="space-y-5">
      <PageHeader
        title="Reifenhotel"
        description={
          sets.length
            ? `${sets.length} Sätze eingelagert${worn ? `, ${worn} davon haben weniger als 3 mm Profil` : ""}.`
            : "Eingelagerte Radsätze Ihrer Kunden."
        }
        actions={
          <SearchInput className="w-72" placeholder="Kennzeichen oder Kunde" aria-label="Radsätze durchsuchen" value={search} onChange={(event) => setSearch(event.target.value)} />
        }
      />

      {isLoading ? <Skeleton className="h-96 w-full rounded-xl" /> : null}
      {isError ? <p className="font-semibold text-red-700">Einlagerungen konnten nicht geladen werden.</p> : null}
      {!isLoading && !isError && sets.length === 0 ? (
        <EmptyState title="Die Regale sind leer" description="Eingelagerte Radsätze erscheinen hier mit Platz und Profiltiefe." />
      ) : null}
      {sets.length > 0 && shown.length === 0 ? <p className="font-semibold">Kein Radsatz passt zu „{search}“.</p> : null}

      {set ? (
        <div className="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
          <TyreRack sets={shown} picked={set.id} onPick={setPicked} />
          <aside className="tyre-card" aria-live="polite">
            <h2>
              <LicensePlate>{set.vehicle?.plate}</LicensePlate>
            </h2>
            <p className="mt-3 text-lg font-extrabold tracking-tight">{seasonLabel(set.season)}</p>
            <p className="font-medium text-slate-700">
              {set.customer?.name ? `${set.customer.name}, ` : ""}Platz {set.location_code ?? "offen"}, seit {formatDeDate(set.stored_at)}
            </p>
            <ul className="tyre-depths">
              {(set.wheels ?? []).map((wheel) => (
                <li key={wheel.position}>
                  <span>{WHEELS[wheel.position.toUpperCase()] ?? wheel.position}</span>
                  <b>{wheel.tread_mm == null ? "nicht gemessen" : depthText(Number(wheel.tread_mm))}</b>
                  <i aria-hidden>
                    <u style={{ width: `${Math.min(100, (Number(wheel.tread_mm ?? 0) / 8) * 100)}%`, background: Number(wheel.tread_mm ?? 8) < 3 ? "#c0281d" : "#262c2f" }} />
                  </i>
                </li>
              ))}
            </ul>
            {set.vehicle ? (
              <Link href={`/fahrzeuge/${set.vehicle.id}`} className="mt-5 inline-flex h-11 items-center rounded-lg bg-slate-800 px-4 font-bold text-white hover:bg-slate-700">
                Fahrzeug öffnen
              </Link>
            ) : null}
          </aside>
        </div>
      ) : null}
    </div>
  );
}
