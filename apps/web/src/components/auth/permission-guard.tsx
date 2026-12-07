"use client";

import type { ReactNode } from "react";
import { useEffect } from "react";
import { usePathname, useRouter } from "next/navigation";
import { ForbiddenScreen } from "@/components/auth/forbidden-screen";
import { useMe, usePermissions } from "@/lib/auth/hooks";
import { canAccessRoute, getHomeHref } from "@/lib/navigation";

export function PermissionGuard({ children }: { children: ReactNode }) {
  const pathname = usePathname();
  const router = useRouter();
  const { data, isLoading } = useMe();
  const permissions = usePermissions();
  const allowed = canAccessRoute(pathname, permissions);
  const home = getHomeHref(permissions);
  const bounceFromDashboard =
    !allowed && pathname === "/dashboard" && home !== "/dashboard";

  useEffect(() => {
    if (bounceFromDashboard) {
      router.replace(home);
    }
  }, [bounceFromDashboard, home, router]);

  if (isLoading && !data) {
    return null;
  }

  if (!allowed) {
    if (bounceFromDashboard) {
      return null;
    }

    return <ForbiddenScreen />;
  }

  return children;
}
