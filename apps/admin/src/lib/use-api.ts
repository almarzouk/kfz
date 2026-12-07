"use client";

import { useCallback, useEffect, useState } from "react";
import { ApiError, request } from "./api";

export type ApiState<T, M> = {
  data: T | undefined;
  meta: M | undefined;
  error: ApiError | null;
  loading: boolean;
  reload: () => void;
};

/**
 * Fetches a GET endpoint and refetches whenever `path` changes. Keeps the
 * previous data while a new page/filter loads, so tables do not flicker.
 * Pass `null` to skip fetching.
 */
export function useApi<T, M = Record<string, unknown>>(path: string | null): ApiState<T, M> {
  const [state, setState] = useState<{ data?: T; meta?: M; error: ApiError | null; loading: boolean }>({
    error: null,
    loading: path !== null,
  });
  const [version, setVersion] = useState(0);

  useEffect(() => {
    if (path === null) {
      return;
    }

    const controller = new AbortController();
    // eslint-disable-next-line react-hooks/set-state-in-effect -- loading flag must flip before the request starts
    setState((current) => ({ ...current, loading: true, error: null }));

    request<T, M>(path, { signal: controller.signal })
      .then(({ data, meta }) => setState({ data, meta, error: null, loading: false }))
      .catch((error: unknown) => {
        if (controller.signal.aborted) {
          return;
        }

        setState((current) => ({
          ...current,
          loading: false,
          error: error instanceof ApiError ? error : new ApiError("Netzwerkfehler – bitte erneut versuchen.", 0),
        }));
      });

    return () => controller.abort();
  }, [path, version]);

  const reload = useCallback(() => setVersion((value) => value + 1), []);

  return { data: state.data, meta: state.meta, error: state.error, loading: state.loading, reload };
}

/** Debounced copy of a value (search inputs). */
export function useDebounced<T>(value: T, delayMs = 300): T {
  const [debounced, setDebounced] = useState(value);

  useEffect(() => {
    const timer = setTimeout(() => setDebounced(value), delayMs);

    return () => clearTimeout(timer);
  }, [value, delayMs]);

  return debounced;
}
