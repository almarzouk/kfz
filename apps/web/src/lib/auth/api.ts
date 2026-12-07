import { apiFetch, ensureCsrfCookie } from "@/lib/api";
import type {
  AcceptInvitationInput,
  ForgotPasswordInput,
  InvitationPreview,
  LoginInput,
  MePayload,
  ResetPasswordInput,
  SignupInput,
} from "@/lib/auth/types";

export const authKeys = {
  me: ["me"] as const,
};

export type AuthBootstrapPayload =
  | { authenticated: false }
  | ({ authenticated: true } & MePayload);

export async function fetchAuthBootstrap(): Promise<AuthBootstrapPayload> {
  return apiFetch<AuthBootstrapPayload>("/auth/bootstrap", { skipCsrf: true });
}

export async function fetchMe(): Promise<MePayload> {
  return apiFetch<MePayload>("/me", { skipCsrf: true });
}

export async function login(input: LoginInput): Promise<MePayload> {
  await ensureCsrfCookie();

  await apiFetch<{ id: string; email: string; name: string; company: MePayload["company"] }>(
    "/auth/login",
    {
      method: "POST",
      body: JSON.stringify(input),
    },
  );

  return fetchMe();
}

export async function signup(input: SignupInput): Promise<MePayload> {
  await ensureCsrfCookie();

  await apiFetch<{ id: string; email: string; name: string; company: MePayload["company"] }>(
    "/auth/signup",
    {
      method: "POST",
      body: JSON.stringify(input),
    },
  );

  return fetchMe();
}

export async function logout(): Promise<void> {
  await apiFetch<{ message: string }>("/auth/logout", {
    method: "POST",
  });
}

export async function forgotPassword(input: ForgotPasswordInput): Promise<void> {
  await apiFetch<{ message: string }>("/auth/forgot-password", {
    method: "POST",
    body: JSON.stringify(input),
  });
}

export async function resetPassword(input: ResetPasswordInput): Promise<void> {
  await apiFetch<{ message: string }>("/auth/reset-password", {
    method: "POST",
    body: JSON.stringify(input),
  });
}

export async function fetchInvitation(token: string): Promise<InvitationPreview> {
  return apiFetch<InvitationPreview>(`/auth/invitation/${token}`, {
    skipCsrf: true,
  });
}

export async function acceptInvitation(
  token: string,
  input: AcceptInvitationInput,
): Promise<MePayload> {
  await apiFetch<{ id: string; email: string; name: string }>(
    `/auth/invitation/${token}/accept`,
    {
      method: "POST",
      body: JSON.stringify(input),
    },
  );

  return fetchMe();
}
