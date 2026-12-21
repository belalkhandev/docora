import { Link } from "@inertiajs/react";
import { TriangleAlert } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { buttonStyles } from "@/components/ui/button";
import { formatSmsTime, formatTaka, isUnicodeSms, smsCost, smsKindLabel, smsLength, smsSegments } from "@/lib/sms";
import { useSmsPanel } from "@/lib/sms-paths";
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

export function SmsLogList({ logs, empty }: { logs: SmsLogRow[]; empty: string }) {
  if (logs.length === 0) return <p className="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">{empty}</p>;

  return (
    <ul className="divide-y divide-slate-100">
      {logs.map((log) => (
        <li key={log.id} className="flex flex-wrap items-start gap-x-4 gap-y-1 px-5 py-3.5 sm:px-6">
          <div className="min-w-0 flex-1 basis-64">
            <p className="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-900">
              {log.to}
              <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                {smsKindLabel[log.kind] ?? log.kind}
              </span>
              <SmsStatusBadge status={log.status} />
            </p>
            <p className="mt-0.5 break-words text-sm text-slate-600">{log.body}</p>
          </div>
          <div className="shrink-0 text-right text-xs text-slate-500">
            <p className="font-semibold tabular-nums text-slate-800">
              {log.refunded ? <span className="font-normal text-slate-500">Refunded </span> : null}
              {formatTaka(log.cost)}
            </p>
            <p>
              {log.segments} {log.segments === 1 ? "part" : "parts"} · {formatSmsTime(log.sentAt)}
            </p>
          </div>
        </li>
      ))}
    </ul>
  );
}
