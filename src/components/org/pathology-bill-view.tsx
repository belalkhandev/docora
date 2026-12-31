import { Link } from "@inertiajs/react";
import { FileText, FlaskConical, Plus, ShoppingBag, TriangleAlert } from "lucide-react";
import { Fragment } from "react";
import { PanelTitle, panelClass, SumRow, td, th } from "@/components/org/pathology-ui";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { billStateLabel, billStateTone, roundMoney, type BillChange, type BillDetails } from "@/lib/bills";
import { labStatusLabel, labStatusTone, type LabStatus } from "@/lib/lab";
import { capitalize, cn } from "@/lib/utils";

interface Props {
  bill: BillDetails;
  canAdjust: boolean;
  canOpenLab: boolean;
  canPrintReports: boolean;
  onChange: (change: BillChange) => void;
}

const LabBadge = ({ status }: { status: LabStatus }) => <Badge tone={labStatusTone[status]}>{labStatusLabel[status]}</Badge>;

export function PathologyBillView({ bill, canAdjust, canOpenLab, canPrintReports, onChange }: Props) {
  const isLive = bill.state !== "cancelled";
  const main = bill.items.filter((item) => item.kind !== "accessory");
  const accessories = bill.items.filter((item) => item.kind === "accessory");
  const accessoryTotal = roundMoney(accessories.reduce((sum, item) => sum + item.amount, 0));
  const hasTests = bill.items.some((item) => item.labStatus || (item.tests ?? []).length > 0);
  const about: [string, string | null | undefined][] = [
    ["Patient", bill.patientName],
    ["Phone", bill.patientPhone],
    ["Age and gender", [bill.patientAge, bill.patientGender ? capitalize(bill.patientGender) : null].filter(Boolean).join(", ")],
    ["Referred by", bill.doctorName ?? bill.referredBy ?? "Self"],
    ["Bill date", formatInvoiceTime(bill.createdAt)],
    ["Report delivery", bill.deliveryAt ? formatInvoiceTime(bill.deliveryAt) : null],
  ];

  return (
    <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-3">
      <div className="min-w-0 space-y-6 lg:col-span-2">
        <section className={panelClass}>
          <PanelTitle title="Bill details">
            <Badge tone={billStateTone[bill.state]}>{billStateLabel[bill.state]}</Badge>
          </PanelTitle>
          <dl className="grid gap-x-6 gap-y-4 rounded-xl border border-brand-100 bg-brand-50/60 p-4 sm:grid-cols-3">
            {about
              .filter(([, value]) => value)
              .map(([label, value]) => (
                <div key={label} className="min-w-0">
                  <dt className="text-xs font-medium text-slate-500">{label}</dt>
                  <dd className="mt-0.5 break-words text-sm font-semibold text-slate-900">{value}</dd>
                </div>
              ))}
          </dl>
          {bill.note ? <p className="mt-3 text-sm text-slate-600">Note: {bill.note}</p> : null}

          <h3 className="mb-3 mt-6 text-sm font-semibold text-slate-900">Investigations</h3>
          <div className="overflow-x-auto rounded-xl border border-slate-200">
            <table className="w-full min-w-[520px]">
              <thead className="border-b border-slate-200 bg-slate-50">
                <tr>
                  <th className={`${th} w-12`}>#</th>
                  <th className={th}>Investigation</th>
                  <th className={`${th} text-center!`}>Qty</th>
                  <th className={`${th} text-right`}>Price</th>
                  <th className={`${th} text-right`}>Total</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {[...main, ...accessories].map((item, index) => (
                  <Fragment key={item.id}>
                    {item === accessories[0] ? (
                      <tr className="bg-amber-50/70">
                        <td colSpan={5} className="px-4 py-2">
                          <span className="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-amber-700">
                            <ShoppingBag className="h-3.5 w-3.5" aria-hidden />
                            Accessories
                          </span>
                        </td>
                      </tr>
                    ) : null}
                    <tr className={item.kind === "accessory" ? "bg-amber-50/30" : undefined}>
                      <td className={`${td} text-slate-500`}>{index + 1}</td>
                      <td className={td}>
                        <span className="flex flex-wrap items-center gap-2 font-medium text-slate-900">
                          {item.name}
                          {isLive && item.labStatus ? <LabBadge status={item.labStatus} /> : null}
                        </span>
                        {(item.tests ?? []).map((test) => (
                          <span key={test.name} className="mt-1.5 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                            {test.name}
                            {isLive ? <LabBadge status={test.status} /> : null}
                          </span>
                        ))}
                      </td>
                      <td className={`${td} text-center tabular-nums`}>{item.quantity}</td>
                      <td className={`${td} text-right tabular-nums`}>{formatTaka(item.unitPrice)}</td>
                      <td className={`${td} text-right font-semibold tabular-nums text-slate-900`}>{formatTaka(item.amount)}</td>
                    </tr>
                  </Fragment>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        <section className={panelClass}>
          <PanelTitle title="Payment history" />
          {bill.payments.length === 0 ? (
            <p className="rounded-xl border-2 border-dashed border-slate-200 py-8 text-center text-sm text-slate-500">No payment yet.</p>
          ) : (
            <div className="overflow-x-auto rounded-xl border border-slate-200">
              <table className="w-full min-w-[480px]">
                <thead className="border-b border-slate-200 bg-slate-50">
                  <tr>
                    <th className={th}>Date</th>
                    <th className={th}>Method</th>
                    <th className={th}>Taken by</th>
                    <th className={`${th} text-right`}>Amount</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {bill.payments.map((payment) => (
                    <tr key={payment.id}>
                      <td className={td}>{formatInvoiceTime(payment.createdAt)}</td>
                      <td className={td}>
                        <span className="flex items-center gap-2 text-slate-900">
                          {payment.method}
                          {payment.isRefund ? <Badge tone="warning">Refund</Badge> : null}
                        </span>
                        {payment.reference || payment.note ? <span className="block text-xs text-slate-500">{payment.reference ?? payment.note}</span> : null}
                      </td>
                      <td className={td}>{payment.by ?? "—"}</td>
                      <td className={cn(td, "text-right font-semibold tabular-nums", payment.isRefund ? "text-rose-600!" : "text-emerald-700!")}>{formatTaka(payment.isRefund ? -payment.amount : payment.amount)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      </div>

      <div className="space-y-6">
        <section className={panelClass}>
          <PanelTitle title="Summary" />
          <SumRow label="Subtotal" value={formatTaka(roundMoney(bill.subtotal - accessoryTotal))} />
          {accessories.length > 0 ? <SumRow label="Accessories" value={formatTaka(accessoryTotal)} tone="amber" /> : null}
          {bill.discount > 0 ? <SumRow label={bill.discountReason ? `Discount (${bill.discountReason})` : "Discount"} value={formatTaka(-bill.discount)} /> : null}
          <SumRow label="Total" value={formatTaka(bill.total)} strong tone="dark" className="my-1 rounded-xl bg-brand-50 px-3" />
          <SumRow label="Paid" value={formatTaka(bill.paid)} tone="green" />
          {bill.refunded > 0 ? <SumRow label="Refunded" value={formatTaka(bill.refunded)} /> : null}
          <SumRow label="Due" value={<span className="text-lg">{formatTaka(bill.due)}</span>} strong tone={bill.due > 0 ? "red" : "green"} className={cn("mt-1 rounded-xl px-3", bill.due > 0 ? "bg-rose-50" : "bg-emerald-50")} />
          {isLive ? (
            <div className="mt-4 grid gap-2">
              {bill.due > 0 ? <Button onClick={() => onChange("payments")}>Take payment</Button> : null}
              {canAdjust && bill.due > 0 ? (
                <Button variant="secondary" onClick={() => onChange("discount")}>
                  Give discount
                </Button>
              ) : null}
              {canAdjust && bill.held > 0 ? (
                <Button variant="secondary" onClick={() => onChange("refunds")}>
                  Refund
                </Button>
              ) : null}
            </div>
          ) : (
            <p className="mt-4 rounded-xl bg-slate-50 px-3 py-2.5 text-sm text-slate-600">
              Cancelled{bill.cancelledBy ? ` by ${bill.cancelledBy}` : ""}
              {bill.cancelledAt ? `, ${formatInvoiceTime(bill.cancelledAt)}` : ""}. {bill.cancelReason}
            </p>
          )}
          <p className="mt-4 text-xs text-slate-500">
            Made {formatInvoiceTime(bill.createdAt)}
            {bill.createdBy ? ` by ${bill.createdBy}` : ""}
            {bill.temporaryNumber ? `. Temporary receipt ${bill.temporaryNumber}` : ""}
          </p>
        </section>

        {isLive && hasTests && canOpenLab ? (
          <section className={panelClass}>
            <PanelTitle title="Reports" />
            <div className="grid gap-2">
              <Link href={routes.orgLabBill(bill.id)} className={buttonStyles({ variant: "secondary" })}>
                <FlaskConical className="h-4 w-4" />
                Samples and results
              </Link>
              {canPrintReports ? (
                <a href={routes.orgLabBillPrint(bill.id)} target="_blank" rel="noreferrer" className={buttonStyles({ variant: "secondary" })}>
                  <FileText className="h-4 w-4" />
                  Print ready reports
                </a>
              ) : null}
            </div>
          </section>
        ) : null}

        {bill.appointmentId ? (
          <Link href={`${routes.orgBillNew}?appointment=${bill.appointmentId}`} className={buttonStyles({ variant: "ghost", className: "w-full" })}>
            <Plus className="h-4 w-4" />
            Another bill for this visit
          </Link>
        ) : null}

        {isLive && canAdjust ? (
          <section className="rounded-2xl bg-rose-50/60 p-5 ring-1 ring-rose-200">
            <h2 className="flex items-center gap-2 font-semibold text-rose-800">
              <TriangleAlert className="h-4 w-4" aria-hidden />
              Cancel this bill
            </h2>
            <p className="mt-1 text-sm text-rose-800">{bill.held > 0 ? "Refund the money first. Then you can cancel it." : "It stays in the list as cancelled, and its tests leave the lab."}</p>
            <Button variant="destructive" size="sm" className="mt-3" disabled={bill.held > 0} onClick={() => onChange("cancel")}>
              Cancel bill
            </Button>
          </section>
        ) : null}
      </div>
    </div>
  );
}
