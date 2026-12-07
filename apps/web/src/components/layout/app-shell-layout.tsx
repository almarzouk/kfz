"use client";

import { usePathname } from "next/navigation";
import { cn } from "@werkstattos/ui";
import { AppBreadcrumbs, AppSidebar, AppTopbar } from "@/components/layout/app-shell";
import { AppAuthGuard } from "@/components/auth/app-auth-guard";
import { BillingStatusBanner } from "@/components/billing/billing-status-banner";
import { DemoModeBanner, DemoModeNotice } from "@/components/layout/demo-mode-banner";
import { PermissionGuard } from "@/components/auth/permission-guard";

export function AppShellLayout({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();
  const isOnboarding = pathname.startsWith("/onboarding");
  const isKanbanPage = pathname === "/auftraege";

  return (
    <AppAuthGuard>
      <DemoModeNotice />
      {isOnboarding ? (
        <div className="min-h-screen bg-surface-canvas">{children}</div>
      ) : (
        <div className="flex h-screen overflow-hidden bg-surface-canvas">
          <AppSidebar />
          <div className="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
            <AppTopbar />
            <DemoModeBanner />
            <BillingStatusBanner />
            <main
              className={cn(
                "page-enter flex-1 px-6 py-5 lg:px-8",
                isKanbanPage ? "flex min-h-0 flex-col overflow-hidden" : "overflow-y-auto",
              )}
            >
              <PermissionGuard>
                <div
                  className={cn(
                    "page-stack mx-auto w-full",
                    isKanbanPage
                      ? "flex min-h-0 max-w-none flex-1 overflow-hidden"
                      : "max-w-[1400px]",
                  )}
                >
                  <AppBreadcrumbs />
                  {children}
                </div>
              </PermissionGuard>
            </main>
          </div>
        </div>
      )}
    </AppAuthGuard>
  );
}
