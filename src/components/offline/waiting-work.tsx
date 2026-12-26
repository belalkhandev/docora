import Link from "next/link";
import { Clock3, RefreshCw } from "lucide-react";
import { useEffect, useState } from "react";
import { toast } from "sonner";
import { Button, buttonStyles } from "@/components/ui/button";
import { discardChange, keepMine, syncNow, takeServers, toldPatient, useOffline, waitingChanges } from "@/lib/offline";
import { cn } from "@/lib/utils";
import type { ChangeRow } from "@/offline/changes";
import { Notice } from "./notice";
import { offlineWords } from "./offline-words";

const title = "text-sm font-semibold text-slate-900";
const row = "rounded-lg border border-slate-200 p-4";

function Copy({ heading, parts }: { heading: string; parts: { label: string; value: string }[] }) {
  return (
    <div className="rounded-lg bg-slate-50 p-3">
      <p className="text-xs font-semibold text-slate-900">{heading}</p>
      <dl className="mt-2 space-y-2 text-sm">
        {parts.map(({ label, value }) => (
          <div key={label}>
            <dt className="text-xs font-medium text-slate-500">{label}</dt>
            <dd className="whitespace-pre-wrap break-words text-slate-900">{value || "Nothing"}</dd>
          </div>
        ))}
      </dl>
    </div>
  );
}

function Problem({ change, onAct, onLeave }: { change: ChangeRow; onAct: (work: () => Promise<unknown>) => void; onLeave: () => void }) {
  const [asks, setAsks] = useState(false);
  const isConflict = change.state === "conflict";

  return (
    <li className={cn(row, "space-y-3")}>
      <div>
        <p className="text-sm font-semibold text-slate-900">{change.title}</p>
        <p className="mt-0.5 text-sm text-rose-700">{isConflict ? "Changed here and on another device. Choose which one to keep." : (change.message ?? "The server did not accept this.")}</p>
      </div>
      {isConflict ? (
        <>
          {change.parts.length > 0 ? (
            <div className="grid gap-3 sm:grid-cols-2">
              <Copy heading="On this computer" parts={change.parts.map((part) => ({ label: part.label, value: part.mine }))} />
              <Copy heading="On the server" parts={change.parts.map((part) => ({ label: part.label, value: part.theirs }))} />
            </div>
          ) : (
            <p className="text-sm text-slate-500">{change.hasServerCopy ? "The two copies look the same. Choose either one." : "It was deleted on the server."}</p>
          )}
          {change.canKeepMine ? null : <p className="text-sm text-amber-700">It was already saved as final on the server, so that one stays.</p>}
          <div className="flex flex-wrap gap-2">
            {change.canKeepMine ? (
              <Button size="sm" onClick={() => onAct(() => keepMine(change.seq))}>
                Keep the one on this computer
              </Button>
            ) : null}
            <Button size="sm" variant="secondary" onClick={() => onAct(() => takeServers(change.seq))}>
              Use the one on the server
            </Button>
          </div>
        </>
      ) : asks ? (
        <div className="flex flex-wrap items-center gap-2">
          <p className="text-sm text-slate-700">{change.type === "patient_bill" ? "Delete this bill? Its money will not be counted in Docora, and it cannot be brought back." : "Delete this change? It cannot be brought back."}</p>
          <Button size="sm" variant="destructive" onClick={() => onAct(() => discardChange(change.seq))}>
            Delete
          </Button>
          <Button size="sm" variant="secondary" onClick={() => setAsks(false)}>
            Keep it
          </Button>
        </div>
      ) : (
        <div className="flex flex-wrap gap-2">
          {change.href ? (
            <Link href={change.href} onClick={onLeave} className={buttonStyles({ size: "sm" })}>
              Correct it
            </Link>
          ) : null}
          {change.canRetry ? (
            <Button size="sm" variant="secondary" onClick={() => onAct(() => keepMine(change.seq))}>
              Try again
            </Button>
          ) : null}
          <Button size="sm" variant="danger" onClick={() => setAsks(true)}>
            Delete
          </Button>
        </div>
      )}
    </li>
  );
}

/** Everything that was not sent yet: what waits, what the server refused and why, and what changed in two places. */
export function WaitingWork({ onLeave }: { onLeave: () => void }) {
  const sync = useOffline();
  const [rows, setRows] = useState<ChangeRow[]>([]);
  const [isBusy, setBusy] = useState(false);
  const { text } = offlineWords(sync);

  useEffect(() => {
    let isOpen = true;
    void waitingChanges().then((found) => isOpen && setRows(found), () => undefined);
    return () => {
      isOpen = false;
    };
  }, [sync.waiting, sync.problems, sync.step, isBusy]);

  async function act(work: () => Promise<unknown>) {
    setBusy(true);
    try {
      await work();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "That did not work. Try again.");
    } finally {
      setBusy(false);
    }
  }

  const problems = rows.filter((change) => change.state !== "waiting");
  const waiting = rows.filter((change) => change.state === "waiting");

  return (
    <section className="space-y-5" aria-label="Work that was not sent">
      <div className="flex items-center justify-between gap-4">
        <div>
          <p className={title}>{text}</p>
          <p className="mt-0.5 text-sm text-slate-500">
            {sync.ready ? "Your work is kept on this computer and sent when there is internet." : "Keep the internet on until this finishes. After that Docora works without it."}
          </p>
        </div>
        <Button variant="secondary" size="sm" disabled={isBusy} onClick={() => void act(syncNow)}>
          <RefreshCw className={cn("h-3.5 w-3.5", isBusy && "animate-spin")} />
          Sync now
        </Button>
      </div>
      {sync.needsConnection && sync.ready ? <Notice tone="problem">Connect to the internet once to continue. This computer was offline too long, or its clock is wrong.</Notice> : null}
      {sync.error ? <Notice tone="problem">{sync.error}</Notice> : null}

      {sync.moved.length > 0 ? (
        <div className="space-y-2">
          <h3 className={title}>Changed serials</h3>
          <p className="text-sm text-slate-500">Somebody else got these serials first. Tell the patients their new one.</p>
          <ul className="space-y-2">
            {sync.moved.map((moved) => (
              <li key={`${moved.phone} ${moved.date} ${moved.to}`} className={cn(row, "flex items-center justify-between gap-4")}>
                <div className="text-sm">
                  <p className="font-semibold text-slate-900">{moved.name}</p>
                  <p className="font-medium text-rose-700">
                    Serial {moved.from} is now {moved.to}
                  </p>
                  <p className="text-slate-500">
                    {moved.date} · {moved.phone}
                  </p>
                </div>
                <Button size="sm" variant="secondary" onClick={() => void act(() => toldPatient(moved))}>
                  I told them
                </Button>
              </li>
            ))}
          </ul>
        </div>
      ) : null}

      {problems.length > 0 ? (
        <div className="space-y-2">
          <h3 className={title}>Needs you</h3>
          <ul className="space-y-2">
            {problems.map((change) => (
              <Problem key={change.seq} change={change} onAct={(work) => void act(work)} onLeave={onLeave} />
            ))}
          </ul>
        </div>
      ) : null}

      {waiting.length > 0 ? (
        <div className="space-y-2">
          <h3 className={title}>Waiting to be sent</h3>
          <ul className="space-y-1.5">
            {waiting.map((change) => (
              <li key={change.seq} className="flex items-center gap-2.5 text-sm text-slate-700">
                <Clock3 className="h-4 w-4 shrink-0 text-slate-400" />
                {change.title}
              </li>
            ))}
          </ul>
        </div>
      ) : null}
    </section>
  );
}
