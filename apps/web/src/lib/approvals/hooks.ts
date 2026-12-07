"use client";

import { useMutation, useQuery } from "@tanstack/react-query";
import {
  fetchQuoteApproval,
  formatEuro,
  submitQuoteApproval,
  type QuoteApprovalSubmission,
} from "@/lib/approvals/api";

export function useQuoteApproval(token: string) {
  return useQuery({
    queryKey: ["quote-approval", token],
    queryFn: () => fetchQuoteApproval(token),
    enabled: Boolean(token),
    retry: false,
  });
}

export function useSubmitQuoteApproval(token: string) {
  return useMutation({
    mutationFn: (submission: QuoteApprovalSubmission) => submitQuoteApproval(token, submission),
  });
}

export { formatEuro };
