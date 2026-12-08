"use client";

import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from "react";
import { onUnauthorized, request } from "./api";
import type { Admin } from "./types";

type AuthState =
  | { status: "loading"; admin: null }
  | { status: "authenticated"; admin: Admin }
  | { status: "guest"; admin: null };

type AuthContextValue = AuthState & {
  login: (email: string, password: string) => Promise<Admin>;
  demoLogin: () => Promise<Admin>;
  logout: () => Promise<void>;
};

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<AuthState>({ status: "loading", admin: null });

  useEffect(() => {
    let cancelled = false;

    request<Admin>("/admin/auth/me")
      .then(({ data }) => {
        if (!cancelled) setState({ status: "authenticated", admin: data });
      })
      .catch(() => {
        if (!cancelled) setState({ status: "guest", admin: null });
      });

    const unsubscribe = onUnauthorized(() => setState({ status: "guest", admin: null }));

    return () => {
      cancelled = true;
      unsubscribe();
    };
  }, []);

  const login = useCallback(async (email: string, password: string) => {
    const { data } = await request<Admin>("/admin/auth/login", { method: "POST", body: { email, password } });
    setState({ status: "authenticated", admin: data });

    return data;
  }, []);

  const demoLogin = useCallback(async () => {
    const { data } = await request<Admin>("/admin/auth/demo-login", { method: "POST", body: {} });
    setState({ status: "authenticated", admin: data });

    return data;
  }, []);

  const logout = useCallback(async () => {
    try {
      await request("/admin/auth/logout", { method: "POST" });
    } finally {
      setState({ status: "guest", admin: null });
    }
  }, []);

  const value = useMemo<AuthContextValue>(() => ({ ...state, login, demoLogin, logout }), [state, login, demoLogin, logout]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext);

  if (!context) {
    throw new Error("useAuth must be used inside <AuthProvider>");
  }

  return context;
}
