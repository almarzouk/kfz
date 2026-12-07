"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { Badge, Card, CardContent, CardHeader, CardTitle } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { useAutomationRules } from "@/lib/automation/hooks";
import type { AutomationRule } from "@/lib/automation/types";

function RuleRow({ rule }: { rule: AutomationRule }) {
  return (
    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-100 px-4 py-3">
      <div>
        <div className="flex flex-wrap items-center gap-2">
          <p className="font-medium text-slate-900">{rule.name}</p>
          {rule.is_recipe ? <Badge variant="secondary">Rezept</Badge> : null}
          {rule.is_active ? (
            <Badge variant="success">Aktiv</Badge>
          ) : (
            <Badge variant="outline">Entwurf</Badge>
          )}
          <span className="text-xs text-slate-500">v{rule.version}</span>
        </div>
        <p className="mt-1 text-xs text-slate-500">
          {rule.stats.executions_planned} geplant · {rule.stats.executions_sent} gesendet
        </p>
      </div>
      <Can permission="automation.manage">
        <Link
          href={`/automationen/regeln/${rule.id}`}
          className="inline-flex h-9 items-center rounded-xl border border-slate-200/80 bg-white px-3.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
        >
          Bearbeiten
        </Link>
      </Can>
    </div>
  );
}

export function AutomationRulesList() {
  const { data, isLoading, isError } = useAutomationRules();
  const customRules = useMemo(
    () => (data ?? []).filter((rule) => !rule.is_recipe),
    [data],
  );

  if (isLoading) {
    return <p className="text-sm text-slate-500">Lade Regeln…</p>;
  }

  if (isError) {
    return <p className="text-sm text-red-600">Regeln konnten nicht geladen werden.</p>;
  }

  return (
    <Card>
      <CardHeader className="flex flex-row items-center justify-between gap-4">
        <div>
          <CardTitle>Eigene Regeln</CardTitle>
          <p className="mt-1 text-sm text-slate-600">
            Individuelle Automationen mit Trigger, Bedingungen, Schritten und Ziel.
          </p>
        </div>
        <Can permission="automation.manage">
          <Link
            href="/automationen/regeln/neu"
            className="inline-flex h-11 items-center rounded-xl border border-brand-500 bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600"
          >
            Neue Regel
          </Link>
        </Can>
      </CardHeader>
      <CardContent className="space-y-3">
        {customRules.length === 0 ? (
          <p className="text-sm text-slate-500">
            Noch keine eigenen Regeln. Starten Sie mit der Inspektion-Vorlage oder bauen Sie eine
            Regel von Grund auf.
          </p>
        ) : (
          customRules.map((rule) => <RuleRow key={rule.id} rule={rule} />)
        )}
      </CardContent>
    </Card>
  );
}
