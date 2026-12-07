"use client";

import { usePathname, useRouter } from "next/navigation";
import { useEffect, type ReactNode } from "react";
import { ApiClientError, setAuthErrorHandler } from "@/lib/api";

const PUBLIC_AUTH_PREFIXES = [
  "/login",
  "/registrieren",
  "/forgot",
  "/reset",
  "/invite",
] as const;

function isPublicAuthRoute(pathname: string): boolean {
  return PUBLIC_AUTH_PREFIXES.some(
    (prefix) => pathname === prefix || pathname.startsWith(`${prefix}/`),
  );
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();

  useEffect(() => {
    setAuthErrorHandler((error: ApiClientError) => {
      if (error.status !== 401) {
        return;
      }

      if (isPublicAuthRoute(pathname)) {
        return;
      }

      router.replace("/login");
    });

    return () => setAuthErrorHandler(null);
  }, [pathname, router]);

  return children;
}
