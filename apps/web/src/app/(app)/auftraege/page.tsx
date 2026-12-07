"use client";

import { useState } from "react";
import { LayoutGrid, List } from "lucide-react";
import { Button, PageHeader, SearchInput, Tabs } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { WorkOrderBoard } from "@/components/work-orders/work-order-board";
import { WorkOrderList } from "@/components/work-orders/work-order-list";
import { WorkOrderQuickCreateDialog } from "@/components/work-orders/work-order-quick-create-dialog";

type ViewMode = "board" | "list";

export default function OrdersPage() {
  const [view, setView] = useState<ViewMode>("board");
  const [search, setSearch] = useState("");
  const [createOpen, setCreateOpen] = useState(false);

  return (
    <div className="flex min-h-0 flex-1 flex-col gap-4">
      <PageHeader
        className="shrink-0"
        title="Aufträge"
        description="Kanban-Board der Werkstatt · ziehen zum Statuswechsel"
        actions={
          <Can permission="work_orders.create">
            <Button onClick={() => setCreateOpen(true)}>Neuer Auftrag</Button>
          </Can>
        }
        filters={
          <>
            <SearchInput
              placeholder="Kennzeichen oder Auftragsnummer…"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              className="max-w-md"
            />
            <Tabs
              variant="segmented"
              items={[
                { id: "board", label: "Board", icon: <LayoutGrid className="h-4 w-4" /> },
                { id: "list", label: "Liste", icon: <List className="h-4 w-4" /> },
              ]}
              activeId={view}
              onChange={(id) => setView(id as ViewMode)}
            />
          </>
        }
      />

      <div className="min-h-0 flex-1 overflow-hidden">
        {view === "board" ? (
          <WorkOrderBoard search={search} />
        ) : (
          <div className="h-full overflow-y-auto">
            <WorkOrderList search={search} embedded />
          </div>
        )}
      </div>

      <WorkOrderQuickCreateDialog open={createOpen} onOpenChange={setCreateOpen} />
    </div>
  );
}
