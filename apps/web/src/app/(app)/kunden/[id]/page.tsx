"use client";

import { use } from "react";
import { useSearchParams } from "next/navigation";
import { CustomerDetailShell } from "@/components/crm/customer-detail-shell";

type CustomerDetailPageProps = {
  params: Promise<{ id: string }>;
};

export default function CustomerDetailPage({ params }: CustomerDetailPageProps) {
  const { id } = use(params);
  const searchParams = useSearchParams();
  const tab = searchParams.get("tab") ?? "overview";

  return (
    <CustomerDetailShell
      customerId={id}
      activeTab={
        tab === "vehicles" || tab === "orders" || tab === "communication"
          ? tab
          : "overview"
      }
    />
  );
}
