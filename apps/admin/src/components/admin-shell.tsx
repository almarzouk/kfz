"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { Eye, Lock, X } from "lucide-react";
import { HallMark, ToolIcon } from "@werkstattos/ui";
import { onDemoModeBlocked } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { productName } from "@/lib/branding";

const PAGES = [
  { href: "/", label: "Übersicht", icon: "layout-dashboard" },
  { href: "/werkstaetten", label: "Werkstätten", icon: "building" },
  { href: "/benutzer", label: "Benutzer", icon: "users" },
  { href: "/tarife", label: "Tarife & Abos", icon: "wallet" },
  { href: "/system", label: "Systemstatus", icon: "pulse" },
  { href: "/audit-log", label: "Audit-Log", icon: "file-text" },
  { href: "/sms-outbox", label: "SMS-Outbox (Demo)", icon: "message" },
] as const;

const PHONE_PAGES = PAGES.slice(0, 4);

function isActive(pathname: string, href: string): boolean {
  return href === "/" ? pathname === "/" : pathname === href || pathname.startsWith(`${href}/`);
}

function Account() {
  const { admin, logout } = useAuth();
  const router = useRouter();
  const [open, setOpen] = useState(false);
  const [leaving, setLeaving] = useState(false);
  const box = useRef<HTMLDivElement>(null);
  const name = admin?.name ?? "";
  const initials = name
    .split(/[\s-]+/)
    .slice(0, 2)
    .map((part) => part[0] ?? "")
    .join("")
    .toUpperCase();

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
            <span>{admin?.email}</span>
          </p>
          <button
            type="button"
            disabled={leaving}
            onClick={async () => {
              setLeaving(true);
              await logout().catch(() => undefined);
              router.replace("/login");
            }}
          >
            <ToolIcon name="log-out" className="size-[18px]" />
            Abmelden
          </button>
        </div>
      ) : null}
    </div>
  );
}

/** All pages as tools on the wall, for phones. */
function PageWall({ open, onClose, pathname }: { open: boolean; onClose: () => void; pathname: string }) {
  const dialog = useRef<HTMLDialogElement>(null);

  useEffect(() => {
    const element = dialog.current;
    if (!element) return;
    if (open && !element.open) element.showModal();
    if (!open && element.open) element.close();
  }, [open]);

  return (
    <dialog
      ref={dialog}
      className="toolwall"
      aria-label="Alle Seiten"
      onClose={onClose}
      onClick={(event) => event.target === event.currentTarget && onClose()}
    >
      {open ? (
        <div className="toolwall-body pegboard">
          <div className="toolwall-search steel on-steel">
            <p className="flex-1 text-xl font-extrabold">Plattform</p>
            <button type="button" onClick={onClose} aria-label="Navigation schließen">
              <X className="size-5" aria-hidden />
            </button>
          </div>
          <nav className="toolwall-scroll toolwall-shelf" aria-label="Alle Seiten">
            <ul>
              {PAGES.map((page) => (
                <li key={page.href}>
                  <Link href={page.href} onClick={onClose} aria-current={isActive(pathname, page.href) ? "page" : undefined}>
                    <ToolIcon name={page.icon} className="toolwall-tool" />
                    {page.label}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>
        </div>
      ) : null}
    </dialog>
  );
}

function DemoBanner() {
  return (
    <div role="status" className="flex items-center gap-2 bg-sky-700 px-[clamp(16px,2.4vw,36px)] py-1.5 text-sm text-white">
      <Eye className="h-4 w-4 shrink-0" aria-hidden />
      <span className="font-medium">Demo-Modus, Änderungen sind gesperrt</span>
      <span className="hidden text-sky-50 sm:inline">Sie können alles ansehen.</span>
    </div>
  );
}

const NOTICE_MS = 4500;

/** Toast shown whenever the API answers a write with 403 demo_mode. */
function DemoModeNotice() {
  const [message, setMessage] = useState<string | null>(null);

  useEffect(() => {
    let timer: ReturnType<typeof setTimeout> | undefined;
    const unsubscribe = onDemoModeBlocked((error) => {
      setMessage(error.message);
      clearTimeout(timer);
      timer = setTimeout(() => setMessage(null), NOTICE_MS);
    });

    return () => {
      unsubscribe();
      clearTimeout(timer);
    };
  }, []);

  if (!message) {
    return null;
  }

  return (
    <div
      role="alert"
      aria-live="assertive"
      className="shadow-dropdown fixed bottom-20 right-4 z-50 flex max-w-sm items-start gap-3 rounded-xl bg-white px-4 py-3 text-sm text-slate-800 md:bottom-6 md:right-6"
    >
      <Lock className="mt-0.5 h-4 w-4 shrink-0 text-sky-700" aria-hidden />
      <div>
        <p className="font-bold">{message}</p>
        <p className="mt-0.5 text-slate-600">Im Demo-Zugang können Daten nur angesehen werden.</p>
      </div>
      <button
        type="button"
        onClick={() => setMessage(null)}
        className="ml-2 text-slate-600 hover:text-slate-900"
        aria-label="Hinweis schließen"
      >
        <X className="h-4 w-4" aria-hidden />
      </button>
    </div>
  );
}

export function AdminShell({ children }: { children: ReactNode }) {
  const { admin } = useAuth();
  const pathname = usePathname();
  const [wall, setWall] = useState(false);

  return (
    <div className="shell-body min-h-screen">
      <header className="beam on-steel">
        <a href="#inhalt" className="beam-skip">
          Zum Inhalt springen
        </a>
        <div className="beam-top steel">
          <Link href="/" className="beam-brand">
            <HallMark className="beam-mark" />
            <span>
              <b>{productName}</b>
              <small>Plattform-Admin</small>
            </span>
          </Link>
          <div className="beam-tools">
            <Account />
          </div>
        </div>
        <nav aria-label="Hauptnavigation" className="beam-pages">
          <ul>
            {PAGES.map((page) => (
              <li key={page.href}>
                <Link href={page.href} aria-current={isActive(pathname, page.href) ? "page" : undefined}>
                  <ToolIcon name={page.icon} className="size-[17px]" />
                  {page.label}
                </Link>
              </li>
            ))}
          </ul>
        </nav>
      </header>

      {admin?.is_demo ? <DemoBanner /> : null}

      <main id="inhalt" tabIndex={-1} className={pathname === "/" ? "outline-none" : "shell-main mx-auto max-w-[1480px] outline-none"}>
        {children}
      </main>

      <nav aria-label="Schnellzugriff" className="phonebar on-steel">
        {PHONE_PAGES.map((page) => (
          <Link key={page.href} href={page.href} aria-current={isActive(pathname, page.href) ? "page" : undefined}>
            <ToolIcon name={page.icon} className="size-[22px]" />
            {page.label.replace(" & Abos", "")}
          </Link>
        ))}
        <button type="button" onClick={() => setWall(true)} aria-label="Mehr, Navigation öffnen">
          <ToolIcon name="grid" className="size-[22px]" />
          Mehr
        </button>
      </nav>
      <PageWall open={wall} onClose={() => setWall(false)} pathname={pathname} />
      <DemoModeNotice />
    </div>
  );
}
