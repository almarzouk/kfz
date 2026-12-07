"use client";

import { useRouter } from "next/navigation";
import { useEffect, useRef } from "react";
import { useForm } from "react-hook-form";
import { Button } from "@werkstattos/ui";
import { useCustomers } from "@/lib/crm/hooks";
import { useCreateWorkOrder } from "@/lib/work-orders/hooks";
import { useVehicles } from "@/lib/vehicles/hooks";

type WorkOrderQuickCreateDialogProps = {
  open: boolean;
  onOpenChange: (open: boolean) => void;
};

type QuickCreateForm = {
  customer_id: string;
  vehicle_id: string;
  customer_wishes: string;
};

export function WorkOrderQuickCreateDialog({
  open,
  onOpenChange,
}: WorkOrderQuickCreateDialogProps) {
  const router = useRouter();
  const createWorkOrder = useCreateWorkOrder();
  const { data: customersPage } = useCustomers({ per_page: 100 });
  const form = useForm<QuickCreateForm>({
    defaultValues: {
      customer_id: "",
      vehicle_id: "",
      customer_wishes: "",
    },
  });

  const customerId = form.watch("customer_id");
  const { data: vehiclesPage } = useVehicles({
    customer_id: customerId || undefined,
    per_page: 100,
  });

  const wasOpenRef = useRef(open);

  useEffect(() => {
    if (wasOpenRef.current && !open) {
      form.reset();
      createWorkOrder.reset();
    }

    wasOpenRef.current = open;
  }, [open, form, createWorkOrder]);

  useEffect(() => {
    form.setValue("vehicle_id", "");
  }, [customerId, form]);

  if (!open) {
    return null;
  }

  async function onSubmit(values: QuickCreateForm) {
    const order = await createWorkOrder.mutateAsync({
      customer_id: values.customer_id,
      vehicle_id: values.vehicle_id,
      customer_wishes: values.customer_wishes || undefined,
    });

    onOpenChange(false);
    router.push(`/auftraege/${order.id}`);
  }

  const customers = customersPage?.data ?? [];
  const vehicles = vehiclesPage?.data ?? [];

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
      <form
        className="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6"
        onSubmit={form.handleSubmit(onSubmit)}
      >
        <h2 className="text-lg font-semibold text-slate-900">Neuer Auftrag</h2>
        <p className="mt-1 text-sm text-slate-600">Kunde und Fahrzeug auswählen — Details später ergänzen.</p>

        <div className="mt-5 space-y-4">
          <label className="block text-sm">
            <span className="mb-1 block font-medium text-slate-700">Kunde</span>
            <select
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              {...form.register("customer_id", { required: true })}
            >
              <option value="">Bitte wählen</option>
              {customers.map((customer) => (
                <option key={customer.id} value={customer.id}>
                  {customer.display_name}
                </option>
              ))}
            </select>
          </label>

          <label className="block text-sm">
            <span className="mb-1 block font-medium text-slate-700">Fahrzeug</span>
            <select
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              disabled={!customerId}
              {...form.register("vehicle_id", { required: true })}
            >
              <option value="">Bitte wählen</option>
              {vehicles.map((vehicle) => (
                <option key={vehicle.id} value={vehicle.id}>
                  {vehicle.plate} · {[vehicle.brand, vehicle.model].filter(Boolean).join(" ")}
                </option>
              ))}
            </select>
            {customerId && vehicles.length === 0 ? (
              <p className="mt-1 text-xs text-slate-500">
                Kein Fahrzeug vorhanden.{" "}
                <a
                  href={`/fahrzeuge/neu?customer_id=${customerId}`}
                  className="font-medium text-brand-700 hover:underline"
                >
                  Fahrzeug anlegen
                </a>
              </p>
            ) : null}
          </label>

          <label className="block text-sm">
            <span className="mb-1 block font-medium text-slate-700">Kundenwunsch</span>
            <textarea
              className="min-h-20 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              placeholder="Optional"
              {...form.register("customer_wishes")}
            />
          </label>
        </div>

        <div className="mt-6 flex justify-end gap-2">
          <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
            Abbrechen
          </Button>
          <Button type="submit" disabled={createWorkOrder.isPending}>
            {createWorkOrder.isPending ? "Anlegen…" : "Auftrag anlegen"}
          </Button>
        </div>
      </form>
    </div>
  );
}
