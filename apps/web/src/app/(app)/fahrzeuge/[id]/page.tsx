"use client";

import { use } from "react";
import { VehicleDetailShell } from "@/components/vehicles/vehicle-detail-shell";

type VehicleDetailPageProps = {
  params: Promise<{ id: string }>;
};

export default function VehicleDetailPage({ params }: VehicleDetailPageProps) {
  const { id } = use(params);

  return <VehicleDetailShell vehicleId={id} />;
}
