import { CalendarClock, Gift, Hourglass } from "lucide-react";
import { useTransition } from "react";
import { startFreeMonth } from "@/actions/billing";
import { Button } from "@/components/ui/button";
import { formatDay } from "@/lib/billing";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import type { BillingTrial } from "@/types/billing";

function Panel({ tone, icon: Icon, title, children }: { tone: "brand" | "success" | "warning"; icon: typeof Gift; title: string; children: React.ReactNode }) {
  return (
    <section
      className={cn(
        "flex flex-col gap-4 rounded-xl border p-6 sm:flex-row sm:items-center",
        tone === "brand" && "border-brand-200 bg-brand-50 text-brand-900",
        tone === "success" && "border-emerald-200 bg-emerald-50 text-emerald-900",
        tone === "warning" && "border-amber-200 bg-amber-50 text-amber-900",
      )}
    >
      <span
        className={cn(
          "flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl text-white",
          tone === "brand" && "bg-brand-700",
          tone === "success" && "bg-emerald-700",
          tone === "warning" && "bg-amber-600",
        )}
      >
        <Icon className="h-7 w-7" />
      </span>
      <div className="min-w-0 flex-1">
        <h2 className="font-display text-xl font-extrabold tracking-tight">{title}</h2>
        <div className="mt-1.5 space-y-1.5 text-[15px] leading-6">{children}</div>
      </div>
    </section>
  );
}

export function StartFreeMonth({ trial }: { trial: BillingTrial }) {
  const [isPending, startTransition] = useTransition();

  function start() {
    startTransition(async () => {
      await toastAction(startFreeMonth(), "Starting your free month…");
    });
  }

  return (
    <section className="flex flex-col gap-5 rounded-xl border-2 border-emerald-300 bg-emerald-50 p-6 sm:flex-row sm:items-center">
      <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-emerald-700 text-white">
        <Gift className="h-7 w-7" />
      </span>
      <div className="min-w-0 flex-1 text-emerald-900">
        <h2 className="font-display text-xl font-extrabold tracking-tight">Start your free month</h2>
        <p className="mt-1.5 text-[15px] leading-6">
          Everything is free for {trial.days} days after your profile is published: your doctor profile, Prescriptions and Appointments. You do not need to pay anything to start.
          After our team reviews your profile, your {trial.days} days begin on the day it goes live.
        </p>
      </div>
      <Button type="button" onClick={start} disabled={isPending} className="h-11 shrink-0 px-7 text-[15px] font-bold">
        Start free month
      </Button>
    </section>
  );
}

export function FreeMonthOfferNote({ trial }: { trial: BillingTrial }) {
  return (
    <p className="mt-3 text-sm font-semibold text-brand-900">
      A free month ({trial.days} days, everything included) is available once your profile is complete.
    </p>
  );
}

export function FreeMonthStatus({ trial }: { trial: BillingTrial }) {
  if (trial.status === "pending") {
    return (
      <Panel tone="brand" icon={Hourglass} title="Your free month is requested">
        <p>Your {trial.days} free days start on the day your profile is published. Our team is reviewing your profile, and the time this takes is not counted.</p>
        <p>You do not need to pay anything. If you prefer, you can still pay below and no free day is lost.</p>
      </Panel>
    );
  }

  if (trial.status === "running") {
    const left = trial.daysLeft ?? 0;

    return (
      <Panel tone="success" icon={CalendarClock} title={`Free month: ${left} ${left === 1 ? "day" : "days"} left`}>
        <p>Your free month ends on {formatDay(trial.endsAt)}. Your profile, Prescriptions and Appointments are all open until then.</p>
        <p>Paying early does not lose free days. Paid months are added after {formatDay(trial.endsAt)}.</p>
      </Panel>
    );
  }

  if (trial.status === "ended") {
    return (
      <Panel tone="warning" icon={CalendarClock} title="Your free month has ended">
        <p>Payment is needed to continue using your profile, Prescriptions and Appointments.</p>
      </Panel>
    );
  }

  return null;
}
