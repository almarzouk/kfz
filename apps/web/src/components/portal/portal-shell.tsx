"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { ToolIcon } from "@werkstattos/ui";
import type { PortalBranding } from "@/lib/portal/api";
import { usePortalSession } from "@/lib/portal/hooks";

const NAV = [
  { href: "/portal", label: "Übersicht", icon: "car" },
  { href: "/portal/fahrzeuge", label: "Fahrzeuge", icon: "circle-dot" },
  { href: "/portal/termine", label: "Termine", icon: "calendar" },
  { href: "/portal/rechnungen", label: "Rechnungen", icon: "receipt" },
  { href: "/portal/abos", label: "Abos", icon: "repeat" },
  { href: "/portal/profil", label: "Profil", icon: "user-cog" },
] as const;

type PortalShellProps = {
  branding?: PortalBranding | null;
  children: React.ReactNode;
};

/** Dark text on light brand colours, white text on dark ones. */
function inkOn(hex: string) {
  const value = Number.parseInt(hex.replace("#", ""), 16);
  if (Number.isNaN(value)) return "#1c2120";
  const [r, g, b] = [value >> 16, (value >> 8) & 255, value & 255].map((part) => {
    const share = part / 255;

    return share <= 0.03928 ? share / 12.92 : ((share + 0.055) / 1.055) ** 2.4;
  });

  return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.19 ? "#1c2120" : "#ffffff";
}

/** The customer sees the brand of the workshop on the same crane beam. */
export function PortalShell({ branding, children }: PortalShellProps) {
  const pathname = usePathname();
  // While a sign-in link is being redeemed there is no session yet. Asking for one at the same
  // time opens a second session, and the redeeming request then fails its CSRF check.
  const { data: session } = usePortalSession(!pathname.startsWith("/portal/auth"));
  const brand = branding ?? session?.branding;
  const primary = brand?.primary_color ?? "#ff5f0a";
  const active = (href: string) => (href === "/portal" ? pathname === href : pathname === href || pathname.startsWith(`${href}/`));

  return (
    <div
      className={session?.authenticated ? "shell-body min-h-screen" : "min-h-screen"}
      style={{ "--orange": primary, "--on-brand": inkOn(primary) } as React.CSSProperties}
    >
      <header className="beam on-steel portal-beam">
        <div className="beam-top steel">
          <Link href="/portal" className="beam-brand">
            {brand?.logo_url ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={brand.logo_url} alt="" className="h-10 w-auto rounded-sm bg-white object-contain p-1" />
            ) : (
              <i className="portal-mark" aria-hidden>
                {(brand?.name ?? "K").slice(0, 1)}
              </i>
            )}
            <span>
              <b>{brand?.name ?? "Kundenportal"}</b>
              <small>Ihr Zugang zur Werkstatt</small>
            </span>
          </Link>
        </div>
        {session?.authenticated ? (
          <nav aria-label="Kundenportal" className="beam-pages">
            <ul>
              {NAV.map((item) => (
                <li key={item.href}>
                  <Link href={item.href} aria-current={active(item.href) ? "page" : undefined}>
                    <ToolIcon name={item.icon} className="size-[17px]" />
                    {item.label}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>
        ) : null}
      </header>
      <main>{children}</main>
      {session?.authenticated ? (
        <nav aria-label="Schnellzugriff" className="phonebar on-steel">
          {NAV.filter((item) => item.label !== "Abos").map((item) => (
            <Link key={item.href} href={item.href} aria-current={active(item.href) ? "page" : undefined}>
              <ToolIcon name={item.icon} className="size-[22px]" />
              {item.label}
            </Link>
          ))}
        </nav>
      ) : null}
    </div>
  );
}
