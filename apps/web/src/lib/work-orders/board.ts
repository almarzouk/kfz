import type { WorkOrderListItem, WorkOrderStatus } from "@/lib/work-orders/types";

export function canDropOnStatus(
  order: Pick<WorkOrderListItem, "status" | "allowed_next_statuses">,
  targetStatus: WorkOrderStatus,
): boolean {
  return (order.allowed_next_statuses ?? []).includes(targetStatus);
}

export function applyBoardMove(
  orders: WorkOrderListItem[],
  orderId: string,
  targetStatus: WorkOrderStatus,
): WorkOrderListItem[] {
  return orders.map((order) =>
    order.id === orderId
      ? {
          ...order,
          status: targetStatus,
        }
      : order,
  );
}
