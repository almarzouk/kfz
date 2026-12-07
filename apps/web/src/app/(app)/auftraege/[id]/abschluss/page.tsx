import { WorkOrderCompletionScreen } from "@/components/work-orders/work-order-completion-screen";

type WorkOrderCompletionPageProps = {
  params: Promise<{ id: string }>;
};

export default async function WorkOrderCompletionPage({ params }: WorkOrderCompletionPageProps) {
  const { id } = await params;

  return <WorkOrderCompletionScreen workOrderId={id} />;
}
