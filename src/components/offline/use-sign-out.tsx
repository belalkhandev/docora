import { useState, type ReactNode } from "react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { leaveOffline, sendAll, useOffline } from "@/lib/offline";

/** Signs out, but not before the work in this browser was sent, unless the person wants that. */
export function useSignOut(signOut: () => Promise<void>): { logout: () => Promise<void>; dialog: ReactNode } {
  const sync = useOffline();
  const [asks, setAsks] = useState(false);
  const [isBusy, setBusy] = useState(false);

  async function leave() {
    setBusy(true);
    try {
      await leaveOffline();
      await signOut();
    } finally {
      setBusy(false);
      setAsks(false);
    }
  }

  async function logout() {
    if (!sync.on) return signOut();
    const left = await sendAll().catch(() => sync.waiting);
    // The sign-in is on the server, so it cannot be ended without internet.
    if (!navigator.onLine) return void toast.error("Connect to the internet to sign out.");
    if (left > 0) return setAsks(true);
    await leave();
  }

  return {
    logout,
    dialog: (
      <ConfirmDialog
        open={asks}
        title="Some work was not sent"
        description={`${sync.waiting === 1 ? "1 change is" : `${sync.waiting} changes are`} only on this computer. Signing out deletes them for good.`}
        confirmLabel="Delete and sign out"
        cancelLabel="Stay signed in"
        destructive
        pending={isBusy}
        onConfirm={() => void leave()}
        onCancel={() => setAsks(false)}
      />
    ),
  };
}
