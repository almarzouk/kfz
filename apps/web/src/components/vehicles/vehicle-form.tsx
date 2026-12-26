"use client";

import { useEffect } from "react";
import { useForm } from "react-hook-form";
import { Button, Input } from "@werkstattos/ui";
import { useCustomers } from "@/lib/crm/hooks";
import {
  useCreateVehicle,
  useDuplicatePlateCheck,
  useKbaLookup,
  useUpdateVehicle,
} from "@/lib/vehicles/hooks";
import type { Vehicle, VehicleInput } from "@/lib/vehicles/types";
import { ScheinFieldHint } from "@/components/vehicles/schein-field-hint";

type VehicleFormProps = {
  initial?: Vehicle;
  defaultCustomerId?: string;
  onSuccess?: (vehicle: Vehicle) => void;
};

type VehicleFormValues = {
  customer_id: string;
  plate: string;
  vin: string;
  hsn: string;
  tsn: string;
  brand: string;
  model: string;
  variant: string;
  next_hu_at: string;
  notes: string;
};

export function VehicleForm({ initial, defaultCustomerId, onSuccess }: VehicleFormProps) {
  const isEdit = Boolean(initial);
  const createVehicle = useCreateVehicle();
  const updateVehicle = useUpdateVehicle(initial?.id ?? "");
  const { data: customersPage } = useCustomers({ per_page: 100 });

  const form = useForm<VehicleFormValues>({
    defaultValues: {
      customer_id: initial?.customer_id ?? defaultCustomerId ?? "",
      plate: initial?.plate ?? "",
      vin: initial?.vin ?? "",
      hsn: initial?.hsn ?? "",
      tsn: initial?.tsn ?? "",
      brand: initial?.brand ?? "",
      model: initial?.model ?? "",
      variant: initial?.variant ?? "",
      next_hu_at: initial?.next_hu_at ?? "",
      notes: initial?.notes ?? "",
    },
  });

  const plate = form.watch("plate");
  const hsn = form.watch("hsn");
  const tsn = form.watch("tsn");

  const { data: duplicates = [] } = useDuplicatePlateCheck(
    plate,
    initial?.id,
    Boolean(plate && plate.length >= 3),
  );

  const { data: kbaMatch, isFetched: kbaFetched } = useKbaLookup(hsn, tsn, !isEdit);

  useEffect(() => {
    if (!kbaMatch || isEdit) return;

    if (kbaMatch.brand) form.setValue("brand", kbaMatch.brand);
    if (kbaMatch.model) form.setValue("model", kbaMatch.model);
    if (kbaMatch.variant) form.setValue("variant", kbaMatch.variant);
  }, [kbaMatch, form, isEdit]);

  async function onSubmit(values: VehicleFormValues) {
    const payload: VehicleInput = {
      customer_id: values.customer_id,
      plate: values.plate,
      vin: values.vin || undefined,
      hsn: values.hsn || undefined,
      tsn: values.tsn || undefined,
      brand: values.brand || undefined,
      model: values.model || undefined,
      variant: values.variant || undefined,
      next_hu_at: values.next_hu_at || undefined,
      notes: values.notes || undefined,
    };

    const result = isEdit
      ? await updateVehicle.mutateAsync(payload)
      : await createVehicle.mutateAsync(payload);

    onSuccess?.(result.data);
  }

  const customers = customersPage?.data ?? [];
  const pending = createVehicle.isPending || updateVehicle.isPending;

  return (
    <form className="space-y-6" onSubmit={form.handleSubmit(onSubmit)}>
      <ScheinFieldHint plate={plate} hsn={hsn} tsn={tsn} />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
          <span className="mb-1 block font-medium text-slate-700">Kennzeichen</span>
          <Input placeholder="EL-KA 123" {...form.register("plate", { required: true })} />
        </label>

        <label className="block text-sm">
          <span className="mb-1 block font-medium text-slate-700">HSN (2.1)</span>
          <Input placeholder="0603" maxLength={4} {...form.register("hsn")} />
        </label>

        <label className="block text-sm">
          <span className="mb-1 block font-medium text-slate-700">TSN (2.2)</span>
          <Input placeholder="BJM" maxLength={3} {...form.register("tsn")} />
        </label>

        <label className="block text-sm">
          <span className="mb-1 block font-medium text-slate-700">Marke</span>
          <Input {...form.register("brand")} />
        </label>

        <label className="block text-sm">
          <span className="mb-1 block font-medium text-slate-700">Modell</span>
          <Input {...form.register("model")} />
        </label>

        <label className="block text-sm">
          <span className="mb-1 block font-medium text-slate-700">Variante</span>
          <Input {...form.register("variant")} />
        </label>

        <label className="block text-sm">
          <span className="mb-1 block font-medium text-slate-700">FIN / VIN</span>
          <Input maxLength={17} {...form.register("vin")} />
        </label>

        <label className="block text-sm">
          <span className="mb-1 block font-medium text-slate-700">Nächste HU</span>
          <Input type="date" {...form.register("next_hu_at")} />
        </label>
      </div>

      <label className="block text-sm">
        <span className="mb-1 block font-medium text-slate-700">Notizen</span>
        <textarea
          className="min-h-24 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          {...form.register("notes")}
        />
      </label>

      {kbaMatch ? (
        <p className="rounded-lg bg-brand-50 px-3 py-2 text-sm text-brand-800">
          {kbaMatch.model
            ? `KBA-Treffer: ${kbaMatch.brand} ${kbaMatch.model}${kbaMatch.variant ? ` · ${kbaMatch.variant}` : ""}`
            : `Marke aus HSN: ${kbaMatch.brand}`}
        </p>
      ) : hsn.trim().length >= 4 && kbaFetched && !isEdit ? (
        <p className="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
          HSN unbekannt. Marke bitte manuell eintragen.
        </p>
      ) : null}

      {duplicates.length > 0 ? (
        <p className="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
          Hinweis: {duplicates.length} aktives Fahrzeug mit gleichem Kennzeichen gefunden.
        </p>
      ) : null}

      <Button type="submit" disabled={pending}>
        {pending ? "Speichern…" : isEdit ? "Änderungen speichern" : "Fahrzeug anlegen"}
      </Button>
    </form>
  );
}
