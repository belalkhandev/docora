import { Head } from "@inertiajs/react";
import { Plus } from "lucide-react";
import { useEffect, useState, useTransition } from "react";
import { paySeatsOnline, quoteSeats, submitSeatPayment, type SeatOrder, type SeatPayment, type SeatQuoteItem } from "@/actions/org";
import { cell, DataTable } from "@/components/admin/data-table";
import { EpsNote } from "@/components/billing/eps-note";
import { PaymentNoticeBanner, type PaymentNotice } from "@/components/billing/payment-notice";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { Switch } from "@/components/ui/switch";
import { camel } from "@/lib/api/client";
import { formatTaka, methodLabel } from "@/lib/billing";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";

interface Subscription {
  id: number;
  feature: "appointments" | "prescriptions";
  label: string;
  seats: number;
  used: number;
  coversProfileFee: boolean;
  startsAt: string;
  endsAt: string;
  running: boolean;
}

interface Invoice {
  id: number;
  number: string;
  kind: "new" | "add" | "extend";
  status: "pending" | "paid" | "rejected";
  total: number;
  items: SeatQuoteItem[];
  method: string;
  reference: string;
  note: string | null;
  createdAt: string;
}

interface Props {
  subscriptions: unknown;
  invoices: unknown;
  tiers: Record<string, { min_seats: number; price_per_seat: number }[]>;
  methods: string[];
  accounts: Record<string, string>;
  paymentNotice: PaymentNotice | null;
  maxMonths: number;
  canPay: boolean;
}

const date = new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", year: "numeric" });
const statusTone = { pending: "warning", paid: "success", rejected: "danger" } as const;
const kindLabel = { new: "New seats", add: "Added seats", extend: "Extension" } as const;
const emptyPayment: SeatPayment = { method: "bkash", reference: "", senderPhone: "", bankName: "", accountName: "", accountNo: "" };

export default function OrgBilling(props: Props) {
  const subscriptions = camel<Subscription[]>(props.subscriptions);
  const invoices = camel<Invoice[]>(props.invoices);
  const { methods, accounts, paymentNotice, maxMonths } = props;
  const canPay = props.canPay && methods.length > 0;
  const pending = invoices.some((invoice) => invoice.status === "pending");

  const [order, setOrder] = useState<SeatOrder | null>(null);
  const [quote, setQuote] = useState<{ items: SeatQuoteItem[]; total: number } | null>(null);
  const [quoteError, setQuoteError] = useState<string | null>(null);
  const [payment, setPayment] = useState<SeatPayment>({ ...emptyPayment, method: methods[0] ?? "bkash" });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();

  useEffect(() => {
    if (!order) return;
    let cancelled = false;
    const timer = window.setTimeout(async () => {
      const result = await quoteSeats(order);
      if (cancelled) return;
      if (result.ok) {
        setQuote({ items: result.items, total: result.total });
        setQuoteError(null);
      } else {
        setQuote(null);
        setQuoteError(result.message);
      }
    }, 250);
    return () => {
      cancelled = true;
      window.clearTimeout(timer);
    };
  }, [order]);

  function start(next: SeatOrder) {
    setErrors({});
    setQuote(null);
    setOrder(next);
  }

  function patch(values: Partial<SeatOrder>) {
    setOrder((current) => (current ? { ...current, ...values } : current));
  }

  const online = payment.method === "eps";

  function pay() {
    if (!order) return;
    startTransition(async () => {
      const result = await toastAction(online ? paySeatsOnline(order) : submitSeatPayment(order, payment), online ? "Opening the payment page…" : "Submitting…");
      if (result.ok) {
        setOrder(null);
        setPayment({ ...emptyPayment, method: methods[0] ?? "bkash" });
      } else setErrors(result.fieldErrors);
    });
  }

  const months = Array.from({ length: maxMonths }, (_, index) => index + 1);
  const target = order && order.kind !== "new" ? subscriptions.find((item) => item.id === order.subscriptionId) : undefined;
  const title = !order ? "" : order.kind === "new" ? "Buy seats" : order.kind === "add" ? `Add seats to ${target?.label ?? "plan"}` : `Extend ${target?.label ?? "plan"}`;

  return (
    <>
      <Head title="Seats and billing · Docora" />
      <PageHeader
        title="Seats and billing"
        lead="Each seat covers one doctor. Give seats on the Doctors page."
        actions={
          canPay ? (
            <Button size="sm" disabled={pending} onClick={() => start({ kind: "new", feature: "prescriptions", seats: 5, months: 1, coversProfileFee: false })}>
              <Plus className="h-4 w-4" />
              Buy seats
            </Button>
          ) : null
        }
      />
      <PaymentNoticeBanner notice={paymentNotice} paid="Your seats are ready. Give them to doctors on the Doctors page." />
      <div className="space-y-4">
        {props.canPay && methods.length === 0 ? (
          <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Payments are not open yet. Contact Docora support to buy seats.</div>
        ) : null}
        {pending ? <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Docora is checking your last payment. You can buy more once it is reviewed.</div> : null}

        <Card>
          <CardHeader title="Your plans" />
          <DataTable
            headers={[{ label: "Plan" }, { label: "Seats used" }, { label: "Ends" }, ...(canPay ? [{ label: "", align: "right" as const }] : [])]}
            isEmpty={subscriptions.length === 0}
            empty="No seats yet. Buy seats to cover your doctors' subscription."
          >
            {subscriptions.map((subscription) => (
              <tr key={subscription.id}>
                <td className={cell}>
                  <div className="font-medium text-slate-900">{subscription.label}</div>
                  {subscription.coversProfileFee ? <div className="text-xs text-slate-500">Includes the doctors&apos; profile fee</div> : null}
                </td>
                <td className={`${cell} tabular-nums`}>
                  {subscription.used} / {subscription.seats}
                </td>
                <td className={cell}>
                  {date.format(new Date(subscription.endsAt))}
                  {!subscription.running ? <Badge tone="danger" className="ml-2">Ended</Badge> : null}
                </td>
                {canPay ? (
                  <td className={cell}>
                    <div className="flex justify-end gap-1">
                      {subscription.running ? (
                        <Button size="sm" variant="ghost" disabled={pending} onClick={() => start({ kind: "add", subscriptionId: subscription.id, seats: 1 })}>
                          Add seats
                        </Button>
                      ) : null}
                      <Button size="sm" variant="ghost" disabled={pending || !subscription.running} onClick={() => start({ kind: "extend", subscriptionId: subscription.id, months: 1 })}>
                        Extend
                      </Button>
                    </div>
                  </td>
                ) : null}
              </tr>
            ))}
          </DataTable>
        </Card>

        <Card>
          <CardHeader title="Payments" />
          <DataTable headers={[{ label: "Invoice" }, { label: "Items" }, { label: "Total", align: "right" }, { label: "Status" }]} isEmpty={invoices.length === 0} empty="No payments yet.">
            {invoices.map((invoice) => (
              <tr key={invoice.id} className="align-top">
                <td className={cell}>
                  <div className="font-medium text-slate-900">{invoice.number}</div>
                  <div className="text-xs text-slate-500">
                    {date.format(new Date(invoice.createdAt))} · {kindLabel[invoice.kind]} · {methodLabel[invoice.method] ?? invoice.method} {invoice.reference}
                  </div>
                </td>
                <td className={cell}>
                  {invoice.items.map((item, index) => (
                    <p key={index}>
                      {item.label}: {item.seats} × {formatTaka(item.unit)}
                      {item.months ? ` × ${item.months} mo` : ""}
                    </p>
                  ))}
                </td>
                <td className={`${cell} text-right font-semibold tabular-nums text-slate-900`}>{formatTaka(invoice.total)}</td>
                <td className={cell}>
                  <Badge tone={statusTone[invoice.status]}>{capitalize(invoice.status)}</Badge>
                  {invoice.note ? <p className="mt-1 text-xs text-slate-500">{invoice.note}</p> : null}
                </td>
              </tr>
            ))}
          </DataTable>
        </Card>
      </div>

      <FormModal open={order !== null} onClose={() => setOrder(null)} title={title} description={online ? "Choose what you need, then pay on the secure EPS page." : "Choose what you need, send the payment, then enter its details."} submitLabel={online ? "Pay now" : "Submit payment"} pending={isPending} disabled={!quote} onSubmit={pay} className="max-w-2xl">
        {order ? (
          <>
            <div className="grid gap-4 sm:grid-cols-3">
              {order.kind === "new" ? (
                <Field label="Plan" htmlFor="b-feature">
                  <Select id="b-feature" value={order.feature} onChange={(event) => patch({ feature: event.target.value as SeatOrder["feature"] })}>
                    <option value="prescriptions">Prescriptions + Appointments</option>
                    <option value="appointments">Appointments</option>
                  </Select>
                </Field>
              ) : null}
              {order.kind !== "extend" ? (
                <Field label={order.kind === "add" ? "Seats to add" : "Seats"} htmlFor="b-seats" error={errors.seats}>
                  <Input id="b-seats" type="number" min={1} max={1000} value={order.seats ?? 1} onChange={(event) => patch({ seats: Math.max(1, Number(event.target.value) || 1) })} />
                </Field>
              ) : null}
              {order.kind !== "add" ? (
                <Field label="Months" htmlFor="b-months" error={errors.months}>
                  <Select id="b-months" value={order.months} onChange={(event) => patch({ months: Number(event.target.value) })}>
                    {months.map((value) => (
                      <option key={value} value={value}>
                        {value}
                      </option>
                    ))}
                  </Select>
                </Field>
              ) : null}
            </div>
            {order.kind === "new" ? (
              <div className="flex items-start justify-between gap-4">
                <label htmlFor="b-cover" className="text-sm">
                  <span className="font-medium text-slate-900">Also pay the doctors&apos; profile fee</span>
                  <span className="block text-slate-500">For doctors who have not paid it yet. Docora still reviews each profile before it goes live.</span>
                </label>
                <Switch id="b-cover" label="Also pay the profile fee" checked={Boolean(order.coversProfileFee)} onChange={(on) => patch({ coversProfileFee: on })} />
              </div>
            ) : null}
            {order.kind === "add" && target ? <p className="text-sm text-slate-500">New seats end with the rest of the plan on {date.format(new Date(target.endsAt))}, so the price is for the time left.</p> : null}

            <div className="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm">
              {quote ? (
                <>
                      {quote.items.map((item) => (
                        <div key={item.key + item.label} className="flex justify-between gap-4 py-0.5">
                          <span className="text-slate-600">
                            {item.label}: {item.seats} × {formatTaka(item.unit)}
                            {item.months ? ` × ${item.months} mo` : ""}
                          </span>
                          <span className="tabular-nums text-slate-900">{formatTaka(item.amount)}</span>
                        </div>
                      ))}
                      <div className="mt-2 flex justify-between border-t border-slate-200 pt-2 font-semibold text-slate-900">
                        <span>Total</span>
                        <span className="tabular-nums">{formatTaka(quote.total)}</span>
                      </div>
                </>
              ) : (
                <p className={quoteError ? "text-rose-600" : "text-slate-500"}>{quoteError ?? "Working out the price…"}</p>
              )}
            </div>

            <div className="space-y-4">
              <Field label="Pay with" htmlFor="b-method" error={errors.method ?? errors.transactionRef} className="sm:w-1/2">
                <Select id="b-method" value={payment.method} onChange={(event) => setPayment({ ...payment, method: event.target.value })}>
                  {methods.map((method) => (
                    <option key={method} value={method}>
                      {methodLabel[method] ?? method}
                    </option>
                  ))}
                </Select>
              </Field>
              {online ? (
                <EpsNote />
              ) : (
                <>
              <p className="text-sm text-slate-600">
                Send the total to {methodLabel[payment.method] ?? payment.method} <span className="font-mono font-medium text-slate-900">{accounts[payment.method]}</span>, then enter the
                transaction details. Docora checks the payment and activates the seats.
              </p>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Transaction ID" htmlFor="b-ref" error={errors.transactionRef}>
                  <Input id="b-ref" value={payment.reference} onChange={(event) => setPayment({ ...payment, reference: event.target.value })} aria-invalid={Boolean(errors.transactionRef)} />
                </Field>
                {payment.method === "bank" ? (
                  <>
                    <Field label="Bank" htmlFor="b-bank" error={errors.bankName}>
                      <Input id="b-bank" value={payment.bankName} onChange={(event) => setPayment({ ...payment, bankName: event.target.value })} />
                    </Field>
                    <Field label="Account name" htmlFor="b-acname" error={errors.accountName}>
                      <Input id="b-acname" value={payment.accountName} onChange={(event) => setPayment({ ...payment, accountName: event.target.value })} />
                    </Field>
                    <Field label="Account no." htmlFor="b-acno" error={errors.accountNo}>
                      <Input id="b-acno" value={payment.accountNo} onChange={(event) => setPayment({ ...payment, accountNo: event.target.value })} />
                    </Field>
                  </>
                ) : (
                  <Field label="Sent from (number)" htmlFor="b-from" error={errors.senderPhone}>
                    <Input id="b-from" type="tel" value={payment.senderPhone} onChange={(event) => setPayment({ ...payment, senderPhone: event.target.value })} />
                  </Field>
                )}
              </div>
                </>
              )}
            </div>
          </>
        ) : null}
      </FormModal>
    </>
  );
}
