"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button, Input } from "@werkstattos/ui";
import { ApiClientError } from "@/lib/api";
import { authKeys, signup } from "@/lib/auth/api";
import {
  AuthAlert,
  AuthDivider,
  AuthField,
  AuthFormHeader,
} from "@/components/layout/auth-shell";
import { LegalLinks } from "@/components/legal/legal-links";

const signupSchema = z
  .object({
    company_name: z.string().min(2),
    name: z.string().min(2),
    email: z.string().email(),
    password: z.string().min(12),
    password_confirmation: z.string().min(12),
    accept_terms: z.boolean().refine((value) => value === true, {
      message: "Bitte akzeptieren Sie die Nutzungsbedingungen.",
    }),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: "Passwörter stimmen nicht überein",
    path: ["password_confirmation"],
  });

type SignupForm = z.infer<typeof signupSchema>;

export default function RegisterPage() {
  const t = useTranslations("Auth");
  const router = useRouter();
  const queryClient = useQueryClient();
  const [formError, setFormError] = useState<string | null>(null);

  const form = useForm<SignupForm>({
    resolver: zodResolver(signupSchema),
    defaultValues: {
      company_name: "",
      name: "",
      email: "",
      password: "",
      password_confirmation: "",
      accept_terms: false,
    },
  });

  const mutation = useMutation({
    mutationFn: signup,
    onSuccess: (data) => {
      queryClient.setQueryData(authKeys.me, data);
      router.replace("/onboarding");
    },
    onError: (error: Error) => {
      if (error instanceof ApiClientError && error.errors?.email?.[0]) {
        setFormError(error.errors.email[0]);
        return;
      }

      setFormError("Registrierung fehlgeschlagen. Bitte prüfen Sie Ihre Angaben.");
    },
  });

  return (
    <>
      <AuthFormHeader title={t("registerTitle")} subtitle={t("registerSubtitle")} />

      <form
        className="space-y-4"
        onSubmit={form.handleSubmit((values) => {
          setFormError(null);
          const { accept_terms: _acceptTerms, ...payload } = values;
          mutation.mutate(payload);
        })}
      >
        <AuthField label={t("companyName")} htmlFor="company_name">
          <Input id="company_name" variant="auth" {...form.register("company_name")} />
        </AuthField>
        <AuthField label={t("name")} htmlFor="name">
          <Input id="name" variant="auth" {...form.register("name")} />
        </AuthField>
        <AuthField label={t("email")} htmlFor="email">
          <Input id="email" variant="auth" type="email" {...form.register("email")} />
        </AuthField>
        <AuthField label={t("password")} htmlFor="password">
          <Input id="password" variant="auth" type="password" {...form.register("password")} />
        </AuthField>
        <AuthField label={t("passwordConfirm")} htmlFor="password_confirmation">
          <Input
            id="password_confirmation"
            variant="auth"
            type="password"
            {...form.register("password_confirmation")}
          />
        </AuthField>
        {formError ? <AuthAlert>{formError}</AuthAlert> : null}
        <label className="flex items-start gap-2 text-sm text-slate-600">
          <input
            type="checkbox"
            className="mt-1"
            {...form.register("accept_terms")}
          />
          <span>
            Ich akzeptiere die{" "}
            <LegalLinks className="inline text-sm text-slate-600" />.
          </span>
        </label>
        {form.formState.errors.accept_terms ? (
          <p className="text-[13px] text-red-600" role="alert">
            {form.formState.errors.accept_terms.message}
          </p>
        ) : null}
        <Button className="mt-2 w-full" size="lg" type="submit" disabled={mutation.isPending}>
          {mutation.isPending ? t("registering") : t("registerCta")}
        </Button>
      </form>

      <AuthDivider label="Bereits Kunde?" />

      <p className="text-center text-sm text-slate-500">
        {t("hasAccount")}{" "}
        <Link href="/login" className="font-semibold text-brand-700 hover:underline">
          {t("login")}
        </Link>
      </p>
    </>
  );
}
