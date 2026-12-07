"use client";

import { Suspense, useState } from "react";
import { useSearchParams } from "next/navigation";
import { Button, Input } from "@werkstattos/ui";
import { PortalShell } from "@/components/portal/portal-shell";
import { useRequestPortalMagicLink } from "@/lib/portal/hooks";

function PortalLoginContent() {
  const searchParams = useSearchParams();
  const initialSlug = searchParams.get("werkstatt") ?? "";
  const [companySlug, setCompanySlug] = useState(initialSlug);
  const [email, setEmail] = useState("");
  const [sent, setSent] = useState(false);
  const requestLink = useRequestPortalMagicLink();

  return (
    <PortalShell>
      <div className="mx-auto max-w-md px-4 py-10">
        <div className="rounded-2xl border border-slate-200 bg-white p-6">
          <h1 className="text-xl font-semibold text-slate-900">Kundenportal</h1>
          <p className="mt-2 text-sm text-slate-600">
            Geben Sie Ihre E-Mail-Adresse ein. Wir senden Ihnen einen Anmeldelink.
          </p>

          {sent ? (
            <p className="mt-4 text-sm text-green-700">
              Falls ein Konto existiert, wurde ein Anmeldelink versendet.
            </p>
          ) : (
            <form
              className="mt-5 space-y-4"
              onSubmit={async (event) => {
                event.preventDefault();
                await requestLink.mutateAsync({ email, companySlug });
                setSent(true);
              }}
            >
              <label className="block space-y-1 text-sm">
                <span className="font-medium text-slate-700">Werkstatt-Kürzel</span>
                <Input
                  value={companySlug}
                  readOnly={Boolean(initialSlug)}
                  placeholder="z. B. demo-werkstatt"
                  onChange={(event) => setCompanySlug(event.target.value)}
                />
              </label>
              <label className="block space-y-1 text-sm">
                <span className="font-medium text-slate-700">E-Mail</span>
                <Input
                  type="email"
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                  required
                />
              </label>
              {requestLink.error ? (
                <p className="text-sm text-red-600">{requestLink.error.message}</p>
              ) : null}
              <Button type="submit" className="w-full" disabled={!companySlug || requestLink.isPending}>
                Anmeldelink senden
              </Button>
            </form>
          )}
        </div>
      </div>
    </PortalShell>
  );
}

export default function PortalLoginPage() {
  return (
    <Suspense
      fallback={
        <PortalShell>
          <div className="mx-auto max-w-md px-4 py-10 text-sm text-slate-600">Portal wird geladen…</div>
        </PortalShell>
      }
    >
      <PortalLoginContent />
    </Suspense>
  );
}
