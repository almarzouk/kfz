"use client";

import { use } from "react";
import { CustomerCommunicationPage } from "@/components/crm/customer-communication-page";

type CustomerKommunikationPageProps = {
  params: Promise<{ id: string }>;
};

export default function CustomerKommunikationPage({ params }: CustomerKommunikationPageProps) {
  const { id } = use(params);

  return <CustomerCommunicationPage customerId={id} />;
}
