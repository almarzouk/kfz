import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  createDunning,
  fetchPayments,
  fetchReceivablesAging,
  paymentKeys,
  recordPayment,
  type RecordPaymentInput,
} from "@/lib/payments/api";

export function usePayments() {
  return useQuery({
    queryKey: paymentKeys.list(),
    queryFn: fetchPayments,
  });
}

export function useReceivablesAging() {
  return useQuery({
    queryKey: paymentKeys.aging(),
    queryFn: fetchReceivablesAging,
  });
}

export function useRecordPayment() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ documentId, input }: { documentId: string; input: RecordPaymentInput }) =>
      recordPayment(documentId, input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: paymentKeys.all });
      queryClient.invalidateQueries({ queryKey: ["billing-documents"] });
    },
  });
}

export function useCreateDunning() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({
      documentId,
      level,
      feeCents,
    }: {
      documentId: string;
      level: number;
      feeCents?: number;
    }) => createDunning(documentId, level, feeCents),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: paymentKeys.all });
      queryClient.invalidateQueries({ queryKey: ["billing-documents"] });
    },
  });
}
