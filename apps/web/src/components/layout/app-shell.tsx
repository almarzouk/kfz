"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { ChevronDown as LucideChevronDown, HelpCircle } from "lucide-react";
import { Avatar, cn, SearchInput } from "@werkstattos/ui";
import {
  navigationSections,
  filterNavigationSections,
  getBreadcrumbTrail,
  getHomeHref,
} from "@/lib/navigation";
import { branding } from "@/lib/branding";
import { LegalLinks } from "@/components/legal/legal-links";
import { authKeys, logout } from "@/lib/auth/api";
import { useDashboard } from "@/lib/dashboard/hooks";
import { useClearMe, useFeatures, useMe, usePermissions } from "@/lib/auth/hooks";
import { GlobalTimerWidget } from "@/components/time/global-timer-widget";
import { NotificationBell } from "@/components/notifications/notification-bell";
import { ChevronDown, NavIcon } from "@/components/layout/nav-icons";

export function AppSidebar() {
  const pathname = usePathname();
  const router = useRouter();
  const t = useTranslations();
  const queryClient = useQueryClient();
  const clearMe = useClearMe();
  const { data: me } = useMe();
  const permissions = usePermissions();
  const { data: dashboard } = useDashboard({
    enabled: permissions.includes("dashboard.view"),
  });
  const features = useFeatures();
  const visibleSections = filterNavigationSections(permissions, features);

  const [collapsed, setCollapsed] = useState<Record<string, boolean>>({});

  const logoutMutation = useMutation({
    mutationFn: logout,
    onSuccess: () => {
      clearMe();
      queryClient.removeQueries({ queryKey: authKeys.me });
      router.replace("/login");
    },
  });

  function toggleSection(labelKey: string) {
    setCollapsed((current) => ({
      ...current,
      [labelKey]: !current[labelKey],
    }));
  }

  return (
    <aside className="flex h-full w-[240px] shrink-0 flex-col border-r border-slate-200 bg-white">
      <div className="flex items-center gap-3 px-4 py-5">
        <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-500 text-sm font-bold text-white">
          W
        </div>
        <div className="min-w-0">
          <p className="truncate text-sm font-bold text-slate-900">
            {branding.productName}
          </p>
          <p className="truncate text-xs text-slate-500">
            {me?.company.name ?? "Werkstatt"}
          </p>
        </div>
      </div>

      <nav className="min-h-0 flex-1 space-y-4 overflow-y-auto px-3 pb-3">
        {visibleSections.map((section) => {
          const isCollapsed = collapsed[section.labelKey] ?? false;

          return (
            <div key={section.labelKey}>
              <button
                type="button"
                onClick={() => toggleSection(section.labelKey)}
                className="mb-1 flex w-full items-center justify-between rounded-md px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-600"
              >
                {t(section.labelKey)}
                <ChevronDown
                  className={cn(
                    "h-3.5 w-3.5 transition-transform duration-150",
                    isCollapsed && "-rotate-90",
                  )}
                />
              </button>
              <ul
                className={cn(
                  "space-y-0.5 overflow-hidden transition-all duration-150",
                  isCollapsed ? "max-h-0 opacity-0" : "max-h-[500px] opacity-100",
                )}
              >
                {section.items.map((item) => {
                  const active =
                    pathname === item.href ||
                    pathname.startsWith(`${item.href}/`);

                  return (
                    <li key={item.href}>
                      <Link
                        href={item.href}
                        className={cn(
                          "flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm transition-colors",
                          active
                            ? "bg-brand-500 font-medium text-white"
                            : "font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900",
                        )}
                      >
                        <span className={active ? "text-white" : "text-slate-400"}>
                          <NavIcon name={item.icon} />
                        </span>
                        {t(item.labelKey)}
                      </Link>
                    </li>
                  );
                })}
              </ul>
            </div>
          );
        })}
      </nav>

      <div className="shrink-0 border-t border-slate-100 px-3 py-3">
        <p className="mb-2 px-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
          Live Data
        </p>
        <dl className="space-y-0 divide-y divide-slate-100 text-sm">
          <div className="flex items-center justify-between px-2.5 py-2">
            <dt className="text-slate-500">Offene Aufträge</dt>
            <dd className="font-semibold tabular-nums text-slate-900">
              {dashboard?.kpis.open_work_orders_count ?? "—"}
            </dd>
          </div>
          <div className="flex items-center justify-between px-2.5 py-2">
            <dt className="text-slate-500">Heute Termine</dt>
            <dd className="font-semibold tabular-nums text-slate-900">
              {dashboard?.kpis.today_appointments_count ?? "—"}
            </dd>
          </div>
          {permissions.includes("invoices.manage") ? (
            <div className="flex items-center justify-between px-2.5 py-2">
              <dt className="text-slate-500">Offene Rechnungen</dt>
              <dd className="font-semibold tabular-nums text-slate-900">
                {dashboard?.kpis.open_invoices_count ?? "—"}
              </dd>
            </div>
          ) : null}
        </dl>

        <div className="mt-2 space-y-0.5">
          {permissions.includes("settings.manage") ? (
            <Link
              href="/einstellungen"
              className="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
            >
              <span className="text-slate-400">
                <NavIcon name="settings" />
              </span>
              {t("Nav.settings")}
            </Link>
          ) : null}
          <a
            href={`mailto:${branding.supportEmail}`}
            className="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
          >
            <span className="text-slate-400">
              <HelpCircle className="h-[18px] w-[18px]" strokeWidth={1.75} />
            </span>
            Hilfe & Support
          </a>
          <LegalLinks className="px-2.5 py-2 text-[11px] leading-relaxed text-slate-400" />
          <button
            type="button"
            disabled={logoutMutation.isPending}
            onClick={() => logoutMutation.mutate()}
            className="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
          >
            <span className="text-slate-400">
              <NavIcon name="log-out" />
            </span>
            {t("Common.logout")}
          </button>
        </div>
      </div>
    </aside>
  );
}

export function AppBreadcrumbs() {
  const pathname = usePathname();
  const t = useTranslations();
  const permissions = usePermissions();
  const homeHref = getHomeHref(permissions);

  const breadcrumbItems = getBreadcrumbTrail(
    pathname,
    navigationSections,
    homeHref,
  ).map((item) => ({
    label: t(item.labelKey),
    href: item.href,
  }));

  if (breadcrumbItems.length === 0) return null;

  return (
    <nav aria-label="Breadcrumb" className="flex items-center gap-1.5 text-xs text-slate-400">
      <span className="font-medium text-slate-500">{branding.productName}</span>
      {breadcrumbItems.map((item) => (
        <span key={item.href} className="flex items-center gap-1.5">
          <span className="text-slate-300">›</span>
          <Link href={item.href} className="hover:text-slate-700">
            {item.label}
          </Link>
        </span>
      ))}
    </nav>
  );
}

export function AppTopbar() {
  const { data: me } = useMe();
  const t = useTranslations();

  return (
    <header className="sticky top-0 z-10 shrink-0 border-b border-slate-200 bg-white px-6 py-3 lg:px-8">
      <div className="flex items-center gap-4">
        <div className="mx-auto w-full max-w-xl flex-1">
          <SearchInput
            placeholder={t("Common.search")}
            shortcut="⌘K"
            className="w-full"
          />
        </div>

        <div className="flex shrink-0 items-center gap-2">
          <GlobalTimerWidget />
          <NotificationBell />
          <div className="flex items-center gap-2 rounded-full border border-slate-200 py-1 pl-1 pr-2.5">
            <Avatar name={me?.user.name ?? ""} size="sm" />
            <span className="hidden text-sm font-medium text-slate-800 sm:inline">
              {me?.user.name?.split(" ")[0] ?? "…"}
            </span>
            <LucideChevronDown className="hidden h-3.5 w-3.5 text-slate-400 sm:block" />
          </div>
        </div>
      </div>
    </header>
  );
}
