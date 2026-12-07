"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useEffect, useState, type ReactNode } from "react";
import {
  Activity,
  Building2,
  CreditCard,
  Eye,
  LayoutDashboard,
  Lock,
  LogOut,
  Menu,
  MessageSquare,
  ScrollText,
  ShieldCheck,
  Users,
  X,
  type LucideIcon,
} from "lucide-react";
import { Avatar, cn } from "@werkstattos/ui";
import { onDemoModeBlocked } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { productName } from "@/lib/branding";

type NavItem = { href: string; label: string; icon: LucideIcon };

const navSections: { label: string; items: NavItem[] }[] = [
  {
    label: "Plattform",
    items: [
      { href: "/", label: "Übersicht", icon: LayoutDashboard },
      { href: "/werkstaetten", label: "Werkstätten", icon: Building2 },
      { href: "/benutzer", label: "Benutzer", icon: Users },
      { href: "/tarife", label: "Tarife & Abos", icon: CreditCard },
    ],
  },
  {
    label: "Betrieb",
    items: [
      { href: "/audit-log", label: "Audit-Log", icon: ScrollText },
      { href: "/system", label: "Systemstatus", icon: Activity },
      { href: "/sms-outbox", label: "SMS-Outbox (Demo)", icon: MessageSquare },
    ],
  },
];

function isActive(pathname: string, href: string): boolean {
  return href === "/" ? pathname === "/" : pathname === href || pathname.startsWith(`${href}/`);
}

function Sidebar({ onNavigate }: { onNavigate?: () => void }) {
  const pathname = usePathname();
  const router = useRouter();
  const { admin, logout } = useAuth();
  const [loggingOut, setLoggingOut] = useState(false);

  async function handleLogout() {
    setLoggingOut(true);
    await logout().catch(() => undefined);
    router.replace("/login");
  }

  return (
    <aside className="flex h-full w-[248px] shrink-0 flex-col border-r border-slate-200 bg-white">
      <div className="flex items-center gap-3 px-4 py-5">
        <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-500 text-white">
          <ShieldCheck className="h-5 w-5" strokeWidth={2} aria-hidden />
        </div>
        <div className="min-w-0">
          <p className="truncate text-sm font-bold text-slate-900">{productName}</p>
          <p className="truncate text-xs text-slate-500">Plattform-Admin</p>
        </div>
      </div>

      <nav className="min-h-0 flex-1 space-y-5 overflow-y-auto px-3 pb-3" aria-label="Hauptnavigation">
        {navSections.map((section) => (
          <div key={section.label}>
            <p className="mb-1 px-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
              {section.label}
            </p>
            <ul className="space-y-0.5">
              {section.items.map((item) => {
                const active = isActive(pathname, item.href);
                const Icon = item.icon;

                return (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      onClick={onNavigate}
                      aria-current={active ? "page" : undefined}
                      className={cn(
                        "flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors",
                        active
                          ? "bg-brand-500 text-white"
                          : "text-slate-600 hover:bg-slate-100 hover:text-slate-900",
                      )}
                    >
                      <Icon
                        className={cn("h-[18px] w-[18px]", active ? "text-white" : "text-slate-400")}
                        strokeWidth={1.75}
                        aria-hidden
                      />
                      {item.label}
                    </Link>
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </nav>

      <div className="shrink-0 border-t border-slate-100 p-3">
        <div className="flex items-center gap-2.5 rounded-lg px-2 py-2">
          <Avatar name={admin?.name ?? ""} size="sm" />
          <div className="min-w-0 flex-1">
            <p className="truncate text-sm font-medium text-slate-900">{admin?.name}</p>
            <p className="truncate text-xs text-slate-500">{admin?.email}</p>
          </div>
        </div>
        <button
          type="button"
          onClick={handleLogout}
          disabled={loggingOut}
          className="mt-1 flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 disabled:opacity-60"
        >
          <LogOut className="h-[18px] w-[18px] text-slate-400" strokeWidth={1.75} aria-hidden />
          Abmelden
        </button>
      </div>
    </aside>
  );
}

function DemoBanner() {
  return (
    <div
      role="status"
      className="flex items-center gap-2 border-b border-sky-200 bg-sky-50 px-6 py-2 text-sm text-sky-900 lg:px-8"
    >
      <Eye className="h-4 w-4 shrink-0" aria-hidden />
      <span className="font-medium">Demo-Modus – Änderungen sind deaktiviert</span>
      <span className="hidden text-sky-700 sm:inline">
        Sie können alles ansehen; Aktionen werden vom Server abgelehnt.
      </span>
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
      className="animate-slide-up fixed bottom-6 right-6 z-50 flex max-w-sm items-start gap-3 rounded-xl border border-sky-200 bg-white px-4 py-3 text-sm text-slate-800"
    >
      <Lock className="mt-0.5 h-4 w-4 shrink-0 text-sky-600" aria-hidden />
      <div>
        <p className="font-medium">{message}</p>
        <p className="mt-0.5 text-slate-500">Im Demo-Zugang können Daten nur angesehen werden.</p>
      </div>
      <button
        type="button"
        onClick={() => setMessage(null)}
        className="ml-2 text-slate-400 hover:text-slate-600"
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
  const [mobileOpen, setMobileOpen] = useState(false);

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect -- close the drawer after navigation
    setMobileOpen(false);
  }, [pathname]);

  return (
    <div className="flex h-screen overflow-hidden bg-surface-canvas">
      <div className="hidden lg:flex">
        <Sidebar />
      </div>

      {mobileOpen ? (
        <div className="fixed inset-0 z-40 flex lg:hidden">
          <button
            type="button"
            className="absolute inset-0 bg-slate-900/30"
            aria-label="Navigation schließen"
            onClick={() => setMobileOpen(false)}
          />
          <div className="relative animate-fade-in">
            <Sidebar onNavigate={() => setMobileOpen(false)} />
          </div>
        </div>
      ) : null}

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 lg:hidden">
          <button
            type="button"
            onClick={() => setMobileOpen(true)}
            className="rounded-lg p-2 text-slate-600 hover:bg-slate-100"
            aria-label="Navigation öffnen"
          >
            <Menu className="h-5 w-5" aria-hidden />
          </button>
          <span className="text-sm font-semibold text-slate-900">{productName} · Admin</span>
        </header>
        {admin?.is_demo ? <DemoBanner /> : null}
        <main className="min-h-0 flex-1 overflow-y-auto">
          <div className="mx-auto w-full max-w-[1280px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">{children}</div>
        </main>
      </div>
      <DemoModeNotice />
    </div>
  );
}
