import type { MeBilling, MeUsage } from "@/lib/platform-billing/types";

export interface MeUser {
  id: string;
  name: string;
  email: string;
  locale: string;
  /** Read-only showcase account: every write is rejected by the API. */
  is_demo?: boolean;
}

export interface MeCompany {
  id: string;
  name: string;
  slug: string;
  billing_status: string;
  trial_ends_at?: string | null;
}

export interface MeLimits {
  users: number;
  automation_sends: number;
  ai_actions: number;
  locations: number;
  storage_gb: number;
}

export interface MeOnboardingStep {
  key: string;
  label: string;
  completed: boolean;
  completed_at: string | null;
}

export interface MeOnboarding {
  required: boolean;
  completed: boolean;
  progress_percent: number;
  steps: MeOnboardingStep[];
}

export interface MePayload {
  user: MeUser;
  company: MeCompany;
  permissions: string[];
  features: Record<string, boolean>;
  limits: MeLimits;
  usage?: MeUsage;
  billing?: MeBilling;
  onboarding: MeOnboarding;
  running_timer: null | {
    id: string;
    started_at: string;
    work_order_id?: string | null;
    work_order_number?: string | null;
  };
}

export interface SignupInput {
  company_name: string;
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
}

export interface LoginInput {
  email: string;
  password: string;
  totp_code?: string;
  remember?: boolean;
}

export interface ForgotPasswordInput {
  email: string;
}

export interface ResetPasswordInput {
  email: string;
  token: string;
  password: string;
  password_confirmation: string;
}

export interface AcceptInvitationInput {
  name?: string;
  password: string;
  password_confirmation: string;
}

export interface InvitationPreview {
  email: string;
  name: string;
  company: { name: string };
  expires_at: string;
}
