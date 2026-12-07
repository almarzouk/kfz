"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  commitImport,
  fetchImport,
  importKeys,
  runImportDryRun,
  updateImportMapping,
  uploadImportFile,
} from "@/lib/imports/api";
import type { ImportMapping } from "@/lib/imports/types";

export function useImport(id?: string) {
  return useQuery({
    queryKey: id ? importKeys.detail(id) : ["imports", "empty"],
    queryFn: () => fetchImport(id as string),
    enabled: Boolean(id),
    refetchInterval: (query) => {
      const status = query.state.data?.status;

      return status === "processing" ? 1000 : false;
    },
  });
}

export function useUploadImport() {
  return useMutation({
    mutationFn: uploadImportFile,
  });
}

export function useUpdateImportMapping(importId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (mapping: ImportMapping) => updateImportMapping(importId, mapping),
    onSuccess: (data) => {
      queryClient.setQueryData(importKeys.detail(importId), data);
    },
  });
}

export function useImportDryRun(importId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () => runImportDryRun(importId),
    onSuccess: (data) => {
      queryClient.setQueryData(importKeys.detail(importId), data);
    },
  });
}

export function useImportCommit(importId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () => commitImport(importId),
    onSuccess: (data) => {
      queryClient.setQueryData(importKeys.detail(importId), data);
    },
  });
}
