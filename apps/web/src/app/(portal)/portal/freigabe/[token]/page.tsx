import { QuoteApprovalPage } from "@/components/approvals/quote-approval-page";

type PageProps = {
  params: Promise<{ token: string }>;
};

export default async function PortalFreigabePage({ params }: PageProps) {
  const { token } = await params;

  return <QuoteApprovalPage token={token} portal />;
}
