import { Head } from "@inertiajs/react";
import { useState, useTransition, type FormEvent } from "react";
import { payOnline } from "@/actions/billing";
import { requestSmsPurchase } from "@/actions/sms";
import { EpsNote } from "@/components/billing/eps-note";
import { PaymentNoticeBanner, type PaymentNotice } from "@/components/billing/payment-notice";
import { PageHeader } from "@/components/layout/page-header";
import { SmsMenu } from "@/components/sms/sms-menu";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { methodLabel } from "@/lib/billing";
import { formatSmsTime, formatTaka } from "@/lib/sms";
import { useSmsPanel } from "@/lib/sms-paths";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";
import type { SmsAccount, SmsPurchaseRow } from "@/types/sms";

interface Props {
  account: SmsAccount;
  minPurchase: number;
  paymentNote: string;
  methods: string[];
  paymentNotice: PaymentNotice | null;
  purchases: SmsPurchaseRow[];
}

const statusTone = { pending: "warning", approved: "success", rejected: "danger" } as const;

const statusLabel = { pending: "Waiting for review", approved: "Added to balance", rejected: "Rejected" } as const;

export default function SmsBuy({ account, minPurchase, paymentNote, methods, paymentNotice, purchases }: Props) {
  const { paths, suffix } = useSmsPanel();
  const [amount, setAmount] = useState(String(Math.max(minPurchase, 500)));
  const [method, setMethod] = useState(methods[0] ?? "bkash");
  const [reference, setReference] = useState("");
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};
  const online = method === "eps";
  const value = Number(amount) || 0;
  const rate = account.rates[account.type];

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const response = await toastAction(
        online ? payOnline(`${paths.buy}/online`, { amount: value }) : requestSmsPurchase(paths.buy, value, method, reference.trim()),
        online ? "Opening the payment page…" : "Sending request…",
      );
      setResult(response);
      if (response.ok) setReference("");
    });
  }

  return (
    <>
      <Head title={`Buy SMS · ${suffix}`} />
      <PageHeader title="Buy SMS" actions={<SmsMenu />} />
      <PaymentNoticeBanner notice={paymentNotice} paid="The credit is in your SMS balance." />
      <div className="grid gap-5 lg:grid-cols-[24rem_1fr] lg:items-start">
        <Card>
          <CardHeader title="Add SMS credit" description={`Current balance ${formatTaka(account.balance)}`} />
          <CardBody>
            <form onSubmit={handleSubmit} className="space-y-4">
              <Field
                label="Amount (BDT)"
                htmlFor="sms-amount"
                error={errors.amount}
                hint={`Minimum ${formatTaka(minPurchase)}. ${rate > 0 ? `About ${Math.floor(value / rate).toLocaleString("en")} SMS parts at ${formatTaka(rate)} each.` : ""}`}
              >
                <Input
                  id="sms-amount"
                  type="number"
                  inputMode="numeric"
                  min={minPurchase}
                  step="1"
                  required
                  value={amount}
                  onChange={(event) => setAmount(event.target.value)}
                  aria-invalid={Boolean(errors.amount)}
                />
              </Field>
              <Field label="Pay with" htmlFor="sms-method" error={errors.method}>
                <Select id="sms-method" value={method} onChange={(event) => setMethod(event.target.value)}>
                  {methods.map((item) => (
                    <option key={item} value={item}>
                      {methodLabel[item] ?? item}
                    </option>
                  ))}
                </Select>
              </Field>
              {online ? (
                <EpsNote />
              ) : (
                <>
                  <div className="rounded-md bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <p className="font-semibold text-slate-900">How to pay</p>
                    <p className="mt-1 whitespace-pre-line">
                      {paymentNote || "Pay the amount to Docora, then enter the transaction ID below. We add the credit after checking the payment."}
                    </p>
                  </div>
                  <Field label="Transaction ID" htmlFor="sms-reference" error={errors.transactionRef} hint="The ID from your payment confirmation message.">
                    <Input
                      id="sms-reference"
                      required
                      minLength={4}
                      maxLength={60}
                      value={reference}
                      onChange={(event) => setReference(event.target.value)}
                      aria-invalid={Boolean(errors.transactionRef)}
                    />
                  </Field>
                </>
              )}
              <Button type="submit" disabled={isPending} className="w-full">
                {online ? "Pay now" : "Send purchase request"}
              </Button>
            </form>
          </CardBody>
        </Card>

        <Card>
          <CardHeader title="Purchase history" description="Your latest credit requests." />
          {purchases.length === 0 ? (
            <p className="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">You have not bought SMS credit yet.</p>
          ) : (
            <ul className="divide-y divide-slate-100">
              {purchases.map((purchase) => (
                <li key={purchase.id} className="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                  <div>
                    <p className="text-sm font-semibold tabular-nums text-slate-900">{formatTaka(purchase.amount)}</p>
                    <p className="text-xs text-slate-500">
                      {methodLabel[purchase.method] ?? purchase.method} · {purchase.reference} · {formatSmsTime(purchase.createdAt)}
                    </p>
                    {purchase.note ? <p className="mt-0.5 text-xs text-slate-600">{purchase.note}</p> : null}
                  </div>
                  <Badge tone={statusTone[purchase.status]}>{statusLabel[purchase.status]}</Badge>
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>
    </>
  );
}
