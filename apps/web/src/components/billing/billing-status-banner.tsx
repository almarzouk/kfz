"use client";

import { useState } from "react";
import Link from "next/link";
import { AlertTriangle, CreditCard } from "lucide-react";
import { useMe } from "@/lib/auth/hooks";

export function BillingStatusBanner() {
  const { data: me } = useMe();
  // Read the clock once per mount instead of on every render (render must stay pure).
  const [now] = useState(() => Date.now());

  if (!me) {
    return null;
  }

  const canManageBilling = me.permissions.includes("billing_saas.manage");
  const pastDue = me.billing?.past_due === true;
  const automationBlocked = me.billing?.notifications.automation_sends_blocked === true;
  const automationWarn = me.billing?.notifications.automation_sends_warn === true;
  const trialMsLeft = me.company.trial_ends_at
    ? new Date(me.company.trial_ends_at).getTime() - now
    : null;
  const trialExpired =
    canManageBilling && me.company.billing_status === "trialing" && trialMsLeft !== null && trialMsLeft <= 0;
  const trialingSoon =
    canManageBilling &&
    me.company.billing_status === "trialing" &&
    trialMsLeft !== null &&
    trialMsLeft > 0 &&
    trialMsLeft < 7 * 24 * 60 * 60 * 1000;

  if (!pastDue && !automationBlocked && !automationWarn && !trialExpired && !trialingSoon) {
    return null;
  }

  let message = "";
  let tone: "amber" | "red" = "amber";

  if (pastDue) {
    message = "Ihre Zahlung ist überfällig. Bitte aktualisieren Sie Ihr Zahlungsmittel.";
    tone = "red";
  } else if (trialExpired) {
    message = "Ihre Testphase ist abgelaufen. Wählen Sie einen Plan, um weiterzuarbeiten.";
    tone = "red";
  } else if (automationBlocked) {
    message =
      "Das Kontingent für automatische Nachrichten ist erreicht. Geplante Nachrichten ruhen, bis Sie den Tarif erweitern.";
    tone = "red";
  } else if (automationWarn) {
    message = "Sie haben 80 % Ihres Kontingents für automatische Nachrichten verbraucht.";
  } else if (trialingSoon) {
    message = "Ihre Testphase endet bald. Wählen Sie einen Plan, um weiterzuarbeiten.";
  }

  return (
    <div
      className={`flex flex-wrap items-center justify-between gap-3 px-[clamp(16px,2.4vw,36px)] py-2.5 text-sm font-medium ${
        tone === "red"
          ? "bg-red-100 text-red-900"
          : "bg-amber-100 text-amber-900"
      }`}
    >
      <div className="flex items-center gap-2">
        {tone === "red" ? (
          <AlertTriangle className="h-4 w-4 shrink-0" aria-hidden />
        ) : (
          <CreditCard className="h-4 w-4 shrink-0" aria-hidden />
        )}
        <span>{message}</span>
      </div>
      {canManageBilling ? (
        <Link
          href="/einstellungen/abrechnung"
          className={`inline-flex min-h-9 items-center justify-center rounded-lg px-3 text-sm font-medium ${
            tone === "red"
              ? "bg-red-600 text-white hover:bg-red-700"
              : "bg-white text-amber-900 hover:bg-amber-50"
          }`}
        >
          Abrechnung öffnen
        </Link>
      ) : null}
    </div>
  );
}
