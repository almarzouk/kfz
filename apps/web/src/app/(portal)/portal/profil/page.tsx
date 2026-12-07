"use client";

import { useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { PortalShell } from "@/components/portal/portal-shell";
import { portalExportUrl, type ConsentChannel } from "@/lib/portal/api";
import {
  usePortalProfile,
  usePortalSession,
  useRequestPortalDeletion,
  useUpdatePortalConsent,
  useUpdatePortalProfile,
} from "@/lib/portal/hooks";

const CONSENT_LABELS: Record<ConsentChannel, string> = {
  email_marketing: "E-Mail Marketing",
  sms: "SMS",
  whatsapp: "WhatsApp",
  phone: "Telefon",
};

export default function PortalProfilePage() {
  const { data: session } = usePortalSession();
  const { data: profile, isLoading } = usePortalProfile();
  const updateProfile = useUpdatePortalProfile();
  const updateConsent = useUpdatePortalConsent();
  const requestDeletion = useRequestPortalDeletion();
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [mobile, setMobile] = useState("");
  const [syncedProfile, setSyncedProfile] = useState<typeof profile>(undefined);

  // Copy the loaded profile into the form whenever a new profile arrives.
  // Done during render (before any early return) so hook order stays stable.
  if (profile && profile !== syncedProfile) {
    setSyncedProfile(profile);
    setEmail(profile.customer.email ?? "");
    setPhone(profile.customer.phone ?? "");
    setMobile(profile.customer.mobile ?? "");
  }

  if (!session?.authenticated) {
    return null;
  }

  if (isLoading || !profile) {
    return (
      <PortalShell branding={session.branding}>
        <p className="px-4 py-10 text-sm text-slate-500">Profil wird geladen…</p>
      </PortalShell>
    );
  }

  return (
    <PortalShell branding={session.branding}>
      <div className="mx-auto max-w-3xl space-y-6 px-4 py-8">
        <section className="rounded-2xl border border-slate-200 bg-white p-6">
          <h1 className="text-xl font-semibold text-slate-900">Profil</h1>
          <form
            className="mt-4 space-y-3"
            onSubmit={async (event) => {
              event.preventDefault();
              await updateProfile.mutateAsync({ email, phone, mobile });
            }}
          >
            <label className="block text-sm">
              E-Mail
              <Input className="mt-1" value={email} onChange={(e) => setEmail(e.target.value)} />
            </label>
            <label className="block text-sm">
              Telefon
              <Input className="mt-1" value={phone} onChange={(e) => setPhone(e.target.value)} />
            </label>
            <label className="block text-sm">
              Mobil
              <Input className="mt-1" value={mobile} onChange={(e) => setMobile(e.target.value)} />
            </label>
            <Button type="submit" disabled={updateProfile.isPending}>
              Speichern
            </Button>
          </form>
        </section>

        <section className="rounded-2xl border border-slate-200 bg-white p-6">
          <h2 className="text-base font-semibold text-slate-900">Einwilligungen</h2>
          <div className="mt-4 space-y-3">
            {(Object.keys(CONSENT_LABELS) as ConsentChannel[]).map((channel) => {
              const granted = profile.consents[channel]?.granted ?? false;

              return (
                <div key={channel} className="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                  <span className="text-sm text-slate-700">{CONSENT_LABELS[channel]}</span>
                  <button
                    type="button"
                    className={`rounded-lg px-3 py-1 text-xs font-medium ${
                      granted ? "bg-green-600 text-white" : "bg-slate-100 text-slate-600"
                    }`}
                    onClick={() => void updateConsent.mutateAsync({ channel, granted: !granted })}
                  >
                    {granted ? "Erteilt" : "Nicht erteilt"}
                  </button>
                </div>
              );
            })}
          </div>
        </section>

        <section className="rounded-2xl border border-slate-200 bg-white p-6">
          <h2 className="text-base font-semibold text-slate-900">Datenschutz</h2>
          <div className="mt-4 space-y-3">
            <a
              href={portalExportUrl()}
              className="inline-flex h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
              Datenexport (ZIP)
            </a>
            {profile.deletion_request ? (
              <p className="text-sm text-slate-600">
                Löschantrag eingereicht am {new Date(profile.deletion_request.requested_at).toLocaleString("de-DE")}.
              </p>
            ) : (
              <Button
                variant="secondary"
                disabled={requestDeletion.isPending}
                onClick={() => void requestDeletion.mutateAsync("Self-service im Portal")}
              >
                Kontolöschung beantragen
              </Button>
            )}
          </div>
        </section>
      </div>
    </PortalShell>
  );
}
