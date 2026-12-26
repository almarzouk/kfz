"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useEffect, useRef, useState } from "react";
import { ChevronLeft } from "lucide-react";
import { HallMark, ToolIcon, cn } from "@werkstattos/ui";
import {
  filterNavigationSections,
  flattenNavigationItems,
  getHomeHref,
  type NavItem,
  type NavSection,
} from "@/lib/navigation";
import { branding } from "@/lib/branding";
import { LegalLinks } from "@/components/legal/legal-links";
import { authKeys, logout } from "@/lib/auth/api";
import { useClearMe, useFeatures, useMe, usePermissions } from "@/lib/auth/hooks";
import { GlobalTimerWidget } from "@/components/time/global-timer-widget";
import { NotificationBell } from "@/components/notifications/notification-bell";
import { ToolWall } from "@/components/layout/tool-wall";

export function useVisibleSections(): NavSection[] {
  return filterNavigationSections(usePermissions(), useFeatures());
}

/** The page whose address fits best, so /auftraege/plantafel does not light up /auftraege. */
export function activeItem(pathname: string, sections: NavSection[]): NavItem | undefined {
  return flattenNavigationItems(sections)
    .filter((item) => pathname === item.href || pathname.startsWith(`${item.href}/`))
    .sort((left, right) => right.href.length - left.href.length)[0];
}

export function useLogout() {
  const router = useRouter();
  const queryClient = useQueryClient();
  const clearMe = useClearMe();

  return useMutation({
    mutationFn: logout,
    onSuccess: () => {
      clearMe();
      queryClient.removeQueries({ queryKey: authKeys.me });
      router.replace("/login");
    },
  });
}

/** Crane beam across the top: sections on the beam, pages hang below it. */
export function CraneBeam() {
  const pathname = usePathname();
  const t = useTranslations();
  const { data: me } = useMe();
  const permissions = usePermissions();
  const sections = useVisibleSections();
  const current = activeItem(pathname, sections);
  const section = sections.find((entry) => entry.items.some((item) => item.href === current?.href)) ?? sections[0];
  const [wall, setWall] = useState(false);
  const row = useRef<HTMLUListElement>(null);

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") {
        event.preventDefault();
        setWall(true);
      }
    };
    window.addEventListener("keydown", onKey);

    return () => window.removeEventListener("keydown", onKey);
  }, []);

  useEffect(() => {
    row.current?.querySelector('[aria-current="page"]')?.scrollIntoView({ block: "nearest", inline: "nearest" });
  }, [current?.href]);

  return (
    <>
      <header className="beam on-steel">
        <a href="#inhalt" className="beam-skip">
          Zum Inhalt springen
        </a>
        <div className="beam-top steel">
          <Link href={getHomeHref(permissions)} className="beam-brand">
            <HallMark className="beam-mark" />
            <span>
              <b>{branding.productName}</b>
              <small>{me?.company.name ?? "Werkstatt"}</small>
            </span>
          </Link>

          <nav aria-label="Bereiche" className="beam-sections">
            {sections.map((entry) => (
              <Link
                key={entry.labelKey}
                href={entry.items[0].href}
                aria-current={entry === section ? "true" : undefined}
              >
                {t(entry.labelKey)}
              </Link>
            ))}
          </nav>

          <div className="beam-tools">
            <button type="button" className="beam-search" onClick={() => setWall(true)}>
              <span className="sr-only">Suchen: </span>
              <ToolIcon name="search" className="size-[18px]" />
              <span className="beam-search-hint">Kennzeichen, Kunde, Auftrag</span>
              <kbd aria-hidden>⌘K</kbd>
            </button>
            <GlobalTimerWidget />
            <NotificationBell />
            <AccountMenu />
          </div>
        </div>

        {section ? (
          <nav aria-label={t(section.labelKey)} className="beam-pages">
            <ul ref={row}>
              {section.items.map((item) => (
                <li key={item.href}>
                  <Link href={item.href} aria-current={item.href === current?.href ? "page" : undefined}>
                    <ToolIcon name={item.icon} className="size-[17px]" />
                    {t(item.labelKey)}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>
        ) : null}
      </header>

      <PhoneBar current={current?.href} onMore={() => setWall(true)} />
      <ToolWall open={wall} onClose={() => setWall(false)} sections={sections} current={current?.href} />
    </>
  );
}

const PHONE_ORDER = ["/dashboard", "/auftraege", "/termine", "/kunden", "/fahrzeuge", "/annahme", "/rechnungen"];

/** Thumb bar on phones: the four most used pages and the tool wall. */
function PhoneBar({ current, onMore }: { current?: string; onMore: () => void }) {
  const t = useTranslations();
  const items = flattenNavigationItems(useVisibleSections());
  const picks = PHONE_ORDER.flatMap((href) => items.find((item) => item.href === href) ?? []).slice(0, 4);

  return (
    <nav aria-label="Schnellzugriff" className="phonebar on-steel">
      {picks.map((item) => (
        <Link key={item.href} href={item.href} aria-current={item.href === current ? "page" : undefined}>
          <ToolIcon name={item.icon} className="size-[22px]" />
          {t(item.labelKey)}
        </Link>
      ))}
      <button type="button" onClick={onMore}>
        <ToolIcon name="grid" className="size-[22px]" />
        Mehr
      </button>
    </nav>
  );
}

function AccountMenu() {
  const { data: me } = useMe();
  const t = useTranslations();
  const permissions = usePermissions();
  const leave = useLogout();
  const [open, setOpen] = useState(false);
  const box = useRef<HTMLDivElement>(null);
  const pathname = usePathname();
  const [seen, setSeen] = useState(pathname);

  if (seen !== pathname) {
    setSeen(pathname);
    setOpen(false);
  }

  useEffect(() => {
    if (!open) return;
    const away = (event: MouseEvent) => !box.current?.contains(event.target as Node) && setOpen(false);
    const escape = (event: KeyboardEvent) => {
      if (event.key !== "Escape") return;
      setOpen(false);
      box.current?.querySelector("button")?.focus();
    };
    document.addEventListener("mousedown", away);
    document.addEventListener("keydown", escape);

    return () => {
      document.removeEventListener("mousedown", away);
      document.removeEventListener("keydown", escape);
    };
  }, [open]);

  const name = me?.user.name ?? "";
  const initials = name.split(/\s+/).slice(0, 2).map((part) => part[0] ?? "").join("").toUpperCase();

  return (
    <div ref={box} className="beam-account">
      <button type="button" aria-expanded={open} onClick={() => setOpen(!open)}>
        <span aria-hidden>{initials || "?"}</span>
        <span className="sr-only">Konto {name}</span>
      </button>
      {open ? (
        <div className="beam-menu">
          <p>
            <b>{name}</b>
            <span>{me?.user.email}</span>
          </p>
          {permissions.includes("settings.manage") ? (
            <Link href="/einstellungen">
              <ToolIcon name="settings" className="size-[18px]" />
              {t("Nav.settings")}
            </Link>
          ) : null}
          <a href={`mailto:${branding.supportEmail}`}>
            <ToolIcon name="help-circle" className="size-[18px]" />
            Hilfe und Support
          </a>
          <button type="button" disabled={leave.isPending} onClick={() => leave.mutate()}>
            <ToolIcon name="log-out" className="size-[18px]" />
            {t("Common.logout")}
          </button>
          <LegalLinks className="beam-legal" />
        </div>
      ) : null}
    </div>
  );
}

/** Way back from a detail page to its list. */
export function BackLink() {
  const pathname = usePathname();
  const t = useTranslations();
  const parent = activeItem(pathname, useVisibleSections());

  if (!parent || parent.href === pathname) return null;

  return (
    <nav aria-label="Zurück" className="-mb-2">
      <Link
        href={parent.href}
        className={cn("inline-flex min-h-8 items-center gap-1 pr-2 text-sm font-semibold text-slate-700 hover:text-slate-900 hover:underline")}
      >
        <ChevronLeft className="size-4" aria-hidden />
        {t(parent.labelKey)}
      </Link>
    </nav>
  );
}
