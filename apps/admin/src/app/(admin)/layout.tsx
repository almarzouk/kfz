"use client";

import { usePathname, useRouter } from "next/navigation";
import { useEffect } from "react";
import { AdminShell } from "@/components/admin-shell";
import { FullPageLoader } from "@/components/full-page-loader";
import { useAuth } from "@/lib/auth";

/** Auth guard: unauthenticated visitors are sent to /login (and back afterwards). */
export default function AdminLayout({ children }: { children: React.ReactNode }) {
  const { status } = useAuth();
  const router = useRouter();
  const pathname = usePathname();

  useEffect(() => {
    if (status === "guest") {
      const next = pathname && pathname !== "/" ? `?next=${encodeURIComponent(pathname)}` : "";
      router.replace(`/login${next}`);
    }
  }, [status, pathname, router]);

  if (status !== "authenticated") {
    return <FullPageLoader />;
  }

  return <AdminShell>{children}</AdminShell>;
}
