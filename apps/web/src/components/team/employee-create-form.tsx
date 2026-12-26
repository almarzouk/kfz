"use client";

import { type ReactNode, useEffect, useRef } from "react";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { Button, Card, Input, Label, Select } from "@werkstattos/ui";
import { useCreateEmployee } from "@/lib/team/hooks";
import {
  EMPLOYEE_ROLE_OPTIONS,
  type EmployeeAccountInput,
  type EmployeeInput,
} from "@/lib/team/types";

type EmployeeCreateFormValues = {
  first_name: string;
  last_name: string;
  phone: string;
  street: string;
  postal_code: string;
  city: string;
  employment_start: string;
  weekly_hours: string;
  color: string;
  create_login: boolean;
  email: string;
  password: string;
  role: NonNullable<EmployeeAccountInput["role"]>;
  pin: string;
};

const defaultValues: EmployeeCreateFormValues = {
  first_name: "",
  last_name: "",
  phone: "",
  street: "",
  postal_code: "",
  city: "",
  employment_start: "",
  weekly_hours: "40",
  color: "#4c4ee0",
  create_login: true,
  email: "",
  password: "",
  role: "mechanic",
  pin: "",
};

type EmployeeCreateFormProps = {
  onCancel: () => void;
};

function FormSection({
  title,
  description,
  children,
}: {
  title: string;
  description?: string;
  children: ReactNode;
}) {
  return (
    <section className="space-y-4">
      <div>
        <h3 className="text-sm font-semibold text-slate-900">{title}</h3>
        {description ? (
          <p className="mt-1 text-sm text-slate-500">{description}</p>
        ) : null}
      </div>
      {children}
    </section>
  );
}

export function EmployeeCreateForm({ onCancel }: EmployeeCreateFormProps) {
  const router = useRouter();
  const createEmployee = useCreateEmployee();
  const form = useForm<EmployeeCreateFormValues>({ defaultValues });
  const createLogin = form.watch("create_login");
  const wasMountedRef = useRef(true);

  useEffect(() => {
    return () => {
      wasMountedRef.current = false;
    };
  }, []);

  async function onSubmit(values: EmployeeCreateFormValues) {
    const address =
      values.street || values.postal_code || values.city
        ? {
            street: values.street || undefined,
            postal_code: values.postal_code || undefined,
            city: values.city || undefined,
          }
        : undefined;

    const payload: EmployeeInput = {
      first_name: values.first_name.trim(),
      last_name: values.last_name.trim(),
      phone: values.phone.trim() || undefined,
      address,
      employment_start: values.employment_start || undefined,
      weekly_hours: values.weekly_hours
        ? Number(values.weekly_hours)
        : undefined,
      color: values.color || undefined,
      pin: values.pin.trim() || undefined,
    };

    if (values.create_login && values.email.trim()) {
      payload.account = {
        email: values.email.trim(),
        password: values.password,
        role: values.role ?? "mechanic",
      };
    }

    const employee = await createEmployee.mutateAsync(payload);

    if (!wasMountedRef.current) {
      return;
    }

    router.push(`/team/${employee.id}`);
  }

  return (
    <Card className="overflow-hidden">
      <div className="border-b border-slate-100 px-6 py-5">
        <h2 className="text-lg font-extrabold tracking-tight text-slate-900">
          Neuer Mitarbeiter
        </h2>
        <p className="mt-1 text-sm text-slate-500">
          Stammdaten, Kontakt und optional ein Login für die Werkstatt-App.
        </p>
      </div>

      <form className="space-y-8" onSubmit={form.handleSubmit(onSubmit)}>
        <FormSection title="Persönliche Daten">
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Label htmlFor="first_name" required>
              Vorname
              <Input
                id="first_name"
                placeholder="Max"
                {...form.register("first_name", { required: true })}
              />
            </Label>
            <Label htmlFor="last_name" required>
              Nachname
              <Input
                id="last_name"
                placeholder="Mustermann"
                {...form.register("last_name", { required: true })}
              />
            </Label>
            <Label htmlFor="employment_start">
              Eintrittsdatum
              <Input
                id="employment_start"
                type="date"
                {...form.register("employment_start")}
              />
            </Label>
          </div>
        </FormSection>

        <FormSection
          title="Kontakt & Adresse"
          description="Telefon und Anschrift für interne Kontaktdaten."
        >
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Label htmlFor="phone">
              Telefon
              <Input
                id="phone"
                type="tel"
                placeholder="0721 123456"
                {...form.register("phone")}
              />
            </Label>
            <Label htmlFor="street" className="sm:col-span-2 lg:col-span-2">
              Straße & Hausnummer
              <Input
                id="street"
                placeholder="Hauptstraße 12"
                {...form.register("street")}
              />
            </Label>
            <Label htmlFor="postal_code">
              PLZ
              <Input
                id="postal_code"
                placeholder="76133"
                {...form.register("postal_code")}
              />
            </Label>
            <Label htmlFor="city" className="sm:col-span-2">
              Ort
              <Input
                id="city"
                placeholder="Karlsruhe"
                {...form.register("city")}
              />
            </Label>
          </div>
        </FormSection>

        <FormSection title="Beschäftigung">
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Label htmlFor="weekly_hours">
              Wochenstunden
              <Input
                id="weekly_hours"
                type="number"
                min={0}
                max={80}
                step={0.5}
                {...form.register("weekly_hours")}
              />
            </Label>
            <Label htmlFor="color">
              Farbe (Plantafel)
              <div className="flex items-center gap-3">
                <Input
                  id="color"
                  type="color"
                  className="h-12 w-20 shrink-0 cursor-pointer px-2 py-2"
                  {...form.register("color")}
                />
                <span className="tabular-nums text-sm text-slate-500">
                  {form.watch("color")}
                </span>
              </div>
            </Label>
            <Label htmlFor="pin">
              Kiosk-PIN
              <Input
                id="pin"
                inputMode="numeric"
                placeholder="4–6 Ziffern"
                maxLength={6}
                {...form.register("pin")}
              />
            </Label>
          </div>
        </FormSection>

        <FormSection
          title="Systemzugang"
          description="E-Mail wird als Benutzername für den Login verwendet."
        >
          <label className="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/50 px-4 py-3">
            <input
              type="checkbox"
              className="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500/20"
              {...form.register("create_login")}
            />
            <span className="text-sm font-medium text-slate-700">
              Login-Konto für diesen Mitarbeiter anlegen
            </span>
          </label>

          {createLogin ? (
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <Label htmlFor="email" className="sm:col-span-2">
                E-Mail (Benutzername)
                <Input
                  id="email"
                  type="email"
                  placeholder="max@werkstatt.de"
                  {...form.register("email", { required: createLogin })}
                />
              </Label>
              <Label htmlFor="role">
                Rolle
                <Select id="role" {...form.register("role")}>
                  {EMPLOYEE_ROLE_OPTIONS.map((option) => (
                    <option key={option.value} value={option.value}>
                      {option.label}
                    </option>
                  ))}
                </Select>
              </Label>
              <Label htmlFor="password" className="sm:col-span-2 lg:col-span-3">
                Passwort
                <Input
                  id="password"
                  type="password"
                  placeholder="Mindestens 8 Zeichen"
                  autoComplete="new-password"
                  {...form.register("password", {
                    required: createLogin,
                    minLength: createLogin ? 8 : undefined,
                  })}
                />
              </Label>
            </div>
          ) : null}
        </FormSection>

        {createEmployee.error ? (
          <p className="text-sm text-rose-600">
            {createEmployee.error.message}
          </p>
        ) : null}

        <div className="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-6">
          <Button type="button" variant="outline" onClick={onCancel}>
            Abbrechen
          </Button>
          <Button
            type="submit"
            disabled={createEmployee.isPending}
            loading={createEmployee.isPending}
          >
            Mitarbeiter anlegen
          </Button>
        </div>
      </form>
    </Card>
  );
}
