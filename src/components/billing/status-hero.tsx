import { Clock, ShieldCheck } from "lucide-react";
import { Link } from "@inertiajs/react";
import { Badge } from "@/components/ui/badge";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { formatInvoiceTime, formatTaka, methodLabel } from "@/lib/billing";
import type { BillingInvoice } from "@/types/billing";

interface StatusHeroProps {
  mode: "verifying" | "review";
  invoice: BillingInvoice | null;
}

const copy = {
  verifying: {
    title: "We are checking your payment.",
    body: "Our team is matching your transaction ID. You will see the next step here as soon as it is confirmed. You can keep editing your profile and chambers meanwhile.",
    icon: Clock,
  },
  review: {
    title: "Your payment is in. We are checking your profile.",
    body: "A team member is confirming your BMDC registration. Your public profile and tools open as soon as it is approved. You can keep editing your profile and chambers meanwhile.",
    icon: ShieldCheck,
  },
} as const;

const head = "text-xs font-bold uppercase tracking-wider text-slate-500";

export function StatusHero({ mode, invoice }: StatusHeroProps) {
  const { title, body, icon: Icon } = copy[mode];

  return (
    <div className="space-y-5">
      <section className="flex flex-col gap-5 rounded-xl border border-brand-200 bg-brand-50 p-6 sm:flex-row sm:items-center">
        <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand-700 text-white">
          <Icon className="h-7 w-7" />
        </span>
        <div className="min-w-0 flex-1">
          <h2 className="font-display text-xl font-extrabold tracking-tight text-brand-900">{title}</h2>
          <p className="mt-1.5 text-[15px] leading-6 text-brand-900">{body}</p>
        </div>
        <Link href={routes.dashboardProfile} className={buttonStyles({ variant: "secondary", className: "h-11 shrink-0 border-brand-300 text-brand-800" })}>
          Edit profile
        </Link>
      </section>

      {invoice ? (
        <Card className="overflow-hidden">
          <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-5">
            <div>
              <h2 className="text-lg font-bold text-slate-900">Invoice {invoice.number}</h2>
              <p className="mt-0.5 text-sm text-slate-500">Sent on {formatInvoiceTime(invoice.createdAt)}</p>
            </div>
            <Badge tone={invoice.status === "paid" ? "success" : "warning"}>{invoice.status === "paid" ? "Payment approved" : "Waiting for review"}</Badge>
          </div>
          <div className="grid md:grid-cols-[minmax(0,1fr)_340px]">
            <div className="px-6 pt-2">
              <dl className="divide-y divide-slate-100">
                {invoice.items.map((item) => (
                  <div key={`${item.key}-${item.label}`} className="flex justify-between gap-4 py-3.5">
                    <dt className="text-[15px] text-slate-700">
                      {item.label}
                      {item.months ? ` × ${item.months} ${item.months === 1 ? "month" : "months"}` : ""}
                    </dt>
                    <dd className="text-[15px] font-bold tabular-nums text-slate-900">{formatTaka(item.amount)}</dd>
                  </div>
                ))}
              </dl>
              <div className="flex items-baseline justify-between border-t border-slate-200 py-5">
                <span className="text-sm font-semibold text-slate-500">Total {invoice.status === "paid" ? "paid" : "sent"}</span>
                <span className="text-3xl font-extrabold tracking-tight text-slate-900">{formatTaka(invoice.total)}</span>
              </div>
            </div>
            <dl className="space-y-4 border-t border-slate-200 bg-slate-50 px-6 py-5 md:border-l md:border-t-0">
              <div>
                <dt className={head}>Paid with</dt>
                <dd className="mt-1 text-[15px] font-semibold text-slate-900">{methodLabel[invoice.method] ?? invoice.method}</dd>
              </div>
              <div>
                <dt className={head}>Transaction ID</dt>
                <dd className="mt-1 break-all font-mono text-[15px] font-semibold text-slate-900">{invoice.reference}</dd>
              </div>
              {invoice.note ? (
                <div>
                  <dt className={head}>Note</dt>
                  <dd className="mt-1 text-[15px] text-slate-700">{invoice.note}</dd>
                </div>
              ) : null}
            </dl>
          </div>
        </Card>
      ) : null}
    </div>
  );
}
