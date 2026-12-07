"use client";

import { useParams, useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button, Input } from "@werkstattos/ui";
import { acceptInvitation, authKeys, fetchInvitation } from "@/lib/auth/api";
import { getHomeHref } from "@/lib/navigation";
import { ApiClientError } from "@/lib/api";
import { AuthCard, AuthLoading } from "@/components/layout/auth-shell";

const schema = z
  .object({
    name: z.string().min(2).optional(),
    password: z.string().min(12),
    password_confirmation: z.string().min(12),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: "Passwörter stimmen nicht überein",
    path: ["password_confirmation"],
  });

type InviteForm = z.infer<typeof schema>;

export default function InvitePage() {
  const t = useTranslations("Auth");
  const router = useRouter();
  const queryClient = useQueryClient();
  const params = useParams<{ token: string }>();
  const token = params.token;
  const [error, setError] = useState<string | null>(null);

  const invitation = useQuery({
    queryKey: ["invitation", token],
    queryFn: () => fetchInvitation(token),
    retry: false,
  });

  const form = useForm<InviteForm>({
    resolver: zodResolver(schema),
    defaultValues: {
      name: "",
      password: "",
      password_confirmation: "",
    },
  });

  const mutation = useMutation({
    mutationFn: (values: InviteForm) => acceptInvitation(token, values),
    onSuccess: (data) => {
      queryClient.setQueryData(authKeys.me, data);
      router.replace(getHomeHref(data.permissions));
    },
    onError: (err: Error) => {
      setError(
        err instanceof ApiClientError
          ? err.message
          : "Einladung konnte nicht angenommen werden.",
      );
    },
  });

  if (invitation.isLoading) {
    return <AuthLoading />;
  }

  if (invitation.isError) {
    return (
      <AuthCard
        title={t("inviteInvalidTitle")}
        subtitle={t("inviteInvalidSubtitle")}
      />
    );
  }

  const preview = invitation.data;

  return (
    <AuthCard
      title={t("inviteTitle")}
      subtitle={t("inviteSubtitle", { company: preview?.company.name ?? "" })}
    >
      <form
        className="space-y-4"
        onSubmit={form.handleSubmit((values) => {
          setError(null);
          mutation.mutate({
            ...values,
            name: values.name || preview?.name,
          });
        })}
      >
        <p className="rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600">
          {preview?.email}
        </p>
        <div className="space-y-2">
          <label className="app-label" htmlFor="name">
            {t("name")}
          </label>
          <Input
            id="name"
            defaultValue={preview?.name}
            {...form.register("name")}
          />
        </div>
        <div className="space-y-2">
          <label className="app-label" htmlFor="password">
            {t("password")}
          </label>
          <Input id="password" type="password" {...form.register("password")} />
        </div>
        <div className="space-y-2">
          <label className="app-label" htmlFor="password_confirmation">
            {t("passwordConfirm")}
          </label>
          <Input
            id="password_confirmation"
            type="password"
            {...form.register("password_confirmation")}
          />
        </div>
        {error ? (
          <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
            {error}
          </p>
        ) : null}
        <Button className="w-full" size="lg" type="submit" disabled={mutation.isPending}>
          {t("acceptInvite")}
        </Button>
      </form>
    </AuthCard>
  );
}
