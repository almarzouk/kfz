"use client";

import { Button } from "@werkstattos/ui";
import { useState } from "react";
import { useInviteCustomerToPortal } from "@/lib/portal/hooks";

type CustomerPortalInviteButtonProps = {
  customerId: string;
  email?: string | null;
};

export function CustomerPortalInviteButton({ customerId, email }: CustomerPortalInviteButtonProps) {
  const invite = useInviteCustomerToPortal(customerId);
  const [url, setUrl] = useState<string | null>(null);

  if (!email) {
    return null;
  }

  return (
    <div className="space-y-2">
      <Button
        variant="secondary"
        disabled={invite.isPending}
        onClick={async () => {
          const result = await invite.mutateAsync();
          setUrl(result.url);
        }}
      >
        {invite.isPending ? "Einladung wird gesendet…" : "Portal-Einladung senden"}
      </Button>
      {url ? <p className="text-[13px] text-slate-500">Einladungslink: {url}</p> : null}
      {invite.error ? <p className="text-sm text-red-600">{invite.error.message}</p> : null}
    </div>
  );
}
