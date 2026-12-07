export type NavItem = {
  href: string;
  labelKey: string;
  icon: string;
  permission: string;
  feature?: string;
};

export type NavSection = {
  labelKey: string;
  items: NavItem[];
};

export const navigationSections: NavSection[] = [
  {
    labelKey: "Nav.menu",
    items: [
      {
        href: "/dashboard",
        labelKey: "Nav.dashboard",
        icon: "layout-dashboard",
        permission: "dashboard.view",
      },
      {
        href: "/kunden",
        labelKey: "Nav.customers",
        icon: "users",
        permission: "customers.view",
      },
      {
        href: "/fahrzeuge",
        labelKey: "Nav.vehicles",
        icon: "car",
        permission: "vehicles.view",
      },
      {
        href: "/rechnungen",
        labelKey: "Nav.invoices",
        icon: "receipt",
        permission: "invoices.manage",
      },
      {
        href: "/angebote",
        labelKey: "Nav.quotes",
        icon: "file-text",
        permission: "quotes.manage",
      },
      {
        href: "/zahlungen",
        labelKey: "Nav.payments",
        icon: "wallet",
        permission: "reports.view_receivables",
      },
    ],
  },
  {
    labelKey: "Nav.workshop",
    items: [
      {
        href: "/auftraege",
        labelKey: "Nav.orders",
        icon: "clipboard-list",
        permission: "work_orders.view",
      },
      {
        href: "/termine",
        labelKey: "Nav.appointments",
        icon: "calendar",
        permission: "appointments.view",
      },
      {
        href: "/auftraege/plantafel",
        labelKey: "Nav.plantafel",
        icon: "calendar-range",
        permission: "appointments.view",
        feature: "plantafel",
      },
      {
        href: "/berichte/datev",
        labelKey: "Nav.datevExport",
        icon: "file-spreadsheet",
        permission: "invoices.manage",
      },
      {
        href: "/annahme",
        labelKey: "Nav.intake",
        icon: "clipboard-pen",
        permission: "inspections.perform",
      },
    ],
  },
  {
    labelKey: "Nav.explore",
    items: [
      {
        href: "/lager",
        labelKey: "Nav.inventory",
        icon: "package",
        permission: "inventory.view",
        feature: "inventory_module",
      },
      {
        href: "/reifenhotel",
        labelKey: "Nav.tireHotel",
        icon: "circle-dot",
        permission: "tire_storage.view",
        feature: "tire_hotel",
      },
      {
        href: "/abos",
        labelKey: "Nav.subscriptions",
        icon: "repeat",
        permission: "subscriptions_customers.manage",
        feature: "subscriptions_module",
      },
      {
        href: "/automationen",
        labelKey: "Nav.automations",
        icon: "workflow",
        permission: "automation.view",
        feature: "automation_engine",
      },
      {
        href: "/team",
        labelKey: "Nav.team",
        icon: "user-cog",
        permission: "employees.view",
      },
      {
        href: "/team/zeiten",
        labelKey: "Nav.timesheet",
        icon: "clock",
        permission: "time.admin.view",
      },
      {
        href: "/einstellungen",
        labelKey: "Nav.settings",
        icon: "settings",
        permission: "settings.manage",
      },
    ],
  },
];

/** @deprecated Use navigationSections */
export const navigation = navigationSections.flatMap((section) => section.items);

export function flattenNavigationItems(
  sections: NavSection[] = navigationSections,
): NavItem[] {
  return sections.flatMap((section) => section.items);
}

export function hasPermission(
  permissions: string[],
  permission: string,
): boolean {
  return permissions.includes(permission);
}

export function canAccessNavItem(
  item: NavItem,
  permissions: string[],
  features: Record<string, boolean> = {},
): boolean {
  if (!hasPermission(permissions, item.permission)) {
    return false;
  }

  if (item.feature && features[item.feature] === false) {
    return false;
  }

  return true;
}

export function filterNavigationSections(
  permissions: string[],
  features: Record<string, boolean> = {},
  sections: NavSection[] = navigationSections,
): NavSection[] {
  return sections
    .map((section) => ({
      ...section,
      items: section.items.filter((item) =>
        canAccessNavItem(item, permissions, features),
      ),
    }))
    .filter((section) => section.items.length > 0);
}

export function getRequiredPermission(pathname: string): string | null {
  if (pathname.startsWith("/onboarding")) {
    return null;
  }

  if (pathname === "/annahme" || pathname.startsWith("/annahme/")) {
    return "inspections.perform";
  }

  if (pathname.startsWith("/station")) {
    return null;
  }

  if (pathname.startsWith("/einstellungen/kiosk")) {
    return "settings.manage";
  }

  const match = flattenNavigationItems()
    .filter(
      (item) =>
        pathname === item.href || pathname.startsWith(`${item.href}/`),
    )
    .sort((left, right) => right.href.length - left.href.length)[0];

  return match?.permission ?? null;
}

export function canAccessRoute(
  pathname: string,
  permissions: string[],
): boolean {
  const required = getRequiredPermission(pathname);

  if (required === null) {
    return true;
  }

  return hasPermission(permissions, required);
}

export function getHomeHref(permissions: string[]): string {
  if (hasPermission(permissions, "dashboard.view")) {
    return "/dashboard";
  }

  if (hasPermission(permissions, "work_orders.view")) {
    return "/auftraege";
  }

  return filterNavigationSections(permissions)[0]?.items[0]?.href ?? "/login";
}

export type BreadcrumbTrailItem = {
  labelKey: string;
  href: string;
};

export function getBreadcrumbTrail(
  pathname: string,
  sections: NavSection[] = navigationSections,
  homeHref = "/dashboard",
): BreadcrumbTrailItem[] {
  const match = flattenNavigationItems(sections)
    .filter(
      (item) => pathname === item.href || pathname.startsWith(`${item.href}/`),
    )
    .sort((left, right) => right.href.length - left.href.length)[0];

  const homeItem = flattenNavigationItems(sections).find(
    (item) => item.href === homeHref,
  );

  const trail: BreadcrumbTrailItem[] = [
    {
      labelKey: homeItem?.labelKey ?? "Nav.dashboard",
      href: homeHref,
    },
  ];

  if (match && match.href !== homeHref) {
    trail.push({ labelKey: match.labelKey, href: match.href });
  }

  return trail;
}
