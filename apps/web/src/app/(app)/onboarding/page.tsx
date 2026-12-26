"use client";

import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useMemo, useState, useEffect, type InputHTMLAttributes } from "react";
import { useForm } from "react-hook-form";
import {
  Badge,
  Button,
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@werkstattos/ui";
import { useMe } from "@/lib/auth/hooks";
import { useOnboarding, useUpdateOnboarding } from "@/lib/onboarding/hooks";
import { branding } from "@/lib/branding";
import { getHomeHref } from "@/lib/navigation";

const STEPS = [
  "workshop_data",
  "logo",
  "opening_hours",
  "tax_number",
  "invite_team",
] as const;

type StepKey = (typeof STEPS)[number];

export default function OnboardingPage() {
  const t = useTranslations("Onboarding");
  const router = useRouter();
  const { data: me } = useMe();
  const { data: onboarding, isLoading } = useOnboarding();
  const update = useUpdateOnboarding();
  const [activeStep, setActiveStep] = useState<StepKey>("workshop_data");
  const [inviteEmails, setInviteEmails] = useState("");
  const [logoUrl, setLogoUrl] = useState("");

  const workshopForm = useForm({
    defaultValues: {
      name: me?.company.name ?? "",
      legal_name: "",
      phone: "",
      email: me?.user.email ?? "",
      street: "",
      postal_code: "",
      city: "",
    },
  });

  const taxForm = useForm({
    defaultValues: {
      tax_number: "",
      vat_id: "",
      is_kleinunternehmer: false,
    },
  });

  const completedMap = useMemo(() => {
    const map = new Map<string, boolean>();
    onboarding?.steps.forEach((step) => map.set(step.key, step.completed));

    return map;
  }, [onboarding?.steps]);

  useEffect(() => {
    if (onboarding?.completed || me?.onboarding.completed) {
      router.replace(getHomeHref(me?.permissions ?? []));
    }
  }, [me?.onboarding.completed, me?.permissions, onboarding?.completed, router]);

  if (isLoading || !onboarding) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-surface-canvas">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-brand-600 border-t-transparent" />
      </div>
    );
  }

  if (onboarding.completed || me?.onboarding.completed) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-surface-canvas">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-brand-600 border-t-transparent" />
      </div>
    );
  }

  const progress = onboarding.progress_percent;

  return (
    <div className="min-h-screen bg-surface-canvas px-6 py-10">
      <div className="mx-auto max-w-3xl space-y-6">
        <div className="text-center">
          <Badge variant="secondary" className="mb-3">
            {branding.productName}
          </Badge>
          <h1 className="text-3xl font-bold tracking-tight text-slate-900">
            Willkommen bei {branding.productName}
          </h1>
          <p className="mt-2 text-slate-500">{t("subtitle")}</p>
          <div className="mx-auto mt-6 h-2 max-w-md overflow-hidden rounded-full bg-slate-200">
            <div
              className="h-full rounded-full bg-brand-600 transition-all"
              style={{ width: `${progress}%` }}
            />
          </div>
          <p className="mt-2 text-sm text-slate-500">
            {progress}% {t("complete")}
          </p>
        </div>

        <div className="flex flex-wrap justify-center gap-2">
          {STEPS.map((step) => (
            <button
              key={step}
              type="button"
              onClick={() => setActiveStep(step)}
              className={
                completedMap.get(step)
                  ? "rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-[13px] font-medium text-brand-800"
                  : activeStep === step
                    ? "rounded-lg bg-brand-500 px-3 py-1.5 text-[13px] font-medium text-slate-900"
                    : "rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-[13px] font-medium text-slate-600 hover:bg-slate-50"
              }
            >
              {t(`steps.${step}`)}
            </button>
          ))}
        </div>

        <Card>
          <CardHeader>
            <CardTitle>{t(`steps.${activeStep}`)}</CardTitle>
            <CardDescription>{t(`stepsHint.${activeStep}`)}</CardDescription>
          </CardHeader>
          <CardContent className="space-y-4">
            {activeStep === "workshop_data" ? (
              <form
                className="grid grid-cols-1 gap-4 sm:grid-cols-2"
                onSubmit={workshopForm.handleSubmit((values) =>
                  update.mutate(
                    {
                      workshop_data: {
                        name: values.name,
                        legal_name: values.legal_name || values.name,
                        phone: values.phone,
                        email: values.email,
                        address: {
                          street: values.street,
                          postal_code: values.postal_code,
                          city: values.city,
                        },
                      },
                    },
                    { onSuccess: () => setActiveStep("logo") },
                  ),
                )}
              >
                <Input label={t("fields.workshopName")} {...workshopForm.register("name")} />
                <Input label={t("fields.legalName")} {...workshopForm.register("legal_name")} />
                <Input label={t("fields.phone")} {...workshopForm.register("phone")} />
                <Input label={t("fields.email")} {...workshopForm.register("email")} />
                <Input label={t("fields.street")} className="sm:col-span-2" {...workshopForm.register("street")} />
                <Input label={t("fields.postalCode")} {...workshopForm.register("postal_code")} />
                <Input label={t("fields.city")} {...workshopForm.register("city")} />
                <div className="sm:col-span-2">
                  <Button type="submit" size="md" disabled={update.isPending}>
                    {t("saveAndContinue")}
                  </Button>
                </div>
              </form>
            ) : null}

            {activeStep === "logo" ? (
              <div className="space-y-4">
                <Input
                  label={t("fields.logoUrl")}
                  placeholder="https://…"
                  value={logoUrl}
                  onChange={(event) => setLogoUrl(event.target.value)}
                />
                <div className="flex flex-wrap items-center gap-3">
                  <Button
                    size="md"
                    disabled={update.isPending}
                    onClick={() =>
                      update.mutate(
                        { logo: { url: logoUrl || undefined } },
                        { onSuccess: () => setActiveStep("opening_hours") },
                      )
                    }
                  >
                    {t("saveAndContinue")}
                  </Button>
                  <Button
                    variant="outline"
                    size="md"
                    disabled={update.isPending}
                    onClick={() =>
                      update.mutate(
                        { logo: { skipped: true } },
                        { onSuccess: () => setActiveStep("opening_hours") },
                      )
                    }
                  >
                    {t("skipStep")}
                  </Button>
                </div>
              </div>
            ) : null}

            {activeStep === "opening_hours" ? (
              <div className="space-y-4">
                <p className="text-sm text-slate-600">{t("openingHoursDefault")}</p>
                <Button
                  size="md"
                  disabled={update.isPending}
                  onClick={() =>
                    update.mutate(
                      {
                        opening_hours: {
                          mon: ["08:00", "17:00"],
                          tue: ["08:00", "17:00"],
                          wed: ["08:00", "17:00"],
                          thu: ["08:00", "17:00"],
                          fri: ["08:00", "17:00"],
                          sat: ["09:00", "13:00"],
                          sun: null,
                        },
                      },
                      { onSuccess: () => setActiveStep("tax_number") },
                    )
                  }
                >
                  {t("useDefaults")}
                </Button>
              </div>
            ) : null}

            {activeStep === "tax_number" ? (
              <form
                className="space-y-4"
                onSubmit={taxForm.handleSubmit((values) =>
                  update.mutate(
                    { tax_number: values },
                    { onSuccess: () => setActiveStep("invite_team") },
                  ),
                )}
              >
                <Input label={t("fields.taxNumber")} {...taxForm.register("tax_number")} />
                <Input label={t("fields.vatId")} {...taxForm.register("vat_id")} />
                <label className="flex items-center gap-2 text-sm">
                  <input type="checkbox" {...taxForm.register("is_kleinunternehmer")} />
                  {t("fields.kleinunternehmer")}
                </label>
                <Button type="submit" size="md" disabled={update.isPending}>
                  {t("saveAndContinue")}
                </Button>
              </form>
            ) : null}

            {activeStep === "invite_team" ? (
              <div className="space-y-4">
                <label className="block space-y-2 text-sm">
                  <span className="font-medium">{t("fields.inviteEmails")}</span>
                  <textarea
                    className="min-h-28 w-full rounded-lg border border-slate-400 bg-white px-3 py-2 text-sm outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-900/10"
                    placeholder="mechanic@werkstatt.de&#10;buero@werkstatt.de"
                    value={inviteEmails}
                    onChange={(event) => setInviteEmails(event.target.value)}
                  />
                </label>
                <div className="flex flex-wrap items-center gap-3">
                  <Button
                    size="md"
                    disabled={update.isPending}
                    onClick={() => {
                      const emails = inviteEmails
                        .split(/[\n,;]+/)
                        .map((email) => email.trim())
                        .filter(Boolean);

                      update.mutate(
                        { invite_team: { emails } },
                        { onSuccess: () => router.replace(getHomeHref(me?.permissions ?? [])) },
                      );
                    }}
                  >
                    {t("finish")}
                  </Button>
                  <Button
                    variant="outline"
                    size="md"
                    disabled={update.isPending}
                    onClick={() =>
                      update.mutate(
                        { invite_team: { skipped: true } },
                        { onSuccess: () => router.replace(getHomeHref(me?.permissions ?? [])) },
                      )
                    }
                  >
                    {t("skipStep")}
                  </Button>
                </div>
              </div>
            ) : null}
          </CardContent>
        </Card>
      </div>
    </div>
  );
}

function Input({
  label,
  className,
  ...props
}: InputHTMLAttributes<HTMLInputElement> & { label: string; className?: string }) {
  return (
    <label className={`block space-y-2 text-sm ${className ?? ""}`}>
      <span className="app-label">{label}</span>
      <input className="app-input" {...props} />
    </label>
  );
}
