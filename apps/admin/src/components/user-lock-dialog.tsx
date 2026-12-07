"use client";

import { ConfirmDialog } from "@/components/confirm-dialog";
import { request } from "@/lib/api";
import type { AdminUser } from "@/lib/types";

/** Confirmation for locking/unlocking a workshop user (audited server-side). */
export function UserLockDialog({
  user,
  onClose,
  onDone,
}: {
  user: AdminUser | null;
  onClose: () => void;
  onDone: () => void;
}) {
  const locking = user ? !user.is_locked : true;

  return (
    <ConfirmDialog
      open={user !== null}
      title={locking ? "Nutzer sperren?" : "Nutzer entsperren?"}
      description={user ? `${user.name} · ${user.email}` : undefined}
      confirmLabel={locking ? "Sperren" : "Entsperren"}
      tone={locking ? "destructive" : "default"}
      onClose={onClose}
      onConfirm={async () => {
        if (!user) return;
        await request(`/admin/users/${user.id}/${locking ? "lock" : "unlock"}`, { method: "POST" });
        onDone();
      }}
    >
      {locking ? (
        <p>
          Der Nutzer kann sich nicht mehr anmelden; laufende Sitzungen werden bei der nächsten Anfrage beendet. Die
          Aktion wird im Audit-Log protokolliert.
        </p>
      ) : (
        <p>Der Nutzer kann sich wieder anmelden. Die Aktion wird im Audit-Log protokolliert.</p>
      )}
    </ConfirmDialog>
  );
}
