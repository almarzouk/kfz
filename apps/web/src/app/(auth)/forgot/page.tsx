"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useMutation } from "@tanstack/react-query";
import { Button, Input } from "@werkstattos/ui";
import { forgotPassword } from "@/lib/auth/api";
import { AuthCard } from "@/components/layout/auth-shell";

const schema = z.object({
  email: z.string().email(),
});

type ForgotForm = z.infer<typeof schema>;

export default function ForgotPasswordPage() {
  const t = useTranslations("Auth");
  const router = useRouter();
  const [sent, setSent] = useState(false);

  const form = useForm<ForgotForm>({
    resolver: zodResolver(schema),
    defaultValues: { email: "" },
  });

  const mutation = useMutation({
    mutationFn: forgotPassword,
    onSuccess: () => setSent(true),
  });

  return (
    <AuthCard title={t("forgotTitle")} subtitle={t("forgotSubtitle")}>
      {sent ? (
        <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
          {t("forgotSent")}
        </p>
      ) : (
        <form
          className="space-y-4"
          onSubmit={form.handleSubmit((values) => mutation.mutate(values))}
        >
          <div className="space-y-2">
            <label className="app-label" htmlFor="email">
              {t("email")}
            </label>
            <Input id="email" type="email" {...form.register("email")} />
          </div>
          <Button className="w-full" size="lg" type="submit" disabled={mutation.isPending}>
            {t("sendResetLink")}
          </Button>
        </form>
      )}

      <Button
        variant="ghost"
        className="mt-4 w-full"
        onClick={() => router.push("/login")}
      >
        {t("backToLogin")}
      </Button>

      <p className="mt-4 text-center text-sm">
        <Link href="/login" className="font-medium text-brand-700 hover:underline">
          {t("login")}
        </Link>
      </p>
    </AuthCard>
  );
}
