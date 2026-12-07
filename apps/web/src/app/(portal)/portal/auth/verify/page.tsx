"use client";

import { Suspense, useEffect, useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { PortalShell } from "@/components/portal/portal-shell";
import { useExchangePortalToken } from "@/lib/portal/hooks";

function PortalVerifyContent() {
  const searchParams = useSearchParams();
  const token = searchParams.get("token") ?? "";
  const exchange = useExchangePortalToken();
  const router = useRouter();
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!token) {
      return;
    }

    exchange
      .mutateAsync(token)
      .then(() => router.replace("/portal"))
      .catch((nextError: Error) => setError(nextError.message));
  }, [token, exchange, router]);

  return (
    <PortalShell branding={exchange.data?.branding}>
      <div className="mx-auto max-w-md px-4 py-16 text-center text-sm text-slate-600">
        {(token ? error : "Kein Token vorhanden.") ?? "Anmeldung wird vorbereitet…"}
      </div>
    </PortalShell>
  );
}

export default function PortalVerifyPage() {
  return (
    <Suspense
      fallback={
        <PortalShell>
          <div className="mx-auto max-w-md px-4 py-16 text-center text-sm text-slate-600">
            Anmeldung wird vorbereitet…
          </div>
        </PortalShell>
      }
    >
      <PortalVerifyContent />
    </Suspense>
  );
}
