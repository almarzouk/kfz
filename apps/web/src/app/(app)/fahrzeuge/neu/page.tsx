"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { Button } from "@werkstattos/ui";
import { VehicleForm } from "@/components/vehicles/vehicle-form";

export default function NewVehiclePage() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const customerId = searchParams.get("customer_id") ?? undefined;

  return (
    <div className="mx-auto max-w-3xl px-6 py-8">
      <div className="mt-3 flex items-center justify-between gap-3">
        <div>
          <h1 className="text-[1.75rem] font-extrabold leading-[1.1] tracking-[-0.02em] text-slate-900 lg:text-[2.125rem]">Fahrzeug anlegen</h1>
          <p className="text-sm text-slate-600">HSN/TSN eingeben für KBA-Autofill.</p>
        </div>
        <Link href="/fahrzeuge">
          <Button variant="outline">Abbrechen</Button>
        </Link>
      </div>

      <div className="mt-6 rounded-xl bg-white p-6">
        <VehicleForm
          defaultCustomerId={customerId}
          onSuccess={(vehicle) => router.push(`/fahrzeuge/${vehicle.id}`)}
        />
      </div>
    </div>
  );
}
