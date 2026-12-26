"use client";

import { useId, useState, type KeyboardEvent, type ReactNode } from "react";
import { useRouter } from "next/navigation";
import { CreditCard, Lock, ShieldCheck } from "lucide-react";
import { Button, Dialog, Input, cn } from "@werkstattos/ui";
import { ApiClientError } from "@/lib/api";
import { submitDemoCheckout, type DemoPlan } from "@/lib/demo/api";
import { formatEuro } from "@/lib/demo/format";
import {
  EMPTY_DEMO_CARD,
  formatCardNumber,
  formatExpiry,
  type DemoCardErrors,
  type DemoCardInput,
} from "@/lib/demo/card-validation";

type DemoCardCheckoutDialogProps = {
  plan: DemoPlan;
  cycle: "monthly" | "yearly";
  onClose: () => void;
};

/**
 * Accessibility/autofill attributes for the demo card inputs: no `name`, no
 * card autocomplete tokens, and opt-outs for common password managers, so the
 * browser neither offers nor saves these values.
 */
const NO_AUTOFILL = {
  autoComplete: "off",
  autoCorrect: "off",
  spellCheck: false,
  "data-1p-ignore": true,
  "data-lpignore": "true",
  "data-bwignore": "true",
  "data-form-type": "other",
} as const;

/**
 * Card form for the demo login. Values live only in this component's state:
 * they are validated locally, never sent, never stored, and discarded when
 * the dialog closes. The API only receives the plan key.
 */
export function DemoCardCheckoutDialog({ plan, cycle, onClose }: DemoCardCheckoutDialogProps) {
  const router = useRouter();
  const fieldId = useId();
  const [card, setCard] = useState<DemoCardInput>(EMPTY_DEMO_CARD);
  const [errors, setErrors] = useState<DemoCardErrors>({});
  const [pending, setPending] = useState(false);
  const [apiError, setApiError] = useState<string | null>(null);

  const price = cycle === "yearly" ? plan.price_yearly_cents : plan.price_monthly_cents;

  const update = (field: keyof DemoCardInput, value: string) => {
    setCard((previous) => ({ ...previous, [field]: value }));
    setErrors((previous) => ({ ...previous, [field]: undefined }));
  };

  const close = () => {
    setCard(EMPTY_DEMO_CARD);
    onClose();
  };

  const submit = async () => {
    if (pending) {
      return;
    }

    setApiError(null);
    setPending(true);

    try {
      const outcome = await submitDemoCheckout(plan.key, card);

      if (!outcome.ok) {
        setErrors(outcome.errors);

        return;
      }

      setCard(EMPTY_DEMO_CARD);
      router.push(
        `/einstellungen/abrechnung/demo-aktiviert?plan=${encodeURIComponent(outcome.result.plan.key)}&cycle=${cycle}`,
      );
    } catch (error) {
      setApiError(
        error instanceof ApiClientError ? error.message : "Die Demo-Bestellung konnte nicht abgeschlossen werden.",
      );
    } finally {
      setPending(false);
    }
  };

  const onKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
    if (event.key === "Enter") {
      event.preventDefault();
      void submit();
    }
  };

  const id = (suffix: string) => `${fieldId}-${suffix}`;

  return (
    <Dialog
      open
      onClose={close}
      size="sm"
      title={`Tarif ${plan.name} buchen`}
      description={`${formatEuro(price)} ${cycle === "yearly" ? "pro Jahr" : "pro Monat"} · Demo`}
      footer={
        <>
          <Button variant="outline" onClick={close} disabled={pending}>
            Abbrechen
          </Button>
          <Button onClick={() => void submit()} loading={pending} disabled={pending}>
            <Lock className="h-4 w-4" aria-hidden />
            Demo-Zahlung bestätigen
          </Button>
        </>
      }
    >
      {/* Deliberately not a <form>: nothing here is ever submitted. */}
      <div className="space-y-4" onKeyDown={onKeyDown}>
        <div
          role="note"
          className="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-sm text-amber-900"
        >
          <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0" aria-hidden />
          <p>
            <span className="font-semibold">Demo, keine echte Zahlung.</span> Kartendaten werden weder
            übertragen noch gespeichert.
          </p>
        </div>

        <DemoField id={id("h")} label="Karteninhaber" error={errors.holder}>
          <Input
            id={id("h")}
            {...NO_AUTOFILL}
            value={card.holder}
            onChange={(event) => update("holder", event.target.value)}
            placeholder="Max Mustermann"
            error={Boolean(errors.holder)}
            aria-invalid={Boolean(errors.holder)}
          />
        </DemoField>

        <DemoField id={id("n")} label="Kartennummer" error={errors.number}>
          <div className="relative">
            <Input
              id={id("n")}
              {...NO_AUTOFILL}
              inputMode="numeric"
              value={card.number}
              onChange={(event) => update("number", formatCardNumber(event.target.value))}
              placeholder="4242 4242 4242 4242"
              className="pr-12 font-mono tracking-wide"
              error={Boolean(errors.number)}
              aria-invalid={Boolean(errors.number)}
            />
            <CreditCard
              className="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-300"
              aria-hidden
            />
          </div>
        </DemoField>

        <div className="grid grid-cols-2 gap-3">
          <DemoField id={id("e")} label="MM/JJ" error={errors.expiry}>
            <Input
              id={id("e")}
              {...NO_AUTOFILL}
              inputMode="numeric"
              value={card.expiry}
              onChange={(event) => update("expiry", formatExpiry(event.target.value))}
              placeholder="12/30"
              maxLength={5}
              className="font-mono"
              error={Boolean(errors.expiry)}
              aria-invalid={Boolean(errors.expiry)}
            />
          </DemoField>
          <DemoField id={id("c")} label="CVC" error={errors.cvc}>
            <Input
              id={id("c")}
              {...NO_AUTOFILL}
              inputMode="numeric"
              value={card.cvc}
              onChange={(event) => update("cvc", event.target.value.replace(/\D+/g, "").slice(0, 4))}
              placeholder="123"
              maxLength={4}
              className="font-mono"
              error={Boolean(errors.cvc)}
              aria-invalid={Boolean(errors.cvc)}
            />
          </DemoField>
        </div>

        <p className="text-[13px] text-slate-500">
          Zum Ausprobieren: Testkarte 4242 4242 4242 4242, ein beliebiges Datum in der Zukunft und eine
          beliebige 3-stellige Prüfnummer.
        </p>

        {apiError ? (
          <p className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-800">{apiError}</p>
        ) : null}
      </div>
    </Dialog>
  );
}

function DemoField({
  id,
  label,
  error,
  children,
}: {
  id: string;
  label: string;
  error?: string;
  children: ReactNode;
}) {
  return (
    <div className="space-y-1.5">
      <label htmlFor={id} className="block text-sm font-medium text-slate-700">
        {label}
      </label>
      {children}
      <p className={cn("text-[13px] text-rose-600", !error && "hidden")} role={error ? "alert" : undefined}>
        {error}
      </p>
    </div>
  );
}
