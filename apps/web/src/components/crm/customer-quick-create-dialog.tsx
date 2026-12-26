"use client";

import { useEffect, useRef } from "react";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { Button, Input } from "@werkstattos/ui";
import {
  useCreateCustomer,
  useDuplicateCheck,
  useUpdateCustomer,
} from "@/lib/crm/hooks";
import type { Customer, CustomerType } from "@/lib/crm/types";

type CustomerQuickCreateDialogProps = {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  customer?: Customer | null;
};

type QuickCreateForm = {
  type: CustomerType;
  first_name: string;
  last_name: string;
  company_name: string;
  email: string;
  phone: string;
  mobile: string;
};

export function CustomerQuickCreateDialog({
  open,
  onOpenChange,
  customer = null,
}: CustomerQuickCreateDialogProps) {
  const router = useRouter();
  const createCustomer = useCreateCustomer();
  const updateCustomer = useUpdateCustomer();
  const isEdit = Boolean(customer);
  const saving = createCustomer.isPending || updateCustomer.isPending;
  const form = useForm<QuickCreateForm>({
    defaultValues: {
      type: "private",
      first_name: "",
      last_name: "",
      company_name: "",
      email: "",
      phone: "",
      mobile: "",
    },
  });

  const phone = form.watch("phone");
  const mobile = form.watch("mobile");
  const type = form.watch("type");

  const { data: duplicates = [] } = useDuplicateCheck(
    phone,
    mobile,
    open && Boolean(phone || mobile),
    customer?.id,
  );

  const { reset: resetForm } = form;
  const wasOpenRef = useRef(open);

  useEffect(() => {
    if (!open) {
      if (wasOpenRef.current) {
        resetForm();
        createCustomer.reset();
        updateCustomer.reset();
      }
      wasOpenRef.current = open;
      return;
    }

    resetForm({
      type: customer?.type ?? "private",
      first_name: customer?.first_name ?? "",
      last_name: customer?.last_name ?? "",
      company_name: customer?.company_name ?? "",
      email: customer?.email ?? "",
      phone: customer?.phone ?? "",
      mobile: customer?.mobile ?? "",
    });
    wasOpenRef.current = open;
  }, [open, customer, resetForm, createCustomer, updateCustomer]);

  if (!open) {
    return null;
  }

  async function onSubmit(values: QuickCreateForm) {
    const payload = {
      type: values.type,
      first_name: values.type === "private" ? values.first_name : undefined,
      last_name: values.type === "private" ? values.last_name : undefined,
      company_name: values.type === "business" ? values.company_name : undefined,
      email: values.email || undefined,
      phone: values.phone || undefined,
      mobile: values.mobile || undefined,
      source: customer?.source ?? "manual",
    };

    if (customer) {
      await updateCustomer.mutateAsync({ id: customer.id, input: payload });
      onOpenChange(false);
      return;
    }

    const result = await createCustomer.mutateAsync(payload);
    onOpenChange(false);
    router.push(`/kunden/${result.data.id}`);
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
      <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="quick-create-title"
        className="w-full max-w-lg rounded-xl bg-white p-6"
      >
        <div className="mb-4 flex items-start justify-between gap-3">
          <div>
            <h2 id="quick-create-title" className="text-lg font-extrabold tracking-tight text-slate-900">
              {isEdit ? "Kunde bearbeiten" : "Kunde anlegen"}
            </h2>
            <p className="text-sm text-slate-600">
              {isEdit ? "Kontaktdaten aktualisieren." : "Schnellerfassung in unter 10 Sekunden."}
            </p>
          </div>
          <button
            type="button"
            className="rounded-md px-2 py-1 text-slate-500 hover:bg-slate-100"
            onClick={() => onOpenChange(false)}
            aria-label="Schließen"
          >
            ✕
          </button>
        </div>

        <form className="space-y-4" onSubmit={form.handleSubmit(onSubmit)}>
          <div className="flex gap-2">
            {(["private", "business"] as const).map((value) => (
              <button
                key={value}
                type="button"
                onClick={() => form.setValue("type", value)}
                className={`rounded-lg px-3 py-1.5 text-[13px] font-medium ${
                  type === value
                    ? "bg-brand-500 text-slate-900"
                    : "bg-slate-100 text-slate-600"
                }`}
              >
                {value === "private" ? "Privat" : "Gewerblich"}
              </button>
            ))}
          </div>

          {type === "private" ? (
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <Input placeholder="Vorname" {...form.register("first_name", { required: true })} />
              <Input placeholder="Nachname" {...form.register("last_name", { required: true })} />
            </div>
          ) : (
            <Input
              placeholder="Firmenname"
              {...form.register("company_name", { required: true })}
            />
          )}

          <Input placeholder="E-Mail" type="email" {...form.register("email")} />
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Input placeholder="Telefon" {...form.register("phone")} />
            <Input placeholder="Mobil" {...form.register("mobile")} />
          </div>

          {duplicates.length > 0 ? (
            <div className="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
              <p className="font-medium">Mögliche Dublette erkannt</p>
              <ul className="mt-1 list-disc pl-5">
                {duplicates.map((row) => (
                  <li key={row.id}>{row.display_name}</li>
                ))}
              </ul>
            </div>
          ) : null}

          {createCustomer.error || updateCustomer.error ? (
            <p className="text-sm text-red-600">
              {(createCustomer.error ?? updateCustomer.error)?.message}
            </p>
          ) : null}

          <div className="flex justify-end gap-2">
            <Button variant="secondary" type="button" onClick={() => onOpenChange(false)}>
              Abbrechen
            </Button>
            <Button type="submit" disabled={saving}>
              {saving ? "Speichern…" : "Kunde speichern"}
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}
