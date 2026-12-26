"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useQuery } from "@tanstack/react-query";
import { useDeferredValue, useEffect, useRef, useState } from "react";
import { X } from "lucide-react";
import { LicensePlate, ToolIcon } from "@werkstattos/ui";
import { usePermissions } from "@/lib/auth/hooks";
import { fetchCustomers } from "@/lib/crm/api";
import type { NavSection } from "@/lib/navigation";
import { fetchVehicles } from "@/lib/vehicles/api";
import { fetchWorkOrders } from "@/lib/work-orders/api";
import { getWorkOrderStatusLabel } from "@/lib/work-orders/status-labels";

type Hit = { key: string; href: string; plate?: string | null; title: string; note: string };
type HitGroup = { title: string; icon: string; hits: Hit[] };

async function search(q: string, permissions: string[]): Promise<HitGroup[]> {
  const [orders, vehicles, customers] = await Promise.all([
    permissions.includes("work_orders.view") ? fetchWorkOrders({ q, per_page: 5 }) : null,
    permissions.includes("vehicles.view") ? fetchVehicles({ q, per_page: 5 }) : null,
    permissions.includes("customers.view") ? fetchCustomers({ q, per_page: 5 }) : null,
  ]);

  return [
    {
      title: "Aufträge",
      icon: "clipboard-list",
      hits: (orders?.data ?? []).map((order) => ({
        key: order.id,
        href: `/auftraege/${order.id}`,
        plate: order.vehicle_plate,
        title: order.number,
        note: `${order.customer_display_name ?? "Ohne Kunde"}, ${order.status_label ?? getWorkOrderStatusLabel(order.status)}`,
      })),
    },
    {
      title: "Fahrzeuge",
      icon: "car",
      hits: (vehicles?.data ?? []).map((vehicle) => ({
        key: vehicle.id,
        href: `/fahrzeuge/${vehicle.id}`,
        plate: vehicle.plate,
        title: `${vehicle.brand ?? ""} ${vehicle.model ?? ""}`.trim() || "Fahrzeug",
        note: vehicle.customer_display_name ?? "",
      })),
    },
    {
      title: "Kunden",
      icon: "users",
      hits: (customers?.data ?? []).map((customer) => ({
        key: customer.id,
        href: `/kunden/${customer.id}`,
        title: customer.display_name,
        note: customer.phone ?? customer.mobile ?? customer.email ?? "",
      })),
    },
  ].filter((group) => group.hits.length > 0);
}

/** Everything in reach: the pages hang as tools on the wall, the search looks through the real records. */
export function ToolWall({ open, onClose, sections, current }: { open: boolean; onClose: () => void; sections: NavSection[]; current?: string }) {
  const dialog = useRef<HTMLDialogElement>(null);

  useEffect(() => {
    if (open && !dialog.current?.open) dialog.current?.showModal();
    if (!open && dialog.current?.open) dialog.current.close();
  }, [open]);

  return (
    <dialog
      ref={dialog}
      className="toolwall"
      aria-label="Suche und Werkzeugwand"
      onClose={onClose}
      onClick={(event) => event.target === dialog.current && dialog.current?.close()}
    >
      {open ? <Wall sections={sections} current={current} onClose={() => dialog.current?.close()} /> : null}
    </dialog>
  );
}

function Wall({ sections, current, onClose }: { sections: NavSection[]; current?: string; onClose: () => void }) {
  const t = useTranslations();
  const router = useRouter();
  const permissions = usePermissions();
  const [text, setText] = useState("");
  const q = useDeferredValue(text.trim());
  const active = q.length >= 2;
  const { data, isFetching } = useQuery({
    queryKey: ["tool-wall", q],
    queryFn: () => search(q, permissions),
    enabled: active,
    staleTime: 20_000,
    placeholderData: (before) => before,
  });

  const needle = q.toLowerCase();
  const shelves = sections
    .map((section) => ({ ...section, items: section.items.filter((item) => !needle || t(item.labelKey).toLowerCase().includes(needle)) }))
    .filter((section) => section.items.length > 0);
  const groups = active ? (data ?? []) : [];
  const first = groups[0]?.hits[0]?.href ?? (needle ? shelves[0]?.items[0]?.href : undefined);

  return (
    <div className="toolwall-body">
      <form
        className="toolwall-search steel on-steel"
        onSubmit={(event) => {
          event.preventDefault();
          if (!first) return;
          router.push(first);
          onClose();
        }}
      >
        <ToolIcon name="search" className="size-6 shrink-0" />
        <input
          autoFocus
          type="search"
          value={text}
          onChange={(event) => setText(event.target.value)}
          placeholder="Kennzeichen, Kunde, Auftrag"
          aria-label="Kennzeichen, Kunde oder Auftrag suchen"
        />
        <button type="button" onClick={onClose} aria-label="Schließen">
          <X className="size-6" aria-hidden />
        </button>
      </form>

      <div className="toolwall-scroll pegboard">
        {active ? (
          <div className="toolwall-hits" aria-live="polite" aria-busy={isFetching}>
            {groups.map((group) => (
              <section key={group.title}>
                <h2>{group.title}</h2>
                <ul>
                  {group.hits.map((hit) => (
                    <li key={hit.key}>
                      <Link href={hit.href} onClick={onClose}>
                        <ToolIcon name={group.icon} className="size-5 shrink-0 text-slate-400" />
                        <span>
                          <b>{hit.title}</b>
                          <small>{hit.note}</small>
                        </span>
                        <LicensePlate size="sm">{hit.plate}</LicensePlate>
                      </Link>
                    </li>
                  ))}
                </ul>
              </section>
            ))}
            {data && groups.length === 0 && !isFetching ? (
              <p className="toolwall-none">Zu „{q}“ gibt es keinen Auftrag, kein Fahrzeug und keinen Kunden.</p>
            ) : null}
          </div>
        ) : null}

        {shelves.map((section) => (
          <section key={section.labelKey} className="toolwall-shelf">
            <h2>{t(section.labelKey)}</h2>
            <ul>
              {section.items.map((item) => (
                <li key={item.href}>
                  <Link href={item.href} onClick={onClose} aria-current={item.href === current ? "page" : undefined}>
                    <ToolIcon name={item.icon} className="toolwall-tool" />
                    {t(item.labelKey)}
                  </Link>
                </li>
              ))}
            </ul>
          </section>
        ))}
      </div>
    </div>
  );
}
