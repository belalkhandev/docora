import { LaptopMinimalCheck } from "lucide-react";
import { useEffect, useState } from "react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Switch } from "@/components/ui/switch";
import { isLasting, offlineProblem, sendAll, turnOffOffline, turnOnOffline, useOffline, useOfflineKnown } from "@/lib/offline";
import { Notice } from "./notice";

const failed = (error: unknown) => toast.error(error instanceof Error ? error.message : "That did not work. Try again.");

/** Where a person says that this is their own computer. */
export function OfflineCard({ user, isClinic = false }: { user: number; isClinic?: boolean }) {
  const sync = useOffline();
  const isKnown = useOfflineKnown();
  const [isBusy, setBusy] = useState(false);
  const [asks, setAsks] = useState<"on" | "off" | null>(null);
  const [lasting, setLasting] = useState(true);
  const problem = offlineProblem();

  useEffect(() => {
    if (sync.on) void isLasting().then(setLasting);
  }, [sync.on]);

  async function run(work: () => Promise<void>) {
    setBusy(true);
    try {
      await work();
    } catch (error) {
      failed(error);
    } finally {
      setBusy(false);
      setAsks(null);
    }
  }

  const turnOn = () => run(async () => setLasting(await turnOnOffline(user)));

  const turnOff = () =>
    run(async () => {
      await turnOffOffline();
      toast.success("Offline use is off. The data on this computer was deleted.");
    });

  async function change(on: boolean) {
    if (on) return setAsks("on");
    if (sync.waiting > 0) {
      setBusy(true);
      const left = await sendAll().catch(() => sync.waiting);
      setBusy(false);
      if (left > 0) return setAsks("off");
    }
    await turnOff();
  }

  return (
    <section aria-labelledby="offline-title" className="space-y-4">
      <div className="flex items-start gap-4">
        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700">
          <LaptopMinimalCheck className="h-5 w-5" />
        </span>
        <div className="min-w-0 flex-1">
          <h2 id="offline-title" className="text-base font-semibold text-slate-900">
            Work without internet on this computer
          </h2>
          <p className="mt-1 text-sm leading-6 text-slate-600">
            {isClinic
              ? "Keeps the appointments and patient bills of the last 90 days here. Without internet you can book, run the queue and make cash bills with a temporary receipt. All of it is sent when the internet is back."
              : "Keeps your appointments, patients and prescriptions of the last 90 days here. Without internet you can go on working, and your work is sent when the internet is back."}
          </p>
          {sync.on && sync.organization ? <p className="mt-1 text-sm text-slate-600">This computer keeps the work of {sync.organization}.</p> : null}
        </div>
        <Switch checked={sync.on} onChange={(on) => void change(on)} disabled={isBusy || problem !== null || !isKnown} label="Work without internet on this computer" />
      </div>
      {problem ? <Notice tone="warning">{problem}</Notice> : null}
      {sync.on && !lasting ? (
        <Notice tone="warning">
          This browser may delete the data by itself when the disk is nearly full. Do not leave work unsent for long. Adding Docora to your bookmarks or installing it as an app often solves this.
        </Notice>
      ) : null}

      <ConfirmDialog
        open={asks === "on"}
        title={isClinic ? "Is this a computer of your front desk?" : "Is this your own computer?"}
        description={
          <>
            <p>Patient data will be kept in this browser. Docora cannot protect it from someone who can use your account on this computer.</p>
            <p className="mt-3">{isClinic ? "Turn it on only where patients and visitors cannot reach. Everyone signs in with their own account, and signing out deletes the data from here." : "Do not turn this on at a shared computer. Signing out deletes the data from here."}</p>
          </>
        }
        confirmLabel={isClinic ? "It is ours" : "This is my own computer"}
        pending={isBusy}
        onConfirm={() => void turnOn()}
        onCancel={() => setAsks(null)}
      />
      <ConfirmDialog
        open={asks === "off"}
        title="Some work was not sent"
        description={`${sync.waiting === 1 ? "1 change is" : `${sync.waiting} changes are`} only on this computer. Turning offline use off deletes them for good.`}
        confirmLabel="Delete and turn off"
        destructive
        pending={isBusy}
        onConfirm={() => void turnOff()}
        onCancel={() => setAsks(null)}
      />
    </section>
  );
}
