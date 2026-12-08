"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useEffect, useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button, Input } from "@werkstattos/ui";
import { ApiClientError } from "@/lib/api";
import { login, authKeys } from "@/lib/auth/api";
import { useAuthBootstrap } from "@/lib/auth/hooks";
import { getHomeHref } from "@/lib/navigation";
import {
  AuthAlert,
  AuthDivider,
  AuthField,
  AuthFormHeader,
  AuthLoading,
} from "@/components/layout/auth-shell";
import { DemoLogin } from "@/components/auth/demo-login";
import { DevQuickLogin } from "@/components/auth/dev-quick-login";
import { LegalLinks } from "@/components/legal/legal-links";

const loginSchema = z.object({
  email: z.string().email(),
  password: z.string().min(1),
  totp_code: z.string().length(6).optional().or(z.literal("")),
});

type LoginForm = z.infer<typeof loginSchema>;

export default function LoginPage() {
  const t = useTranslations("Auth");
  const router = useRouter();
  const queryClient = useQueryClient();
  const { data: bootstrap, isLoading } = useAuthBootstrap();
  const [formError, setFormError] = useState<string | null>(null);
  const [showTotp, setShowTotp] = useState(false);

  const form = useForm<LoginForm>({
    resolver: zodResolver(loginSchema),
    defaultValues: { email: "", password: "", totp_code: "" },
  });

  useEffect(() => {
    if (bootstrap?.authenticated) {
      router.replace(getHomeHref(bootstrap.permissions));
    }
  }, [bootstrap, router]);

  const mutation = useMutation({
    mutationFn: login,
    onSuccess: (data) => {
      queryClient.setQueryData(authKeys.me, data);
      router.replace(getHomeHref(data.permissions));
    },
    onError: (error: Error) => {
      if (error instanceof ApiClientError) {
        if (error.status === 423) {
          setFormError("Ihr Konto ist vorübergehend gesperrt.");
          return;
        }

        if (error.errors?.email?.[0]) {
          setFormError(error.errors.email[0]);
          return;
        }

        if (error.errors?.totp_code?.[0]) {
          setFormError(error.errors.totp_code[0]);
          setShowTotp(true);
          return;
        }
      }

      setFormError("Anmeldung fehlgeschlagen. Bitte prüfen Sie Ihre Zugangsdaten.");
    },
  });

  if (isLoading || bootstrap?.authenticated) {
    return <AuthLoading />;
  }

  return (
    <>
      <AuthFormHeader title={t("loginTitle")} subtitle={t("loginSubtitle")} />

      <form
        className="space-y-5"
        onSubmit={form.handleSubmit((values) => {
          setFormError(null);
          mutation.mutate({
            email: values.email,
            password: values.password,
            totp_code: values.totp_code || undefined,
          });
        })}
      >
        <AuthField label={t("email")} htmlFor="email">
          <Input
            id="email"
            variant="auth"
            type="email"
            autoComplete="email"
            placeholder="demo@zunfta.de"
            {...form.register("email")}
          />
        </AuthField>

        <AuthField
          label={t("password")}
          htmlFor="password"
          hint={
            <Link
              href="/forgot"
              className="text-sm font-medium text-brand-700 hover:text-brand-800 hover:underline"
            >
              {t("forgotPassword")}
            </Link>
          }
        >
          <Input
            id="password"
            variant="auth"
            type="password"
            autoComplete="current-password"
            placeholder="••••••••••••"
            {...form.register("password")}
          />
        </AuthField>

        {showTotp ? (
          <AuthField label={t("totpCode")} htmlFor="totp_code">
            <Input
              id="totp_code"
              variant="auth"
              type="text"
              inputMode="numeric"
              maxLength={6}
              placeholder="000000"
              autoComplete="one-time-code"
              {...form.register("totp_code")}
            />
          </AuthField>
        ) : (
          <button
            type="button"
            className="text-sm font-medium text-slate-500 hover:text-slate-700"
            onClick={() => setShowTotp(true)}
          >
            + Zwei-Faktor-Code hinzufügen
          </button>
        )}

        {formError ? <AuthAlert>{formError}</AuthAlert> : null}

        <Button className="w-full" size="lg" type="submit" disabled={mutation.isPending}>
          {mutation.isPending ? t("loggingIn") : t("login")}
        </Button>
      </form>

      <DemoLogin />

      <AuthDivider label="Neu hier?" />

      <Link href="/registrieren" className="block">
        <Button variant="outline" className="w-full" size="lg">
          Kostenlos testen — 14 Tage gratis
        </Button>
      </Link>

      <p className="mt-8 text-center text-xs leading-relaxed text-slate-400">
        Mit der Anmeldung akzeptieren Sie unsere{" "}
        <LegalLinks className="inline text-xs text-slate-400" />.
      </p>

      <DevQuickLogin />
    </>
  );
}
