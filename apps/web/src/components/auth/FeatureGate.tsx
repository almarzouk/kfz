"use client";

import type { ReactNode } from "react";
import { useFeature } from "@/lib/auth/hooks";

interface FeatureGateProps {
  feature: string;
  children: ReactNode;
  fallback?: ReactNode;
}

export function FeatureGate({
  feature,
  children,
  fallback = null,
}: FeatureGateProps) {
  const enabled = useFeature(feature);

  if (!enabled) {
    return fallback;
  }

  return children;
}
