"use client";

import { Suspense, useEffect, useRef, useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { PortalShell } from "@/components/portal/portal-shell";
import { useExchangePortalToken } from "@/lib/portal/hooks";

function PortalVerifyContent() {
  const searchParams = useSearchParams();
  const token = searchParams.get("token") ?? "";
  const exchange = useExchangePortalToken();
  const router = useRouter();
  const [error, setError] = useState<string | null>(null);
  // The link works once, so it must not be sent again on a second render.
  const sent = useRef(false);

  useEffect(() => {
    if (!token || sent.current) {
      return;
    }
    sent.current = true;

    exchange
      .mutateAsync(token)
      .then(() => router.replace("/portal"))
      .catch((nextError: Error) => setError(nextError.message));
  }, [token, exchange, router]);

  return (
    <PortalShell branding={exchange.data?.branding}>
      <div className="mx-auto max-w-md px-4 py-16 text-center text-lg font-semibold text-slate-700">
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
          <div className="mx-auto max-w-md px-4 py-16 text-center text-lg font-semibold text-slate-700">
            Anmeldung wird vorbereitet…
          </div>
        </PortalShell>
      }
    >
      <PortalVerifyContent />
    </Suspense>
  );
}
