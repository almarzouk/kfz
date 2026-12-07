import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  checkDuplicatePlates,
  createVehicle,
  fetchVehicle,
  fetchVehicleDocumentDownloadUrl,
  fetchVehicleDocuments,
  fetchVehicles,
  fetchVehicleTimeline,
  lookupKbaType,
  recordVehicleMileage,
  transferVehicle,
  updateVehicle,
  uploadVehicleDocument,
  vehicleKeys,
} from "@/lib/vehicles/api";
import type { VehicleInput, VehicleListFilters } from "@/lib/vehicles/types";

export function useVehicles(filters: VehicleListFilters = {}) {
  return useQuery({
    queryKey: vehicleKeys.list(filters),
    queryFn: () => fetchVehicles(filters),
  });
}

export function useVehicle(id: string) {
  return useQuery({
    queryKey: vehicleKeys.detail(id),
    queryFn: () => fetchVehicle(id),
    enabled: Boolean(id),
  });
}

export function useDuplicatePlateCheck(
  plate?: string,
  excludeId?: string,
  enabled = true,
) {
  return useQuery({
    queryKey: vehicleKeys.duplicateCheck(plate, excludeId),
    queryFn: () => checkDuplicatePlates(plate ?? "", excludeId),
    enabled: enabled && Boolean(plate && plate.trim().length >= 3),
  });
}

export function useKbaLookup(hsn?: string, tsn?: string, enabled = true) {
  const normalizedHsn = hsn?.trim() ?? "";
  const normalizedTsn = tsn?.trim() ?? "";

  return useQuery({
    queryKey: vehicleKeys.kbaLookup(normalizedHsn, normalizedTsn || undefined),
    queryFn: () => lookupKbaType(normalizedHsn, normalizedTsn || undefined),
    enabled: enabled && normalizedHsn.length >= 4,
  });
}

export function useCreateVehicle() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: VehicleInput) => createVehicle(input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: vehicleKeys.all });
    },
  });
}

export function useUpdateVehicle(id: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: Partial<VehicleInput>) => updateVehicle(id, input),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: vehicleKeys.all });
      queryClient.invalidateQueries({ queryKey: vehicleKeys.detail(id) });
    },
  });
}

export function useRecordMileage(vehicleId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (km: number) => recordVehicleMileage(vehicleId, km),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: vehicleKeys.detail(vehicleId) });
      queryClient.invalidateQueries({ queryKey: vehicleKeys.timeline(vehicleId) });
    },
  });
}

export function useTransferVehicle(vehicleId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: { toCustomerId: string; notes?: string }) =>
      transferVehicle(vehicleId, input.toCustomerId, input.notes),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: vehicleKeys.all });
      queryClient.invalidateQueries({ queryKey: vehicleKeys.detail(vehicleId) });
    },
  });
}

export function useVehicleTimeline(vehicleId: string) {
  return useQuery({
    queryKey: vehicleKeys.timeline(vehicleId),
    queryFn: () => fetchVehicleTimeline(vehicleId),
    enabled: Boolean(vehicleId),
  });
}

export function useVehicleDocuments(vehicleId: string) {
  return useQuery({
    queryKey: vehicleKeys.documents(vehicleId),
    queryFn: () => fetchVehicleDocuments(vehicleId),
    enabled: Boolean(vehicleId),
  });
}

export function useUploadVehicleDocument(vehicleId: string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: { file: File; title: string; category?: string }) =>
      uploadVehicleDocument(vehicleId, input.file, input.title, input.category),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: vehicleKeys.documents(vehicleId) });
      queryClient.invalidateQueries({ queryKey: vehicleKeys.timeline(vehicleId) });
    },
  });
}

export function useVehicleDocumentDownload(vehicleId: string) {
  return useMutation({
    mutationFn: (documentId: string) =>
      fetchVehicleDocumentDownloadUrl(vehicleId, documentId),
  });
}
