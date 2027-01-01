import { Head, Link } from "@inertiajs/react";
import { Plus, Printer } from "lucide-react";
import { useState, useTransition } from "react";
import { cell, DataTable } from "@/components/admin/data-table";
import { PageHeader } from "@/components/layout/page-header";
import { PathologyBillView } from "@/components/org/pathology-bill-view";
import { Badge } from "@/components/ui/badge";
import { Notice } from "@/components/offline/notice";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { billStateLabel, billStateTone, changeBill, requestKey, type BillChange, type BillDetails, type PayMethod } from "@/lib/bills";
import { labStatusLabel, labStatusTone } from "@/lib/lab";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";

interface Props {
  bill: unknown;
  methods: PayMethod[];
  canAdjust: boolean;
  pathology?: boolean;
  canOpenLab?: boolean;
  canPrintReports?: boolean;
}

const forms: Record<BillChange, { title: string; submit: string; description?: string; money: boolean; method: boolean; reason: boolean }> = {
  payments: { title: "Take payment", submit: "Save payment", money: true, method: true, reason: false },
  refunds: { title: "Refund", submit: "Save refund", description: "Give the money back yourself. This only records it.", money: true, method: true, reason: true },
  discount: { title: "Discount", submit: "Save discount", description: "Comes off what is still due.", money: true, method: false, reason: true },
  cancel: { title: "Cancel this bill?", submit: "Cancel bill", description: "It stays in the list as cancelled. This cannot be undone.", money: false, method: false, reason: true },
};

export default function OrgBillShow({ bill: rawBill, methods, canAdjust, pathology = false, canOpenLab = false, canPrintReports = false }: Props) {
  const bill = camel<BillDetails>(rawBill);
  const [open, setOpen] = useState<BillChange | null>(null);
  const [values, setValues] = useState({ requestKey: "", amount: "", method: "cash", reference: "", reason: "" });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();
  const form = open ? forms[open] : null;
  const live = bill.state !== "cancelled";

  function start(change: BillChange) {
    setValues({ requestKey: requestKey(), amount: change === "payments" ? String(bill.due) : change === "refunds" ? String(bill.held) : "", method: "cash", reference: "", reason: "" });
    setErrors({});
    setOpen(change);
  }

  function save() {
    if (!open) return;
    startTransition(async () => {
      const result = await toastAction(changeBill(bill.id, open, { ...values, reference: values.reference || null }), "Saving…");
      if (result.ok) setOpen(null);
      else setErrors(result.fieldErrors);
    });
  }

  const sums: [string, number, boolean][] = [
    ["Subtotal", bill.subtotal, bill.discount > 0],
    [bill.discountReason ? `Discount (${bill.discountReason})` : "Discount", -bill.discount, bill.discount > 0],
    ["Total", bill.total, true],
    ["Paid", bill.paid, true],
    ["Refunded", bill.refunded, bill.refunded > 0],
  ];

  return (
    <>
      <Head title={`${bill.number} · Docora`} />
      <PageHeader
        title={bill.number}
        crumbs={["Patient bills", bill.number]}
        actions={
          <div className="flex items-center gap-2">
            {(["80mm", "a5", ...(pathology ? (["a4"] as const) : [])] as const).map((paper) => (
              <a key={paper} href={routes.orgBillReceipt(bill.id, paper)} target="_blank" rel="noreferrer" className={buttonStyles({ variant: "secondary", className: pathology && paper === "a5" ? "max-sm:hidden" : undefined })}>
                <Printer className="h-4 w-4" />
                {paper === "80mm" ? "80 mm" : paper.toUpperCase()}
              </a>
            ))}
          </div>
        }
      />
      {bill.isTemporary ? (
        <div className="mb-5">
          <Notice tone="warning">This bill is only on this computer. It gets its own number when the internet is back. Refunds, discounts, more payments and cancelling need the internet.</Notice>
        </div>
      ) : null}
      {bill.feeAlsoOn.length > 0 ? (
        <div className="mb-5">
          <Notice tone="problem">The doctor's fee of this visit is also on {bill.feeAlsoOn.join(", ")}. If it was taken twice, refund one of them.</Notice>
        </div>
      ) : null}
      {pathology ? (
        <PathologyBillView bill={bill} canAdjust={canAdjust} canOpenLab={canOpenLab} canPrintReports={canPrintReports} onChange={start} />
      ) : (
        <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
          <div className="min-w-0 space-y-5">
            <Card>
              <CardHeader title={bill.patientName} description={[bill.patientPhone, bill.patientAge, bill.patientGender ? capitalize(bill.patientGender) : null, bill.doctorName].filter(Boolean).join(" · ")} action={<Badge tone={billStateTone[bill.state]}>{billStateLabel[bill.state]}</Badge>} />
              <DataTable headers={[{ label: "Item" }, { label: "Quantity", align: "right" }, { label: "Price", align: "right" }, { label: "Amount", align: "right" }]} minWidth={480} isEmpty={false} empty="">
                {bill.items.map((item) => (
                  <tr key={item.id}>
                    <td className={`${cell} text-slate-900`}>
                      <span className="flex flex-wrap items-center gap-2">
                        {item.name}
                        {live && item.labStatus ? <Badge tone={labStatusTone[item.labStatus]}>{labStatusLabel[item.labStatus]}</Badge> : null}
                      </span>
                    </td>
                    <td className={`${cell} text-right tabular-nums`}>{item.quantity}</td>
                    <td className={`${cell} text-right tabular-nums`}>{formatTaka(item.unitPrice)}</td>
                    <td className={`${cell} text-right tabular-nums text-slate-900`}>{formatTaka(item.amount)}</td>
                  </tr>
                ))}
              </DataTable>
            </Card>
            <Card>
              <CardHeader title="Payments" />
              <DataTable headers={[{ label: "Time" }, { label: "Paid by" }, { label: "Staff" }, { label: "Amount", align: "right" }]} minWidth={480} isEmpty={bill.payments.length === 0} empty="No payment yet.">
                {bill.payments.map((payment) => (
                  <tr key={payment.id}>
                    <td className={cell}>{formatInvoiceTime(payment.createdAt)}</td>
                    <td className={cell}>
                      <span className="flex items-center gap-2 text-slate-900">
                        {payment.method}
                        {payment.isRefund ? <Badge tone="warning">Refund</Badge> : null}
                      </span>
                      {payment.reference || payment.note ? <span className="block text-xs text-slate-500">{payment.reference ?? payment.note}</span> : null}
                    </td>
                    <td className={cell}>{payment.by ?? "—"}</td>
                    <td className={`${cell} text-right font-medium tabular-nums text-slate-900`}>{formatTaka(payment.isRefund ? -payment.amount : payment.amount)}</td>
                  </tr>
                ))}
              </DataTable>
            </Card>
          </div>

          <Card>
            <CardBody className="space-y-4">
              <dl className="space-y-2 text-sm">
                {sums
                  .filter(([, , shown]) => shown)
                  .map(([label, amount]) => (
                    <div key={label} className="flex justify-between gap-4">
                      <dt className="text-slate-600">{label}</dt>
                      <dd className="tabular-nums text-slate-900">{formatTaka(amount)}</dd>
                    </div>
                  ))}
                <div className="flex items-baseline justify-between gap-4 border-t border-slate-100 pt-3">
                  <dt className="text-slate-600">Due</dt>
                  <dd className={`text-2xl font-semibold tabular-nums ${bill.due > 0 ? "text-amber-700" : "text-slate-900"}`}>{formatTaka(bill.due)}</dd>
                </div>
              </dl>
              {live && !bill.isTemporary ? (
                <div className="grid gap-2">
                  {bill.due > 0 ? <Button onClick={() => start("payments")}>Take payment</Button> : null}
                  {canAdjust && bill.due > 0 ? (
                    <Button variant="secondary" onClick={() => start("discount")}>
                      Give discount
                    </Button>
                  ) : null}
                  {canAdjust && bill.held > 0 ? (
                    <Button variant="secondary" onClick={() => start("refunds")}>
                      Refund
                    </Button>
                  ) : null}
                  {canAdjust ? (
                    <Button variant="danger" disabled={bill.held > 0} title={bill.held > 0 ? "Refund the money first" : undefined} onClick={() => start("cancel")}>
                      Cancel bill
                    </Button>
                  ) : null}
                </div>
              ) : live ? null : (
                <p className="rounded-md bg-slate-50 px-3 py-2.5 text-sm text-slate-600">
                  Cancelled{bill.cancelledBy ? ` by ${bill.cancelledBy}` : ""}
                  {bill.cancelledAt ? `, ${formatInvoiceTime(bill.cancelledAt)}` : ""}. {bill.cancelReason}
                </p>
              )}
              {bill.appointmentId ? (
                <Link href={`${routes.orgBillNew}?appointment=${bill.appointmentId}`} className={buttonStyles({ variant: "ghost", className: "w-full" })}>
                  <Plus className="h-4 w-4" />
                  Another bill for this visit
                </Link>
              ) : null}
              <p className="text-xs text-slate-500">
                Made {formatInvoiceTime(bill.createdAt)}
                {bill.createdBy ? ` by ${bill.createdBy}` : ""}
                {bill.temporaryNumber ? `. Temporary receipt ${bill.temporaryNumber}` : ""}
              </p>
            </CardBody>
          </Card>
        </div>
      )}

      <FormModal open={form !== null} onClose={() => setOpen(null)} title={form?.title ?? ""} description={form?.description} submitLabel={form?.submit ?? ""} cancelLabel="Close" pending={isPending} onSubmit={save} className="max-w-md">
        {form?.money ? (
          <Field label="Amount" htmlFor="c-amount" error={errors.amount}>
            <Input id="c-amount" type="number" min={0} step="any" inputMode="decimal" value={values.amount} onChange={(event) => setValues({ ...values, amount: event.target.value })} />
          </Field>
        ) : null}
        {form?.method ? (
          <Field label={open === "refunds" ? "Given back by" : "Paid by"} htmlFor="c-method" error={errors.method}>
            <Select id="c-method" value={values.method} onChange={(event) => setValues({ ...values, method: event.target.value })}>
              {methods.map((item) => (
                <option key={item.value} value={item.value}>
                  {item.label}
                </option>
              ))}
            </Select>
          </Field>
        ) : null}
        {open === "payments" && values.method !== "cash" ? (
          <Field label="Transaction ID (optional)" htmlFor="c-ref" error={errors.reference}>
            <Input id="c-ref" value={values.reference} onChange={(event) => setValues({ ...values, reference: event.target.value })} />
          </Field>
        ) : null}
        {form?.reason ? (
          <Field label="Reason" htmlFor="c-reason" error={errors.reason}>
            <Input id="c-reason" value={values.reason} onChange={(event) => setValues({ ...values, reason: event.target.value })} />
          </Field>
        ) : null}
      </FormModal>
    </>
  );
}
