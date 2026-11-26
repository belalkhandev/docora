import { CalendarClock, CalendarDays, FileText } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { daysSince, formatDay, formatTaka } from "@/lib/billing";
import { cn } from "@/lib/utils";
import type { BillingAccess, BillingFeatureKey, BillingFeaturePhase, BillingPrices } from "@/types/billing";

interface PlanCardsProps {
  access: BillingAccess;
  prices: BillingPrices;
  onRenew: (feature: BillingFeatureKey) => void;
  disabled?: boolean;
}

const plans: { key: BillingFeatureKey; name: string; icon: typeof CalendarDays; safe: string }[] = [
  { key: "appointments", name: "Appointments", icon: CalendarDays, safe: "Your appointments and patients are safe. Renew to take bookings again." },
  { key: "prescriptions", name: "Prescriptions + Appointments", icon: FileText, safe: "Your prescriptions and templates are safe. Renew to write again." },
];

const badge: Record<BillingFeaturePhase, { label: string; tone: "success" | "warning" | "danger" | "neutral" }> = {
  none: { label: "Not subscribed", tone: "neutral" },
  active: { label: "Active", tone: "success" },
  ending: { label: "Ends soon", tone: "warning" },
  grace: { label: "Ended", tone: "warning" },
  locked: { label: "Locked", tone: "danger" },
};

const border: Record<BillingFeaturePhase, string> = {
  none: "border-dashed border-slate-300",
  active: "border-slate-200",
  ending: "border-amber-200",
  grace: "border-amber-300",
  locked: "border-rose-200",
};

export function PlanCards({ access, prices, onRenew, disabled = false }: PlanCardsProps) {
  return (
    <div className="grid gap-5 lg:grid-cols-2">
      {plans.map((plan) => {
        const feature = access.features[plan.key];
        const phase = feature.state;
        const Icon = plan.icon;
        const left = feature.daysLeft ?? 0;
        const share = Math.min(100, Math.max(4, (left / 90) * 100));

        return (
          <section key={plan.key} className={cn("flex flex-col gap-4 rounded-xl border bg-white p-6", border[phase])}>
            <div className="flex items-start justify-between gap-3">
              <div className="flex items-center gap-3.5">
                <span className={cn("flex h-11 w-11 items-center justify-center rounded-lg", phase === "active" || phase === "ending" ? "bg-brand-100 text-brand-800" : "bg-slate-100 text-slate-500")}>
                  <Icon className="h-[22px] w-[22px]" />
                </span>
                <div>
                  <h2 className="text-lg font-bold text-slate-900">{plan.name}</h2>
                  <p className="text-sm text-slate-500">{formatTaka(prices[plan.key])} per month</p>
                </div>
              </div>
              <Badge tone={badge[phase].tone}>{badge[phase].label}</Badge>
            </div>

            {phase === "active" || phase === "ending" ? (
              <div>
                <div className="flex items-baseline justify-between gap-3">
                  <p className="text-3xl font-extrabold tracking-tight text-slate-900">
                    {left} <span className="text-[15px] font-semibold text-slate-500">{left === 1 ? "day left" : "days left"}</span>
                  </p>
                  <p className="text-sm text-slate-500">
                    Until {formatDay(feature.until)}
                    {feature.paidBy ? `, paid by ${feature.paidBy}` : ""}
                  </p>
                </div>
                <div className="mt-2.5 h-2 overflow-hidden rounded-full bg-slate-200">
                  <div className={cn("h-full rounded-full", phase === "ending" ? "bg-amber-600" : "bg-brand-600")} style={{ width: `${share}%` }} />
                </div>
              </div>
            ) : null}

            {phase === "grace" && feature.until && feature.graceEndsOn ? (
              <div>
                <p className="font-semibold text-slate-800">
                  Ended {daysSince(feature.until) === 0 ? "today" : `${daysSince(feature.until)} ${daysSince(feature.until) === 1 ? "day" : "days"} ago`}
                </p>
                <p className="mt-1.5 text-sm leading-6 text-slate-500">You can still use it until {formatDay(feature.graceEndsOn)}. Renew to keep going.</p>
              </div>
            ) : null}

            {phase === "locked" ? (
              <div>
                <p className="font-semibold text-slate-800">Locked since {formatDay(feature.graceEndsOn)}</p>
                <p className="mt-1.5 text-sm leading-6 text-slate-500">{plan.safe}</p>
              </div>
            ) : null}

            {phase === "none" ? <p className="text-sm leading-6 text-slate-500">Add it whenever you need it. Your profile stays live without it.</p> : null}

            {feature.renewable ? (
              <Button
                onClick={() => onRenew(plan.key)}
                disabled={disabled}
                variant={phase === "none" ? "secondary" : "primary"}
                className={cn("mt-auto h-11 text-[15px] font-bold", phase === "none" && "border-2 border-brand-700 text-brand-700")}
              >
                {phase === "none" ? `Add ${plan.name}` : `Renew ${plan.name}`}
              </Button>
            ) : (
              <p className="mt-auto flex h-11 items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-600">
                <CalendarClock className="h-[18px] w-[18px] shrink-0" />
                Renewal opens on {formatDay(feature.opensOn)}
              </p>
            )}
          </section>
        );
      })}
    </div>
  );
}
