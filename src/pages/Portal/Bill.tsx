import { Link } from "@inertiajs/react";
import { ArrowLeft, ChevronRight, FlaskConical, Printer } from "lucide-react";
import { CardHeader, PortalLayout, cardClass } from "@/components/portal/portal-layout";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { billStateLabel, billStateTone, type BillDetails } from "@/lib/bills";
import { labStatusLabel, labStatusTone } from "@/lib/lab";
import { capitalize, cn } from "@/lib/utils";

interface Props {
  phone: string;
  bill: unknown;
  letterhead: { name: string; subtitle: string; address: string; phone: string; email: string; logo: string | null };
  reports: { id: number; name: string }[];
}

export default function Bill({ phone, bill: rawBill, letterhead, reports }: Props) {
  const bill = camel<BillDetails>(rawBill);
  const isLive = bill.state !== "cancelled";
  const about: [string, string | null | undefined][] = [
    ["Patient", bill.patientName],
    ["Age and gender", [bill.patientAge, bill.patientGender ? capitalize(bill.patientGender) : null].filter(Boolean).join(", ")],
    ["Doctor", bill.doctorName ?? bill.referredBy],
    ["Date", formatInvoiceTime(bill.createdAt)],
    ["Report delivery", bill.deliveryAt ? formatInvoiceTime(bill.deliveryAt) : null],
  ];
  const sums: [string, number, boolean][] = [
    ["Subtotal", bill.subtotal, bill.discount > 0],
    ["Discount", -bill.discount, bill.discount > 0],
    ["Total", bill.total, true],
    ["Paid", bill.paid, true],
    ["Refunded", bill.refunded, bill.refunded > 0],
  ];

  return (
    <PortalLayout title={bill.number} phone={phone} active="bills">
      <div className="mb-5 flex items-center justify-between gap-4 print:hidden">
        <Link href="/patient/bills" className="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-slate-900">
          <ArrowLeft className="h-4 w-4" aria-hidden />
          All bills
        </Link>
        <Button variant="secondary" onClick={() => window.print()}>
          <Printer className="h-4 w-4" />
          Print
        </Button>
      </div>
      <article className={cn(cardClass, "rx-print w-full p-5 md:p-8")}>
        <header className="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
          <div className="flex min-w-0 items-center gap-4">
            {letterhead.logo ? <img src={letterhead.logo} alt="" className="h-12 w-auto object-contain" /> : null}
            <div className="min-w-0">
              <h1 className="text-xl font-semibold">{letterhead.name}</h1>
              <p className="text-sm text-slate-500">{[letterhead.address, letterhead.phone].filter(Boolean).join(" · ")}</p>
            </div>
          </div>
          <div className="sm:text-right">
            <p className="font-semibold">{bill.number}</p>
            <Badge tone={billStateTone[bill.state]} className="mt-1">
              {billStateLabel[bill.state]}
            </Badge>
          </div>
        </header>
        <dl className="mt-5 grid grid-cols-2 gap-4 md:grid-cols-3">
          {about
            .filter(([, value]) => value)
            .map(([label, value]) => (
              <div key={label}>
                <dt className="text-xs text-slate-500">{label}</dt>
                <dd className="mt-0.5 text-sm font-medium">{value}</dd>
              </div>
            ))}
        </dl>
        <ul className="mt-6 divide-y divide-slate-100 border-y border-slate-200">
          {bill.items.map((item) => (
            <li key={item.id} className="flex items-start justify-between gap-4 py-3 text-sm">
              <span className="min-w-0">
                <span className="flex flex-wrap items-center gap-2 font-medium">
                  {item.name}
                  {item.quantity > 1 ? <span className="font-normal text-slate-500">× {item.quantity}</span> : null}
                  {isLive && item.labStatus ? <Badge tone={labStatusTone[item.labStatus]}>{labStatusLabel[item.labStatus]}</Badge> : null}
                </span>
                {(item.tests ?? []).map((test) => (
                  <span key={test.name} className="mt-1 flex flex-wrap items-center gap-2 text-slate-600">
                    {test.name}
                    {isLive ? <Badge tone={labStatusTone[test.status]}>{labStatusLabel[test.status]}</Badge> : null}
                  </span>
                ))}
              </span>
              <span className="shrink-0 tabular-nums">{formatTaka(item.amount)}</span>
            </li>
          ))}
        </ul>
        <dl className="ml-auto mt-4 max-w-xs space-y-2 text-sm">
          {sums
            .filter(([, , isShown]) => isShown)
            .map(([label, amount]) => (
              <div key={label} className="flex justify-between gap-4">
                <dt className="text-slate-600">{label}</dt>
                <dd className="tabular-nums">{formatTaka(amount)}</dd>
              </div>
            ))}
          <div className={cn("flex justify-between gap-4 rounded-xl px-3 py-2.5 font-semibold", bill.due > 0 ? "bg-rose-50 text-rose-700" : "bg-emerald-50 text-emerald-700")}>
            <dt>Due</dt>
            <dd className="tabular-nums">{formatTaka(bill.due)}</dd>
          </div>
        </dl>
        {bill.payments.length > 0 ? (
          <div className="mt-6">
            <h2 className="text-sm font-semibold">Payments</h2>
            <ul className="mt-2 space-y-1.5 text-sm text-slate-600">
              {bill.payments.map((payment) => (
                <li key={payment.id} className="flex justify-between gap-4">
                  <span>
                    {formatInvoiceTime(payment.createdAt)} · {payment.method}
                    {payment.isRefund ? " · Refund" : ""}
                  </span>
                  <span className="tabular-nums">{formatTaka(payment.isRefund ? -payment.amount : payment.amount)}</span>
                </li>
              ))}
            </ul>
          </div>
        ) : null}
      </article>
      {reports.length > 0 ? (
        <section className={cn(cardClass, "mt-6 p-5 print:hidden md:p-6")}>
          <CardHeader icon={FlaskConical} title="Reports of this bill" />
          <ul className="mt-3 divide-y divide-slate-100">
            {reports.map((report) => (
              <li key={report.id}>
                <a href={`/patient/reports/${report.id}`} target="_blank" rel="noreferrer" className="group flex items-center justify-between gap-4 py-3 text-sm font-medium hover:text-brand-700">
                  {report.name}
                  <ChevronRight className="h-4 w-4 shrink-0 text-slate-400" aria-hidden />
                </a>
              </li>
            ))}
          </ul>
        </section>
      ) : null}
    </PortalLayout>
  );
}
