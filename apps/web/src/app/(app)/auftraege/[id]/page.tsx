import { WorkOrderDetailShell } from "@/components/work-orders/work-order-detail-shell";

type WorkOrderDetailPageProps = {
  params: Promise<{ id: string }>;
};

export default async function WorkOrderDetailPage({ params }: WorkOrderDetailPageProps) {
  const { id } = await params;

  return <WorkOrderDetailShell workOrderId={id} />;
}
