"use client";

import { Suspense, useState } from "react";
import { useSearchParams } from "next/navigation";
import { Button, GateLayout, Input } from "@werkstattos/ui";
import { AuthAlert, AuthField, AuthFormHeader } from "@/components/layout/auth-shell";
import { LegalLinks } from "@/components/legal/legal-links";
import { useRequestPortalMagicLink } from "@/lib/portal/hooks";

function PortalLoginForm() {
  const searchParams = useSearchParams();
  const initialSlug = searchParams.get("werkstatt") ?? "";
  const [companySlug, setCompanySlug] = useState(initialSlug);
  const [email, setEmail] = useState("");
  const [sent, setSent] = useState(false);
  const requestLink = useRequestPortalMagicLink();

  if (sent) {
    return (
      <>
        <AuthFormHeader title="Schauen Sie in Ihr Postfach" subtitle="Falls ein Konto existiert, wurde ein Anmeldelink versendet." />
        <Button variant="secondary" className="h-12 w-full text-base" onClick={() => setSent(false)}>
          Andere Adresse eingeben
        </Button>
      </>
    );
  }

  return (
    <>
      <AuthFormHeader title="Kundenportal" subtitle="Geben Sie Ihre E-Mail-Adresse ein. Wir senden Ihnen einen Anmeldelink, ein Passwort brauchen Sie nicht." />
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault();
          requestLink.mutate({ email, companySlug }, { onSuccess: () => setSent(true) });
        }}
      >
        <AuthField label="Kürzel der Werkstatt" htmlFor="workshop">
          <Input
            id="workshop"
            className="h-12"
            value={companySlug}
            readOnly={Boolean(initialSlug)}
            placeholder="z. B. demo-werkstatt"
            autoCapitalize="none"
            required
            onChange={(event) => setCompanySlug(event.target.value)}
          />
        </AuthField>
        <AuthField label="E-Mail" htmlFor="email">
          <Input id="email" className="h-12" type="email" autoComplete="email" value={email} onChange={(event) => setEmail(event.target.value)} required />
        </AuthField>
        {requestLink.error ? <AuthAlert>{requestLink.error.message}</AuthAlert> : null}
        <Button type="submit" className="h-12 w-full text-base" disabled={requestLink.isPending}>
          Anmeldelink senden
        </Button>
      </form>
    </>
  );
}

export default function PortalLoginPage() {
  return (
    <GateLayout
      name="Portal"
      footer={
        <>
          <span>Ihr Zugang zur Werkstatt</span>
          <LegalLinks />
        </>
      }
    >
      <Suspense fallback={<p className="font-semibold text-slate-600">Portal wird geladen…</p>}>
        <PortalLoginForm />
      </Suspense>
    </GateLayout>
  );
}
