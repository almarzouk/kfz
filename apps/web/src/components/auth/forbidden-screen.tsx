"use client";

import { useTranslations } from "next-intl";
import { ShieldAlert } from "lucide-react";
import { EmptyState } from "@werkstattos/ui";
import { getHomeHref } from "@/lib/navigation";
import { usePermissions } from "@/lib/auth/hooks";

export function ForbiddenScreen() {
  const t = useTranslations("Forbidden");
  const permissions = usePermissions();
  const homeHref = getHomeHref(permissions);

  return (
    <EmptyState
      icon={<ShieldAlert className="h-8 w-8" strokeWidth={1.5} />}
      title={t("title")}
      description={t("subtitle")}
      action={{
        label: t("back"),
        href: homeHref,
      }}
      className="min-h-[50vh]"
    />
  );
}
