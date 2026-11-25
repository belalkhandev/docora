import { Head, Link, router } from "@inertiajs/react";
import { ChevronLeft, ChevronRight, Send, ShoppingCart, Wallet } from "lucide-react";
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

        <div className="grid gap-5 lg:grid-cols-[22rem_1fr] lg:items-start">
          <Card>
            <CardBody className="space-y-4">
              <div className="flex items-center gap-3">
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                  <Wallet className="h-5 w-5" />
                </span>
                <div>
                  <p className="text-sm text-slate-500">SMS balance</p>
                  <p className="font-display text-2xl font-bold tabular-nums text-slate-900">{formatTaka(account.balance)}</p>
                </div>
              </div>
              <dl className="space-y-2 border-t border-slate-100 pt-4 text-sm">
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">Sender type</dt>
                  <dd className="font-medium text-slate-900">{smsTypeLabel[account.type]}</dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">Price per SMS part</dt>
                  <dd className="font-medium tabular-nums text-slate-900">{formatTaka(rate)}</dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">Enough for about</dt>
                  <dd className="font-medium tabular-nums text-slate-900">
                    {rate > 0 ? Math.floor(account.balance / rate).toLocaleString("en") : "∞"} parts
                  </dd>
                </div>
              </dl>
              <div className="flex flex-wrap gap-2">
                <Link href={routes.dashboardSmsBuy} className={buttonStyles({ className: "flex-1" })}>
                  <ShoppingCart className="h-4 w-4" />
                  Buy SMS
                </Link>
                <Link href={routes.dashboardSmsSend} className={buttonStyles({ variant: "secondary", className: "flex-1" })}>
                  <Send className="h-4 w-4" />
                  Send SMS
                </Link>
              </div>
              <p className="text-xs text-slate-500">
                You pay only for the SMS you send. A long or Bangla message can use more than one part.{" "}
                <Link href={routes.dashboardSmsSettings} className="font-medium text-brand-700 hover:underline">
                  SMS settings
                </Link>
              </p>
            </CardBody>
          </Card>

          <Card>
            <CardHeader title="SMS cost" description={rangeLabel(stats, period.mode)} />
            <CardBody className="space-y-5">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div role="group" aria-label="Period" className="inline-flex rounded-md border border-slate-200 p-0.5">
                  {MODES.map((mode) => (
                    <button
                      key={mode.value}
                      type="button"
                      aria-pressed={period.mode === mode.value}
                      onClick={() => visit(mode.value === "custom" ? { mode: "custom", from, to } : { mode: mode.value })}
                      className={cn(
                        "rounded px-3 py-1.5 text-xs font-medium transition-colors",
                        period.mode === mode.value ? "bg-brand-600 text-white" : "text-slate-600 hover:bg-slate-100",
                      )}
                    >
                      {mode.label}
                    </button>
                  ))}
                </div>
                {period.mode === "custom" ? (
                  <div className="flex flex-wrap items-center gap-2">
                    <DatePicker value={from} onChange={(value) => setFrom(value ?? stats.from)} disableFuture className="w-40" />
                    <span className="text-xs text-slate-500">to</span>
                    <DatePicker value={to} onChange={(value) => setTo(value ?? stats.to)} disableFuture className="w-40" />
                    <Button size="sm" onClick={() => visit({ mode: "custom", from, to })}>
                      Apply
                    </Button>
                  </div>
                ) : (
                  <div className="flex gap-1">
                    <Button
                      variant="secondary"
                      size="icon"
                      aria-label="Previous period"
                      onClick={() => period.previous && visit({ mode: period.mode, date: period.previous })}
                    >
                      <ChevronLeft className="h-4 w-4" />
                    </Button>
                    <Button
                      variant="secondary"
                      size="icon"
                      aria-label="Next period"
                      onClick={() => period.next && visit({ mode: period.mode, date: period.next })}
                    >
                      <ChevronRight className="h-4 w-4" />
                    </Button>
                  </div>
                )}
              </div>

              <dl className="grid grid-cols-3 gap-3">
                {[
                  { label: "Cost", value: formatTaka(stats.cost) },
                  { label: "SMS sent", value: stats.messages.toLocaleString("en") },
                  { label: "SMS parts", value: stats.segments.toLocaleString("en") },
                ].map((tile) => (
                  <div key={tile.label} className="rounded-md bg-slate-50 px-4 py-3">
                    <dt className="text-xs text-slate-500">{tile.label}</dt>
                    <dd className="mt-0.5 font-display text-xl font-bold tabular-nums text-slate-900">{tile.value}</dd>
                  </div>
                ))}
              </dl>

              {stats.buckets.length > 1 ? (
                peak > 0 ? (
                  <div>
                    <div className={cn("flex h-40 items-end", dense ? "gap-px" : "gap-2")} aria-hidden="true">
                      {stats.buckets.map((bucket) => (
                        <div
                          key={bucket.date}
                          title={`${long(bucket.date)}: ${formatTaka(bucket.cost)}, ${bucket.messages} SMS`}
                          className="flex h-full flex-1 items-end"
                        >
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
                )
              ) : null}
            </CardBody>
          </Card>
        </div>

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
