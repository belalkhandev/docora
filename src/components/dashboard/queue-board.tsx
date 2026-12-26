import { Link, router } from "@inertiajs/react";
import { useEffect, useTransition } from "react";
import { toast } from "sonner";
import { ArrowLeft, BellRing, CheckCheck, ClipboardList, Copy, ExternalLink, Megaphone, RefreshCw, StepForward, Tv } from "lucide-react";
import { updateAppointmentStatus } from "@/actions/appointments";
import { callNext, callPatient, recallCurrent, rotateQueueLink, rotateScreenLink } from "@/actions/queue";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardHeader } from "@/components/ui/card";
import { Select } from "@/components/ui/field";
import { toastAction } from "@/lib/toast";
import { cn, formatTime } from "@/lib/utils";
import type { ActionResult } from "@/types/api";
import { visitTypeLabel, type VisitType } from "@/types/appointment";

interface QueueState {
  now: number | string | null;
  next: number[];
  next_reports: string[];
  waiting: number;
  served: number;
  called_at: string | null;
}

interface QueueRow {
  id: number;
  serial: number | string;
  /** Given without internet, so the server may still change it. */
  serial_temporary?: boolean;
  visit_type: VisitType;
  patient_name: string;
  status: "confirmed" | "completed";
  expected_time: string | null;
  called_at: string | null;
}

export interface QueueProps {
  chambers: { id: number; name: string; display_url: string }[];
  screenUrl?: string;
  chamberId: number | null;
  state: QueueState | null;
  today: QueueRow[];
  date: string;
}

const REFRESH_MS = 15000;

function clock(value: string) {
  return new Date(value).toLocaleTimeString([], { hour: "numeric", minute: "2-digit" });
}

function ScreenCard({ title, description, url, disabled, onRotate }: { title: string; description: string; url: string; disabled: boolean; onRotate: () => void }) {
  function copyLink() {
    navigator.clipboard.writeText(url).then(
      () => toast.success("Screen link copied."),
      () => toast.error("Could not copy the link."),
    );
  }

  return (
    <Card className="p-4">
      <div className="flex items-start gap-3">
        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
          <Tv className="h-5 w-5" />
        </span>
        <div className="min-w-0">
          <p className="text-sm font-semibold text-slate-900">{title}</p>
          <p className="mt-0.5 text-xs text-slate-500">{description}</p>
        </div>
      </div>
      <div className="mt-3 flex flex-wrap gap-2">
        <a href={url} target="_blank" rel="noreferrer" className={buttonStyles({ size: "sm" })}>
          <ExternalLink className="h-3.5 w-3.5" />
          Open screen
        </a>
        <Button size="sm" variant="secondary" onClick={copyLink}>
          <Copy className="h-3.5 w-3.5" />
          Copy link
        </Button>
        <Button size="sm" variant="ghost" disabled={disabled} onClick={onRotate}>
          <RefreshCw className="h-3.5 w-3.5" />
          New link
        </Button>
      </div>
    </Card>
  );
}

export function QueueBoard({ chambers, screenUrl, chamberId, state, today, date, basePath }: QueueProps & { basePath: string }) {
  const queuePath = `${basePath}/queue`;
  const [isPending, startTransition] = useTransition();
  const chamber = chambers.find((item) => item.id === chamberId) ?? null;
  const current = state?.now == null ? null : (today.find((row) => row.serial === state.now) ?? null);
  const day = new Date(`${date}T00:00:00`).toLocaleDateString([], { weekday: "long", day: "numeric", month: "long" });

  useEffect(() => {
    const timer = window.setInterval(() => {
      if (document.visibilityState === "visible") router.reload({ only: ["state", "today"] });
    }, REFRESH_MS);
    return () => window.clearInterval(timer);
  }, []);

  function act(action: Promise<ActionResult>, loading: string) {
    startTransition(async () => {
      const result = await toastAction(action, loading);
      if (result.ok) router.reload({ only: ["state", "today", "chambers", "screenUrl"] });
    });
  }

  function rotate(action: () => Promise<ActionResult>) {
    if (window.confirm("Make a new screen link? Screens using the old link stop updating until you open the new one.")) act(action(), "Making a new link…");
  }

  return (
    <>
      <PageHeader
        title="Live queue"
        crumbs={["Appointments", "Live queue"]}
        actions={
          <Link href={basePath} className={buttonStyles({ variant: "secondary", size: "sm" })}>
            <ArrowLeft className="h-3.5 w-3.5" />
            Appointments
          </Link>
        }
      />

      {chamber === null || state === null ? (
        <Card className="p-8 text-center">
          <p className="text-sm font-medium text-slate-800">No chamber to run a queue for.</p>
          <p className="mt-1 text-sm text-slate-500">Add or switch on a chamber first.</p>
        </Card>
      ) : (
        <div className="space-y-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p className="text-sm font-semibold text-slate-900">{day}</p>
              <p className="text-xs text-slate-500">Updates on its own every 15 seconds.</p>
            </div>
            {chambers.length > 1 ? (
              <Select
                aria-label="Chamber"
                value={chamber.id}
                onChange={(event) => router.get(queuePath, { chamber: event.target.value }, { preserveScroll: true })}
                className="w-64"
              >
                {chambers.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.name}
                  </option>
                ))}
              </Select>
            ) : (
              <p className="text-sm font-medium text-slate-700">{chamber.name}</p>
            )}
          </div>

          <div className="grid gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
            <Card className="flex flex-col items-center justify-center gap-5 p-6 text-center sm:p-8">
              <p className="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">Now serving</p>
              <p className={cn("font-display font-bold leading-none tracking-tight tabular-nums", state.now == null ? "text-5xl text-slate-300" : "text-8xl text-brand-700")}>
                {state.now == null ? "Not started" : state.now}
              </p>
              <p className="min-h-5 text-sm text-slate-600">
                {current ? (
                  <>
                    <span className="font-medium text-slate-900">{current.patient_name}</span>
                    {state.called_at ? <span className="text-slate-500"> · called at {clock(state.called_at)}</span> : null}
                  </>
                ) : null}
              </p>
              <div className="flex w-full flex-col flex-wrap justify-center gap-2 sm:w-auto sm:flex-row">
                <Button
                  className="h-12 px-6 text-base"
                  disabled={isPending || state.next.length === 0}
                  onClick={() => act(callNext(queuePath, chamber.id, "regular"), "Calling the next patient…")}
                >
                  <StepForward className="h-5 w-5" />
                  {state.next.length > 0 ? `Call next · ${state.next[0]}` : state.waiting > 0 ? "No regular patients left" : "No one waiting"}
                </Button>
                {state.next_reports.length > 0 ? (
                  <Button variant="secondary" className="h-12 px-6 text-base" disabled={isPending} onClick={() => act(callNext(queuePath, chamber.id, "report"), "Calling the next report…")}>
                    <ClipboardList className="h-5 w-5" />
                    Call report · {state.next_reports[0]}
                  </Button>
                ) : null}
                <Button variant="secondary" className="h-12" disabled={isPending || state.now == null} onClick={() => act(recallCurrent(queuePath, chamber.id), "Calling again…")}>
                  <Megaphone className="h-4 w-4" />
                  Call again
                </Button>
                {current && current.status === "confirmed" ? (
                  <Button
                    variant="secondary"
                    className="h-12"
                    disabled={isPending}
                    onClick={() => act(updateAppointmentStatus(current.id, "completed", basePath), "Marking as done…")}
                  >
                    <CheckCheck className="h-4 w-4" />
                    Mark done
                  </Button>
                ) : null}
              </div>
            </Card>

            <div className="grid gap-5">
              <div className="grid grid-cols-2 gap-3">
                <Card className="p-4">
                  <p className="text-2xl font-semibold tabular-nums text-slate-900">{state.waiting}</p>
                  <p className="text-xs text-slate-500">Waiting</p>
                </Card>
                <Card className="p-4">
                  <p className="text-2xl font-semibold tabular-nums text-slate-900">{state.served}</p>
                  <p className="text-xs text-slate-500">Called so far</p>
                </Card>
              </div>
              <ScreenCard
                title={screenUrl ? "Screen for this doctor" : "Waiting room screen"}
                description="Open this link on a TV or tablet in the chamber. It shows serial numbers only, never patient names."
                url={chamber.display_url}
                disabled={isPending}
                onRotate={() => rotate(() => rotateQueueLink(queuePath, chamber.id))}
              />
              {screenUrl ? (
                <ScreenCard
                  title="Screen for all doctors"
                  description="One TV for the shared waiting room, with every doctor who has a serial today."
                  url={screenUrl}
                  disabled={isPending}
                  onRotate={() => rotate(() => rotateScreenLink(queuePath))}
                />
              ) : null}
            </div>
          </div>

          <Card>
            <CardHeader title="Today's serials" description="Regular patients in serial order, then follow-ups and reports (R-1, R-2…). Call anyone out of turn." />
            {today.length === 0 ? (
              <p className="px-5 pb-6 text-sm text-slate-500">No confirmed appointments today.</p>
            ) : (
              <ul className="divide-y divide-slate-100">
                {today.map((row) => {
                  const isNow = row.serial === state.now;
                  return (
                    <li key={row.id} className={cn("flex items-center gap-4 px-5 py-3", isNow && "bg-brand-50/60")}>
                      <span className={cn("flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-sm font-semibold tabular-nums", isNow ? "bg-brand-600 text-white" : "bg-slate-100 text-slate-700")}>
                        {row.serial}
                      </span>
                      <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-slate-900">{row.patient_name}</p>
                        <p className="text-xs text-slate-500">
                          {row.expected_time ? `Expected ${formatTime(row.expected_time)}` : visitTypeLabel[row.visit_type]}
                          {row.called_at ? ` · called ${clock(row.called_at)}` : ""}
                          {row.serial_temporary ? <span className="font-medium text-amber-700"> · temporary serial</span> : null}
                        </p>
                      </div>
                      {row.status === "completed" ? (
                        <Badge tone="success">Done</Badge>
                      ) : isNow ? (
                        <Badge tone="brand">Now</Badge>
                      ) : row.called_at ? (
                        <Badge tone="warning">Called</Badge>
                      ) : (
                        <Badge>Waiting</Badge>
                      )}
                      {isNow || row.status === "completed" ? (
                        <span className="w-16" aria-hidden />
                      ) : (
                        <Button
                          size="sm"
                          variant="secondary"
                          className="w-16"
                          disabled={isPending}
                          onClick={() => act(callPatient(queuePath, chamber.id, row.id), `Calling serial ${row.serial}…`)}
                          aria-label={`Call serial ${row.serial}, ${row.patient_name}`}
                        >
                          <BellRing className="h-3.5 w-3.5" />
                          Call
                        </Button>
                      )}
                    </li>
                  );
                })}
              </ul>
            )}
          </Card>
        </div>
      )}
    </>
  );
}
