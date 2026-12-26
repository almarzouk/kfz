"use client";

import { usePathname } from "next/navigation";
import { cn } from "@werkstattos/ui";
import { BackLink, CraneBeam } from "@/components/layout/app-shell";
import { AppAuthGuard } from "@/components/auth/app-auth-guard";
import { BillingStatusBanner } from "@/components/billing/billing-status-banner";
import { DemoModeBanner, DemoModeNotice } from "@/components/layout/demo-mode-banner";
import { PermissionGuard } from "@/components/auth/permission-guard";

/** Pages that lay out their own full width. */
const EDGE_TO_EDGE = ["/dashboard", "/auftraege"];

export function AppShellLayout({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();
  const isOnboarding = pathname.startsWith("/onboarding");
  const wide = EDGE_TO_EDGE.includes(pathname);

  return (
    <AppAuthGuard>
      <DemoModeNotice />
      {isOnboarding ? (
        <div className="concrete min-h-screen">{children}</div>
      ) : (
        <div className="shell-body flex min-h-dvh flex-col">
          <CraneBeam />
          <DemoModeBanner />
          <BillingStatusBanner />
          <main id="inhalt" tabIndex={-1} className={cn("flex-1 outline-none", !wide && "shell-main")}>
            <PermissionGuard>
              {wide ? (
                children
              ) : (
                <div className="page-stack mx-auto w-full max-w-[1480px]">
                  <BackLink />
                  {children}
                </div>
              )}
            </PermissionGuard>
          </main>
        </div>
      )}
    </AppAuthGuard>
  );
}
