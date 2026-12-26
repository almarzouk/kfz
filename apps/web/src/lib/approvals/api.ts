import { apiFetchEnvelope } from "@/lib/api";

export type QuoteApprovalPreview = {
  work_order: { id: string; number: string | null; status: string };
  company: { name: string; phone: string | null };
  branding?: {
    name: string;
    logo_url: string | null;
    primary_color: string;
    secondary_color: string;
  };
  customer_name: string | null;
  vehicle: { plate: string | null; model: string; color: string | null } | null;
  items: Array<{
    id: string;
    type: string;
    title: string;
    description: string | null;
    qty: number;
    unit: string;
    unit_price_cents: number;
    line_total_cents: number;
  }>;
  photos: Array<{
    id: string;
    kind: string;
    caption: string | null;
    mime_type: string | null;
    download_url: string;
  }>;
  expires_at: string;
};

export type QuoteApprovalSubmission = {
  approvedItemIds: string[];
  declinedItemIds: string[];
  itemComments: Record<string, string>;
};

export async function fetchQuoteApproval(token: string): Promise<QuoteApprovalPreview> {
  const envelope = await apiFetchEnvelope<QuoteApprovalPreview>(
    `/public/quote-approvals/${token}`,
    { skipCsrf: true },
  );

  return envelope.data;
}

export async function submitQuoteApproval(
  token: string,
  submission: QuoteApprovalSubmission,
): Promise<{ work_order_id: string; status: string; snapshot_hash: string }> {
  const envelope = await apiFetchEnvelope<{ work_order_id: string; status: string; snapshot_hash: string }>(
    `/public/quote-approvals/${token}`,
    {
      method: "POST",
      skipCsrf: true,
      body: JSON.stringify({
        approved_item_ids: submission.approvedItemIds,
        declined_item_ids: submission.declinedItemIds,
        item_comments: submission.itemComments,
      }),
    },
  );

  return envelope.data;
}

export function formatEuro(cents: number): string {
  return new Intl.NumberFormat("de-DE", {
    style: "currency",
    currency: "EUR",
  }).format(cents / 100);
}
