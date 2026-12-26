"use client";

import { useState } from "react";
import { LayoutGrid, List } from "lucide-react";
import { Button, Choice, PageHeader, SearchInput, Tabs, useUrlState } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { MyWork } from "@/components/hall/my-work";
import { HallStage } from "@/components/hall/hall-stage";
import { STATIONS } from "@/components/hall/yard";
import { WorkOrderBoard } from "@/components/work-orders/work-order-board";
import { WorkOrderList } from "@/components/work-orders/work-order-list";
import { WorkOrderQuickCreateDialog } from "@/components/work-orders/work-order-quick-create-dialog";
import { useMe, usePermissions } from "@/lib/auth/hooks";
import type { WorkOrderStatus } from "@/lib/work-orders/types";

type ViewMode = "board" | "list";

export default function OrdersPage() {
  const { data: me } = useMe();
  const permissions = usePermissions();
  const [view, setView] = useUrlState<ViewMode>("ansicht", "board", ["board", "list"]);
  const [search, setSearch] = useUrlState<string>("q", "");
  const [status, setStatus] = useUrlState<string>("status", "");
  const [approval, setApproval] = useUrlState<"" | "offen">("freigabe", "", ["", "offen"]);
  const [createOpen, setCreateOpen] = useState(false);
  const statuses = status ? (status.split(",") as WorkOrderStatus[]) : [];
  const pendingOnly = approval === "offen";
  const stations = STATIONS.map((station) => ({ value: station.statuses.join(","), label: station.label }));
  // Without a dashboard this page is the start page, so the hall opens it.
  const isStart = Boolean(me) && !permissions.includes("dashboard.view") && permissions.includes("appointments.view");

  return (
    <>
      {isStart ? <HallStage title="Die Halle" userId={me?.user.id} /> : null}
      <div className="shell-main flex flex-col gap-4">
        <PageHeader
          title="Aufträge"
          description="Jede Spalte ist ein Schritt, vom Anruf bis zur Abholung."
          actions={
            <>
              <Tabs
                variant="segmented"
                aria-label="Ansicht"
                items={[
                  { id: "board", label: "Tafel", icon: <LayoutGrid className="h-4 w-4" aria-hidden /> },
                  { id: "list", label: "Liste", icon: <List className="h-4 w-4" aria-hidden /> },
                ]}
                activeId={view}
                onChange={(id) => setView(id as ViewMode)}
              />
              <Can permission="work_orders.create">
                <Button className="h-11 text-base" onClick={() => setCreateOpen(true)}>
                  Neuer Auftrag
                </Button>
              </Can>
            </>
          }
          filters={
            <>
              <SearchInput
                placeholder="Kennzeichen oder Auftragsnummer"
                aria-label="Kennzeichen oder Auftragsnummer"
                value={search}
                onChange={(event) => setSearch(event.target.value)}
                className="max-w-xs"
              />
              <Choice
                label="Schritt"
                value={pendingOnly ? "offen" : status}
                onChange={(next) => {
                  setApproval(next === "offen" ? "offen" : "");
                  setStatus(next === "offen" ? "" : next);
                }}
                options={[
                  { value: "", label: "Alle" },
                  ...stations,
                  // Any other combination from a link stays visible as its own option.
                  ...(status && !stations.some((station) => station.value === status) ? [{ value: status, label: "Auswahl" }] : []),
                  { value: "offen", label: "Freigabe offen" },
                ]}
              />
            </>
          }
        />

        {view === "board" ? (
          <WorkOrderBoard search={search} statuses={statuses} pendingOnly={pendingOnly} />
        ) : (
          <WorkOrderList search={search} statuses={statuses} pendingOnly={pendingOnly} embedded />
        )}
        {isStart ? <MyWork userId={me?.user.id} /> : null}
      </div>

      <WorkOrderQuickCreateDialog open={createOpen} onOpenChange={setCreateOpen} />
    </>
  );
}
