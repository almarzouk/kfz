"use client";

import Link from "next/link";
import { useState } from "react";
import { Badge, Button, Card, EmptyState, PageHeader, SearchInput, SkeletonCard } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { EmployeeCreateForm } from "@/components/team/employee-create-form";
import { useEmployees } from "@/lib/team/hooks";

export function EmployeeList() {
  const [search, setSearch] = useState("");
  const [showCreate, setShowCreate] = useState(false);
  const { data: employees = [], isLoading } = useEmployees(search.length >= 2 ? search : undefined);

  return (
    <div className="space-y-6">
      <PageHeader
        title="Team"
        description="Mitarbeiterprofile, Qualifikationen und Abwesenheiten."
        actions={
          <Can permission="employees.manage">
            <Button onClick={() => setShowCreate((value) => !value)}>
              {showCreate ? "Abbrechen" : "Mitarbeiter anlegen"}
            </Button>
          </Can>
        }
        filters={
          <SearchInput
            className="max-w-md"
            placeholder="Team durchsuchen…"
            value={search}
            onChange={(event) => setSearch(event.target.value)}
          />
        }
      />

      {showCreate ? <EmployeeCreateForm onCancel={() => setShowCreate(false)} /> : null}

      {isLoading ? (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {Array.from({ length: 6 }).map((_, index) => (
            <SkeletonCard key={index} />
          ))}
        </div>
      ) : employees.length === 0 ? (
        <EmptyState
          title="Noch keine Mitarbeiter"
          description="Legen Sie Profile für Ihr Werkstatt-Team an."
        />
      ) : (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {employees.map((employee) => {
            const criticalQuals =
              employee.qualifications?.filter((item) => item.expiry_status === "critical").length ?? 0;

            return (
              <Link key={employee.id} href={`/team/${employee.id}`}>
                <Card hover className="h-full p-5 transition-all duration-200 hover:border-brand-200">
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <p className="font-semibold text-slate-900">{employee.display_name}</p>
                      <p className="mt-1 text-sm text-slate-500">
                        {employee.user_email ?? employee.phone ?? "Kein Login verknüpft"}
                      </p>
                    </div>
                    <span
                      className="mt-1 h-3 w-3 shrink-0 rounded-full ring-2 ring-white"
                      style={{ backgroundColor: employee.color ?? "#94a3b8" }}
                    />
                  </div>
                  <div className="mt-4 flex flex-wrap gap-2">
                    <Badge variant={employee.active ? "success" : "outline"} dot>
                      {employee.active ? "Aktiv" : "Inaktiv"}
                    </Badge>
                    {criticalQuals > 0 ? (
                      <Badge variant="warning" dot>
                        {criticalQuals} Qualifikation{criticalQuals > 1 ? "en" : ""} läuft ab
                      </Badge>
                    ) : null}
                  </div>
                </Card>
              </Link>
            );
          })}
        </div>
      )}
    </div>
  );
}
