import { Link } from "@inertiajs/react";
import { TriangleAlert } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { buttonStyles } from "@/components/ui/button";
import { formatSmsTime, formatTaka, isUnicodeSms, smsCost, smsKindLabel, smsLength, smsSegments } from "@/lib/sms";
import { useSmsPanel } from "@/lib/sms-paths";
import { cn } from "@/lib/utils";
import type { SmsAccount, SmsLogRow, SmsStatus } from "@/types/sms";

const statusTone: Record<SmsStatus, "neutral" | "success" | "danger" | "warning"> = {
  queued: "neutral",
  sent: "success",
  failed: "danger",
  blocked: "warning",
};

const statusLabel: Record<SmsStatus, string> = {
  queued: "Queued",
  sent: "Sent",
  failed: "Failed",
  blocked: "Not sent: low balance",
};

export function SmsStatusBadge({ status }: { status: SmsStatus }) {
  return <Badge tone={statusTone[status] ?? "neutral"}>{statusLabel[status] ?? status}</Badge>;
}

export function SmsMeter({ body, rate, recipients = 1 }: { body: string; rate: number; recipients?: number }) {
  const segments = smsSegments(body);
  const cost = Math.round(smsCost(body, rate) * recipients * 100) / 100;

  return (
    <p className="text-xs text-slate-500">
      {smsLength(body)} characters · {segments} SMS {segments === 1 ? "part" : "parts"}
      {isUnicodeSms(body) ? " · Bangla or special characters (70 per part)" : ""} ·{" "}
      <span className="font-semibold text-slate-700">{formatTaka(cost)}</span>
      {recipients > 1 ? ` for ${recipients} patients` : " each"}
    </p>
  );
}

export function LowBalanceNotice({ account }: { account: SmsAccount }) {
  const { paths } = useSmsPanel();

  if (!account.enabled) {
    return (
      <div role="alert" className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3">
        <p className="flex items-start gap-2 text-sm text-amber-800">
          <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" />
          <span>SMS sending is switched off. Patients get no SMS until you switch it on.</span>
        </p>
        <Link href={paths.settings} className={buttonStyles({ size: "sm" })}>
          SMS settings
        </Link>
      </div>
    );
  }

  if (!account.low) return null;

  const empty = account.balance < account.rates[account.type];

  return (
    <div role="alert" className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3">
      <p className="flex items-start gap-2 text-sm text-amber-800">
        <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" />
        <span>
          {empty
            ? "Your SMS balance is empty. Patients are not getting SMS until you buy credit. Emails still go out."
            : "Your SMS balance is running low. Buy credit so patients keep getting SMS."}
        </span>
      </p>
      <Link href={paths.buy} className={buttonStyles({ size: "sm" })}>
        Buy SMS
      </Link>
    </div>
  );
}

/** Shared by the header and every row, so the columns line up. Narrow places stack each SMS instead. */
const logColumns = "@4xl:grid-cols-[7.5rem_8rem_minmax(0,1fr)_8rem_5.5rem_7rem] @4xl:gap-x-4";

export function SmsLogList({ logs, empty }: { logs: SmsLogRow[]; empty: string }) {
  if (logs.length === 0) return <p className="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">{empty}</p>;

  return (
    <div role="table" aria-label="SMS list" className="@container">
      <div role="rowgroup" className="hidden border-b border-slate-200 bg-slate-50 @4xl:block">
        <div role="row" className={cn("grid px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500 sm:px-6", logColumns)}>
          <span role="columnheader">Mobile</span>
          <span role="columnheader">Type</span>
          <span role="columnheader">Message</span>
          <span role="columnheader">Status</span>
          <span role="columnheader" className="text-right">
            Cost
          </span>
          <span role="columnheader" className="text-right">
            Sent at
          </span>
        </div>
      </div>
      <div role="rowgroup" className="divide-y divide-slate-100">
        {logs.map((log) => (
          <div
            key={log.id}
            role="row"
            className={cn("grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1.5 px-5 py-3.5 text-sm text-slate-600 sm:px-6", logColumns)}
          >
            <span role="cell" className="order-1 font-medium tabular-nums text-slate-900 @4xl:order-none">
              {log.to}
            </span>
            <span role="cell" className="order-4 text-xs @4xl:order-none @4xl:text-sm">
              {smsKindLabel[log.kind] ?? log.kind}
            </span>
            <span role="cell" className="order-3 col-span-2 min-w-0 break-words @4xl:order-none @4xl:col-span-1">
              {log.body}
            </span>
            <span role="cell" className="order-2 @4xl:order-none">
              <SmsStatusBadge status={log.status} />
            </span>
            <span role="cell" className="order-6 col-span-2 text-xs text-slate-500 @4xl:order-none @4xl:col-span-1 @4xl:text-right">
              <span className="font-semibold tabular-nums text-slate-800 @4xl:block @4xl:text-sm">{formatTaka(log.cost)}</span>{" "}
              {log.segments} {log.segments === 1 ? "part" : "parts"}
              {log.refunded ? <span className="@4xl:block"> Refunded</span> : null}
            </span>
            <span role="cell" className="order-5 text-right text-xs text-slate-500 @4xl:order-none">
              {formatSmsTime(log.sentAt)}
            </span>
          </div>
        ))}
      </div>
    </div>
  );
}
