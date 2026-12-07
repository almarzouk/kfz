"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useTranslations } from "next-intl";
import { Suspense, useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useMutation } from "@tanstack/react-query";
import { Button, Input } from "@werkstattos/ui";
import { ApiClientError } from "@/lib/api";
import { resetPassword } from "@/lib/auth/api";
import { AuthCard, AuthLoading } from "@/components/layout/auth-shell";

const schema = z
  .object({
    email: z.string().email(),
    token: z.string().min(1),
    password: z.string().min(12),
    password_confirmation: z.string().min(12),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: "Passwörter stimmen nicht überein",
    path: ["password_confirmation"],
  });

type ResetForm = z.infer<typeof schema>;

function ResetPasswordForm() {
  const t = useTranslations("Auth");
  const router = useRouter();
  const searchParams = useSearchParams();
  const [error, setError] = useState<string | null>(null);
  const [done, setDone] = useState(false);

  const form = useForm<ResetForm>({
    resolver: zodResolver(schema),
    defaultValues: {
      email: searchParams.get("email") ?? "",
      token: searchParams.get("token") ?? "",
      password: "",
      password_confirmation: "",
    },
  });

  const mutation = useMutation({
    mutationFn: resetPassword,
    onSuccess: () => setDone(true),
    onError: (err: Error) => {
      setError(
        err instanceof ApiClientError
          ? err.message
          : "Passwort konnte nicht zurückgesetzt werden.",
      );
    },
  });

  if (done) {
    return (
      <AuthCard title={t("resetDoneTitle")} subtitle={t("resetDoneSubtitle")}>
        <Button className="w-full" size="lg" onClick={() => router.push("/login")}>
          {t("backToLogin")}
        </Button>
      </AuthCard>
    );
  }

  return (
    <AuthCard title={t("resetTitle")} subtitle={t("resetSubtitle")}>
      <form
        className="space-y-4"
        onSubmit={form.handleSubmit((values) => {
          setError(null);
          mutation.mutate(values);
        })}
      >
        <input type="hidden" {...form.register("token")} />
        <div className="space-y-2">
          <label className="app-label" htmlFor="email">
            {t("email")}
          </label>
          <Input
            id="email"
            type="email"
            readOnly={Boolean(searchParams.get("email"))}
            {...form.register("email")}
          />
        </div>
        <div className="space-y-2">
          <label className="app-label" htmlFor="password">
            {t("password")}
          </label>
          <Input
            id="password"
            type="password"
            autoComplete="new-password"
            {...form.register("password")}
          />
        </div>
        <div className="space-y-2">
          <label className="app-label" htmlFor="password_confirmation">
            {t("passwordConfirm")}
          </label>
          <Input
            id="password_confirmation"
            type="password"
            autoComplete="new-password"
            {...form.register("password_confirmation")}
          />
        </div>
        {error ? (
          <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
            {error}
          </p>
        ) : null}
        <Button className="w-full" size="lg" type="submit" disabled={mutation.isPending}>
          {t("resetPassword")}
        </Button>
      </form>

      <p className="mt-6 text-center text-sm">
        <Link href="/login" className="font-medium text-brand-700 hover:underline">
          {t("backToLogin")}
        </Link>
      </p>
    </AuthCard>
  );
}

export default function ResetPasswordPage() {
  return (
    <Suspense fallback={<AuthLoading />}>
      <ResetPasswordForm />
    </Suspense>
  );
}
