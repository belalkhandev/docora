import { usePage } from "@inertiajs/react";
import { CircleAlert, CircleCheck, CloudOff, LoaderCircle } from "lucide-react";
import { useEffect, useState } from "react";
import { Modal } from "@/components/ui/modal";
import { startOffline, useOffline } from "@/lib/offline";
import { cn } from "@/lib/utils";
import { OfflineCard } from "./offline-card";
import { offlineWords, type Look } from "./offline-words";
import { WaitingWork } from "./waiting-work";

const looks: Record<Look, { tone: string; icon: typeof CloudOff }> = {
  good: { tone: "bg-emerald-50 text-emerald-700 hover:bg-emerald-100", icon: CircleCheck },
  busy: { tone: "bg-brand-50 text-brand-700 hover:bg-brand-100", icon: LoaderCircle },
  offline: { tone: "bg-amber-50 text-amber-700 hover:bg-amber-100", icon: CloudOff },
  problem: { tone: "bg-rose-50 text-rose-700 hover:bg-rose-100", icon: CircleAlert },
};

interface Auth {
  auth: { user: { id: number } | null };
  impersonating: unknown;
}

/** On top of every page of a browser where offline use is on. Opens the list of what was not sent yet. */
export function OfflineLine({ open, onOpenChange, isClinic = false }: { open: boolean; onOpenChange: (open: boolean) => void; isClinic?: boolean }) {
  const { auth, impersonating } = usePage<Auth & Record<string, unknown>>().props;
  const sync = useOffline();
  const user = impersonating ? null : (auth?.user?.id ?? null);
  const [close] = useState(() => () => onOpenChange(false));

  useEffect(() => {
    if (user !== null) void startOffline(user, isClinic).catch((error) => console.error(error));
  }, [user, isClinic]);

  if (user === null) return null;
  const { text, look } = offlineWords(sync);
  const { tone, icon: Icon } = looks[look];

  return (
    <>
      {sync.on ? (
        <button
          type="button"
          onClick={() => onOpenChange(true)}
          title={text}
          className={cn("flex h-9 items-center gap-1.5 rounded-full px-3 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600", tone)}
        >
          <Icon className={cn("h-4 w-4 shrink-0", look === "busy" && "animate-spin")} />
          <span role="status" className="sr-only sm:not-sr-only">
            {text}
          </span>
          {sync.waiting > 0 ? (
            <span aria-hidden className="sm:hidden">
              {sync.waiting}
            </span>
          ) : null}
        </button>
      ) : null}
      <Modal open={open} onClose={close} title="Offline use" className="max-w-xl">
        <div className="max-h-[70vh] space-y-6 overflow-y-auto px-6 py-5 sm:px-8">
          {sync.on ? <WaitingWork onLeave={close} /> : null}
          <OfflineCard user={user} isClinic={isClinic} />
        </div>
      </Modal>
    </>
  );
}
