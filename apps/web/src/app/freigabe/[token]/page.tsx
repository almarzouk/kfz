import { QuoteApprovalPage } from "@/components/approvals/quote-approval-page";

type PageProps = {
  params: Promise<{ token: string }>;
};

export default async function FreigabePage({ params }: PageProps) {
  const { token } = await params;

  return <QuoteApprovalPage token={token} />;
}
