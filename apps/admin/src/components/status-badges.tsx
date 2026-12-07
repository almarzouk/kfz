import { Badge } from "@werkstattos/ui";
import { workshopStatus } from "@/lib/labels";
import type { BillingStatus } from "@/lib/types";

export function WorkshopStatusBadge({ status, isSuspended }: { status: BillingStatus; isSuspended: boolean }) {
  const { label, variant } = workshopStatus(status, isSuspended);

  return (
    <Badge variant={variant} dot>
      {label}
    </Badge>
  );
}

export function UserStatusBadge({ locked }: { locked: boolean }) {
  return locked ? (
    <Badge variant="destructive" dot>
      Gesperrt
    </Badge>
  ) : (
    <Badge variant="success" dot>
      Aktiv
    </Badge>
  );
}

export function PlanBadge({ plan }: { plan: { name: string } | null }) {
  return plan ? <Badge variant="outline">{plan.name}</Badge> : <span className="text-slate-400">Kein Tarif</span>;
}
