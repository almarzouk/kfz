import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { ApiClientError } from "@/lib/api";
import {
  createWorkOrder,
  createWorkOrderComment,
  createWorkOrderTask,
  deleteWorkOrderTask,
  downloadWorkOrderMedia,
  fetchStatusTransitions,
  fetchWorkOrder,
  fetchWorkOrderComments,
  fetchWorkOrderMedia,
  fetchWorkOrderTasks,
  fetchWorkOrders,
  toggleWorkOrderTaskDone,
  transitionWorkOrderStatus,
  updateWorkOrderMedia,
  uploadWorkOrderMedia,
  workOrderKeys,
} from "@/lib/work-orders/api";
import { compressImageFile } from "@/lib/work-orders/compress-image";
import { uploadWithRetry } from "@/lib/work-orders/upload-with-retry";
import { applyBoardMove } from "@/lib/work-orders/board";
import type {
  PaginatedWorkOrders,
  WorkOrderInput,
  WorkOrderListFilters,
  WorkOrderStatus,
} from "@/lib/work-orders/types";

export function useWorkOrders(filters: WorkOrderListFilters = {}, poll = false) {
  return useQuery({
    queryKey: workOrderKeys.list(filters),
    queryFn: () => fetchWorkOrders(filters),
    refetchInterval: poll ? 15_000 : false,
  });
}

export function useWorkOrder(id: string) {
  return useQuery({
    queryKey: workOrderKeys.detail(id),
    queryFn: () => fetchWorkOrder(id),
    enabled: Boolean(id),
  });
}

export function useStatusTransitions() {
  return useQuery({
    queryKey: workOrderKeys.transitions(),
    queryFn: fetchStatusTransitions,
    staleTime: 60_000,
  });
}

export function useCreateWorkOrder() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: WorkOrderInput) => createWorkOrder(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.all });
    },
  });
}

export function useTransitionWorkOrderStatus(boardFilters?: WorkOrderListFilters) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: { id: string; status: WorkOrderStatus; note?: string }) =>
      transitionWorkOrderStatus(input.id, input.status, input.note),
    onMutate: async (input) => {
      if (!boardFilters) return;

      const key = workOrderKeys.list(boardFilters);
      await queryClient.cancelQueries({ queryKey: key });
      const previous = queryClient.getQueryData<PaginatedWorkOrders>(key);

      if (previous) {
        queryClient.setQueryData<PaginatedWorkOrders>(key, {
          ...previous,
          data: applyBoardMove(previous.data, input.id, input.status),
        });
      }

      return { previous, key };
    },
    onError: (error, _input, context) => {
      if (context?.previous && context.key) {
        queryClient.setQueryData(context.key, context.previous);
      }

      if (error instanceof ApiClientError && error.status === 409) {
        return;
      }
    },
    onSettled: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.all });
    },
  });
}

export function useWorkOrderTasks(workOrderId: string) {
  return useQuery({
    queryKey: workOrderKeys.tasks(workOrderId),
    queryFn: () => fetchWorkOrderTasks(workOrderId),
    enabled: Boolean(workOrderId),
  });
}

export function useCreateWorkOrderTask(workOrderId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (title: string) => createWorkOrderTask(workOrderId, title),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.detail(workOrderId) });
      queryClient.invalidateQueries({ queryKey: workOrderKeys.tasks(workOrderId) });
    },
  });
}

export function useToggleWorkOrderTask(workOrderId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: { taskId: string; done?: boolean }) =>
      toggleWorkOrderTaskDone(workOrderId, input.taskId, input.done),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.detail(workOrderId) });
      queryClient.invalidateQueries({ queryKey: workOrderKeys.tasks(workOrderId) });
    },
  });
}

export function useDeleteWorkOrderTask(workOrderId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (taskId: string) => deleteWorkOrderTask(workOrderId, taskId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.detail(workOrderId) });
      queryClient.invalidateQueries({ queryKey: workOrderKeys.tasks(workOrderId) });
    },
  });
}

export function useWorkOrderMedia(workOrderId: string) {
  return useQuery({
    queryKey: workOrderKeys.media(workOrderId),
    queryFn: () => fetchWorkOrderMedia(workOrderId),
    enabled: Boolean(workOrderId),
  });
}

export function useUploadWorkOrderMedia(workOrderId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (input: {
      file: File;
      kind?: import("@/lib/work-orders/types").WorkOrderMediaKind;
      caption?: string;
      shareWithCustomer?: boolean;
    }) => {
      const prepared =
        input.file.type.startsWith("image/") ? await compressImageFile(input.file) : input.file;

      return uploadWithRetry(() =>
        uploadWorkOrderMedia(workOrderId, prepared, {
          kind: input.kind,
          caption: input.caption,
          shareWithCustomer: input.shareWithCustomer,
        }),
      );
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.detail(workOrderId) });
      queryClient.invalidateQueries({ queryKey: workOrderKeys.media(workOrderId) });
    },
  });
}

export function useUpdateWorkOrderMedia(workOrderId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: {
      mediaId: string;
      patch: {
        caption?: string;
        share_with_customer?: boolean;
        kind?: import("@/lib/work-orders/types").WorkOrderMediaKind;
      };
    }) => updateWorkOrderMedia(workOrderId, input.mediaId, input.patch),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.detail(workOrderId) });
      queryClient.invalidateQueries({ queryKey: workOrderKeys.media(workOrderId) });
    },
  });
}

export function useWorkOrderMediaDownload(workOrderId: string) {
  return useMutation({
    mutationFn: (mediaId: string) => downloadWorkOrderMedia(workOrderId, mediaId),
  });
}

export function useWorkOrderComments(workOrderId: string) {
  return useQuery({
    queryKey: workOrderKeys.comments(workOrderId),
    queryFn: () => fetchWorkOrderComments(workOrderId),
    enabled: Boolean(workOrderId),
  });
}

export function useCreateWorkOrderComment(workOrderId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (body: string) => createWorkOrderComment(workOrderId, body),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: workOrderKeys.detail(workOrderId) });
      queryClient.invalidateQueries({ queryKey: workOrderKeys.comments(workOrderId) });
    },
  });
}
