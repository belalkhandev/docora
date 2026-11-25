import { Head, Link, router } from "@inertiajs/react";
import { ChevronLeft, ChevronRight, Coins, Send, ShoppingCart, Wallet } from "lucide-react";
import { useState } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { SmsMenu } from "@/components/sms/sms-menu";
import { LowBalanceNotice, SmsLogList } from "@/components/sms/sms-parts";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { DatePicker } from "@/components/ui/date-picker";
import { routes } from "@/config/site";
import { formatTaka, smsTypeLabel } from "@/lib/sms";
import { cn, formatDay } from "@/lib/utils";
import type { SmsAccount, SmsLogRow, SmsStats } from "@/types/sms";

type Mode = "day" | "week" | "month" | "custom";

interface Props {
  account: SmsAccount;
  recent: SmsLogRow[];
  stats: SmsStats;
  period: { mode: Mode; previous: string | null; next: string | null };
}

const MODES: { value: Mode; label: string }[] = [
  { value: "day", label: "Daily" },
  { value: "week", label: "Weekly" },
  { value: "month", label: "Monthly" },
  { value: "custom", label: "Custom" },
];

const long = (date: string) => formatDay(date, { day: "numeric", month: "short", year: "numeric" });

function rangeLabel(stats: SmsStats, mode: Mode) {
  if (mode === "day") return formatDay(stats.from, { weekday: "long", day: "numeric", month: "long", year: "numeric" });
  if (mode === "month") return formatDay(stats.from, { month: "long", year: "numeric" });
  return `${long(stats.from)} to ${long(stats.to)}`;
}

export default function SmsOverview({ account, recent, stats, period }: Props) {
  const [from, setFrom] = useState(stats.from);
  const [to, setTo] = useState(stats.to);
  const visit = (query: Record<string, string>) =>
    router.get(routes.dashboardSms, query, { preserveScroll: true, preserveState: true, replace: true });
  const peak = Math.max(...stats.buckets.map((bucket) => bucket.cost), 0);
  const rate = account.rates[account.type];
  const dense = stats.buckets.length > 14;

  return (
    <>
      <Head title="SMS · Dashboard" />
      <PageHeader title="SMS" actions={<SmsMenu />} />
      <div className="space-y-5">
        <LowBalanceNotice account={account} />

        <div className="grid gap-5 md:grid-cols-2">
          <section className="flex flex-col rounded-xl bg-gradient-to-br from-brand-700 to-brand-900 p-6 text-white shadow-sm">
            <div className="flex items-center gap-2 text-sm font-medium text-brand-100">
              <Wallet className="h-4 w-4" />
              SMS balance
            </div>
            <p className="mt-3 font-display text-4xl font-bold tabular-nums">{formatTaka(account.balance)}</p>
            <p className="mt-1 text-sm text-brand-100">
              Enough for about {rate > 0 ? Math.floor(account.balance / rate).toLocaleString("en") : "∞"} SMS parts
            </p>
            <div className="mt-5 flex flex-wrap gap-2 text-xs">
              <span className="rounded-full bg-white/15 px-3 py-1 font-medium">{smsTypeLabel[account.type]}</span>
              <span className="rounded-full bg-white/15 px-3 py-1 font-medium tabular-nums">{formatTaka(rate)} per part</span>
            </div>
            <div className="mt-auto flex flex-wrap gap-2 pt-6">
              <Link href={routes.dashboardSmsBuy} className="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-brand-800 transition-colors hover:bg-brand-50">
                <ShoppingCart className="h-4 w-4" />
                Buy SMS
              </Link>
              <Link href={routes.dashboardSmsSend} className="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-lg border border-white/40 px-4 text-sm font-semibold text-white transition-colors hover:bg-white/10">
                <Send className="h-4 w-4" />
                Send SMS
              </Link>
            </div>
          </section>

          <section className="flex flex-col rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div className="flex items-center gap-2 text-sm font-medium text-slate-500">
                <Coins className="h-4 w-4" />
                SMS cost
              </div>
              <div role="group" aria-label="Period" className="inline-flex rounded-md border border-slate-200 p-0.5">
                {MODES.map((mode) => (
                  <button
                    key={mode.value}
                    type="button"
                    aria-pressed={period.mode === mode.value}
                    onClick={() => visit(mode.value === "custom" ? { mode: "custom", from, to } : { mode: mode.value })}
                    className={cn(
                      "rounded px-2.5 py-1 text-xs font-medium transition-colors",
                      period.mode === mode.value ? "bg-brand-600 text-white" : "text-slate-600 hover:bg-slate-100",
                    )}
                  >
                    {mode.label}
                  </button>
                ))}
              </div>
            </div>
            <p className="mt-3 font-display text-4xl font-bold tabular-nums text-slate-900">{formatTaka(stats.cost)}</p>
            <div className="mt-1 flex items-center gap-1 text-sm text-slate-500">
              {period.mode !== "custom" ? (
                <Button variant="ghost" size="icon" aria-label="Previous period" onClick={() => period.previous && visit({ mode: period.mode, date: period.previous })}>
                  <ChevronLeft className="h-4 w-4" />
                </Button>
              ) : null}
              <span>{rangeLabel(stats, period.mode)}</span>
              {period.mode !== "custom" ? (
                <Button variant="ghost" size="icon" aria-label="Next period" onClick={() => period.next && visit({ mode: period.mode, date: period.next })}>
                  <ChevronRight className="h-4 w-4" />
                </Button>
              ) : null}
            </div>
            {period.mode === "custom" ? (
              <div className="mt-3 flex flex-wrap items-center gap-2">
                <DatePicker value={from} onChange={(value) => setFrom(value ?? stats.from)} disableFuture className="w-40" />
                <span className="text-xs text-slate-500">to</span>
                <DatePicker value={to} onChange={(value) => setTo(value ?? stats.to)} disableFuture className="w-40" />
                <Button size="sm" onClick={() => visit({ mode: "custom", from, to })}>
                  Apply
                </Button>
              </div>
            ) : null}
            <dl className="mt-auto grid grid-cols-2 gap-3 pt-6">
              {[
                { label: "SMS sent", value: stats.messages.toLocaleString("en") },
                { label: "SMS parts", value: stats.segments.toLocaleString("en") },
              ].map((tile) => (
                <div key={tile.label} className="rounded-lg bg-slate-50 px-4 py-3">
                  <dt className="text-xs text-slate-500">{tile.label}</dt>
                  <dd className="mt-0.5 font-display text-xl font-bold tabular-nums text-slate-900">{tile.value}</dd>
                </div>
              ))}
            </dl>
          </section>
        </div>

        {stats.buckets.length > 1 ? (
          <Card>
            <CardHeader title="Cost over time" description="SMS cost for each day in this period." />
            <CardBody>
              {peak > 0 ? (
                <div>
                  <div className={cn("flex h-40 items-end", dense ? "gap-px" : "gap-2")} aria-hidden="true">
                    {stats.buckets.map((bucket) => (
                      <div key={bucket.date} title={`${long(bucket.date)}: ${formatTaka(bucket.cost)}, ${bucket.messages} SMS`} className="flex h-full flex-1 items-end">
                        <div
                          className={cn("w-full rounded-t bg-brand-500", bucket.cost === 0 && "bg-slate-200")}
                          style={{ height: bucket.cost === 0 ? "2px" : `${Math.max(4, (bucket.cost / peak) * 100)}%` }}
                        />
                      </div>
                    ))}
                  </div>
                  <div className="mt-1.5 flex justify-between text-[11px] text-slate-500">
                    <span>{formatDay(stats.from, { day: "numeric", month: "short" })}</span>
                    <span>Highest day {formatTaka(peak)}</span>
                    <span>{formatDay(stats.to, { day: "numeric", month: "short" })}</span>
                  </div>
                  <table className="sr-only">
                    <caption>SMS cost per day</caption>
                    <thead>
                      <tr>
                        <th>Date</th>
                        <th>Cost</th>
                        <th>SMS</th>
                      </tr>
                    </thead>
                    <tbody>
                      {stats.buckets.map((bucket) => (
                        <tr key={bucket.date}>
                          <td>{long(bucket.date)}</td>
                          <td>{formatTaka(bucket.cost)}</td>
                          <td>{bucket.messages}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ) : (
                <p className="rounded-md bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">No SMS was sent in this period.</p>
              )}
            </CardBody>
          </Card>
        ) : null}

        <p className="text-xs text-slate-500">
          You pay only for the SMS you send. A long or Bangla message can use more than one part.{" "}
          <Link href={routes.dashboardSmsSettings} className="font-medium text-brand-700 hover:underline">
            SMS settings
          </Link>
        </p>

        <Card>
          <CardHeader
            title="Recently sent"
            description="The latest SMS sent from your account."
            action={
              <Link href={routes.dashboardSmsLogs} className={buttonStyles({ variant: "secondary", size: "sm" })}>
                View all
              </Link>
            }
          />
          <SmsLogList logs={recent} empty="No SMS has been sent yet." />
        </Card>
      </div>
    </>
  );
}
