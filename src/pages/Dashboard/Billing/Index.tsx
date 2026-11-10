import { Head, Link } from "@inertiajs/react";
import { useMemo, useState, useTransition, type FormEvent } from "react";
import { submitPayment } from "@/actions/billing";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";
import type { BillingAccess, BillingInvoice, BillingPrices, BillingStage } from "@/types/billing";

interface Props {
  access: BillingAccess;
  gaps: string[];
  prices: BillingPrices;
  methods: string[];
  paymentNote: string;
  pendingInvoice: number | null;
  invoices: BillingInvoice[];
}

const methodLabel: Record<string, string> = { bkash: "bKash", nagad: "Nagad", bank: "Bank transfer" };

const statusTone = { pending: "warning", paid: "success", rejected: "danger" } as const;
const statusLabel = { pending: "Waiting for review", paid: "Paid", rejected: "Rejected" } as const;

const stageCopy: Record<BillingStage, { title: string; body: string }> = {
  profile: {
    title: "Complete your profile first",
    body: "Fill in the missing details below. You can pay for your profile once everything is filled in.",
  },
  payment: {
    title: "Pay the profile fee to continue",
    body: "Choose the features you need and send your payment. Our team reviews your payment and your BMDC details before your profile goes live.",
  },
  verifying: {
    title: "We are checking your payment",
    body: "Your payment is waiting for review. You will get access as soon as it is confirmed.",
  },
  review: {
    title: "Your profile is under review",
    body: "Payment received. Our team is checking your BMDC registration and details. Your profile and features open once it is approved.",
  },
  suspended: {
    title: "Your account is suspended",
    body: "Please contact support to restore your profile.",
  },
  active: { title: "Your account is active", body: "Manage your subscriptions and view your invoices here." },
};

function formatDay(iso: string | null) {
  return iso ? new Date(iso).toLocaleDateString("en", { day: "numeric", month: "short", year: "numeric" }) : "";
}

export default function BillingIndex({ access, gaps, prices, methods, paymentNote, pendingInvoice, invoices }: Props) {
  const [features, setFeatures] = useState<string[]>(access.profilePaid ? [] : ["appointments"]);
  const [months, setMonths] = useState(1);
  const [method, setMethod] = useState(methods[0] ?? "bkash");
  const [reference, setReference] = useState("");
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};
  const first = !access.profilePaid;
  const canPay = pendingInvoice === null && (access.stage === "payment" || access.stage === "review" || access.stage === "active");
  const copy = stageCopy[access.stage];

  const lines = useMemo(() => {
    const rows: { label: string; amount: number }[] = [];
    if (first) rows.push({ label: "Doctor profile (one time)", amount: prices.profile });
    if (features.includes("appointments")) rows.push({ label: `Appointments × ${months} mo`, amount: prices.appointments * months });
    if (features.includes("prescriptions")) rows.push({ label: `Prescription writing × ${months} mo`, amount: prices.prescriptions * months });
    return rows;
  }, [features, first, months, prices]);

  const total = lines.reduce((sum, line) => sum + line.amount, 0);

  function toggle(key: string, on: boolean) {
    setFeatures((current) => (on ? [...current, key] : current.filter((item) => item !== key)));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const response = await toastAction(submitPayment(features, months, method, reference.trim()), "Sending payment…");
      setResult(response);
      if (response.ok) setReference("");
    });
  }

  const featureRows = [
    { key: "appointments" as const, name: "Appointments", price: prices.appointments, text: "Online booking, serials and patient notices." },
    { key: "prescriptions" as const, name: "Prescription writing", price: prices.prescriptions, text: "Web, desktop and offline prescriptions." },
  ];

  return (
    <>
      <Head title="Billing · Dashboard" />
      <PageHeader title="Billing and plan" />

      <div className="mb-5 rounded-lg border border-brand-200 bg-brand-50 px-5 py-4">
        <p className="font-semibold text-brand-900">{copy.title}</p>
        <p className="mt-1 text-sm text-brand-800">{copy.body}</p>
        {access.stage === "profile" ? (
          <>
            <ul className="mt-3 list-inside list-disc text-sm text-brand-900">
              {gaps.map((gap) => (
                <li key={gap}>{gap}</li>
              ))}
            </ul>
            <Link href={routes.dashboardProfile} className={buttonStyles({ className: "mt-4" })}>
              Complete profile
            </Link>
          </>
        ) : null}
      </div>

      <div className="grid gap-5 lg:grid-cols-[26rem_1fr] lg:items-start">
        {canPay ? (
          <Card>
            <CardHeader
              title={first ? "Choose features and pay" : "Renew or add a feature"}
              description="Monthly features are paid in advance. Pick how many months to pay for."
            />
            <CardBody>
              <form onSubmit={handleSubmit} className="space-y-4">
                {featureRows.map((row) => (
                  <div key={row.key} className="flex items-start justify-between gap-4 rounded-md border border-slate-200 px-4 py-3">
                    <div>
                      <p className="text-sm font-semibold text-slate-900">
                        {row.name} · {formatTaka(row.price)}/month
                      </p>
                      <p className="text-xs text-slate-500">{row.text}</p>
                      {access.features[row.key].until ? (
                        <p className="mt-1 text-xs text-slate-600">
                          {access.features[row.key].active ? "Active until" : "Ended on"} {formatDay(access.features[row.key].until)}
                        </p>
                      ) : null}
                    </div>
                    <Switch label={row.name} checked={features.includes(row.key)} onChange={(on) => toggle(row.key, on)} />
                  </div>
                ))}
                {errors.features ? <p className="text-sm text-rose-600">{errors.features}</p> : null}

                <Field label="Months to pay for" htmlFor="bill-months" error={errors.months}>
                  <Select id="bill-months" value={String(months)} onChange={(event) => setMonths(Number(event.target.value))}>
                    {Array.from({ length: prices.maxMonths }, (_, index) => index + 1).map((count) => (
                      <option key={count} value={count}>
                        {count} {count === 1 ? "month" : "months"}
                      </option>
                    ))}
                  </Select>
                </Field>

                <dl className="divide-y divide-slate-100 rounded-md bg-slate-50 px-4 text-sm">
                  {lines.map((line) => (
                    <div key={line.label} className="flex justify-between py-2">
                      <dt className="text-slate-600">{line.label}</dt>
                      <dd className="tabular-nums text-slate-900">{formatTaka(line.amount)}</dd>
                    </div>
                  ))}
                  <div className="flex justify-between py-2 font-semibold">
                    <dt>Total</dt>
                    <dd className="tabular-nums">{formatTaka(total)}</dd>
                  </div>
                </dl>

                <div className="rounded-md bg-slate-50 px-4 py-3 text-sm text-slate-700">
                  <p className="font-semibold text-slate-900">How to pay</p>
                  <p className="mt-1 whitespace-pre-line">{paymentNote}</p>
                </div>

                <Field label="Paid with" htmlFor="bill-method" error={errors.method}>
                  <Select id="bill-method" value={method} onChange={(event) => setMethod(event.target.value)}>
                    {methods.map((item) => (
                      <option key={item} value={item}>
                        {methodLabel[item] ?? item}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="Transaction ID" htmlFor="bill-ref" error={errors.transactionRef} hint="The ID from your payment confirmation message.">
                  <Input
                    id="bill-ref"
                    required
                    minLength={4}
                    maxLength={60}
                    value={reference}
                    onChange={(event) => setReference(event.target.value)}
                    aria-invalid={Boolean(errors.transactionRef)}
                  />
                </Field>
                <Button type="submit" disabled={isPending || lines.length === 0} className="w-full">
                  Send payment
                </Button>
              </form>
            </CardBody>
          </Card>
        ) : null}

        <Card className={canPay ? "" : "lg:col-span-2"}>
          <CardHeader title="Invoices" description="Your payments and their review status." />
          {invoices.length === 0 ? (
            <p className="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">No invoices yet.</p>
          ) : (
            <ul className="divide-y divide-slate-100">
              {invoices.map((invoice) => (
                <li key={invoice.id} className="flex flex-wrap items-start justify-between gap-3 px-5 py-3.5 sm:px-6">
                  <div>
                    <p className="text-sm font-semibold text-slate-900">
                      {invoice.number} · <span className="tabular-nums">{formatTaka(invoice.total)}</span>
                    </p>
                    <p className="text-xs text-slate-500">{invoice.items.map((item) => item.label).join(", ")}</p>
                    <p className="text-xs text-slate-500">
                      {methodLabel[invoice.method] ?? invoice.method} · {invoice.reference} · {formatInvoiceTime(invoice.createdAt)}
                    </p>
                    {invoice.note ? <p className="mt-0.5 text-xs text-slate-600">{invoice.note}</p> : null}
                  </div>
                  <Badge tone={statusTone[invoice.status]}>{statusLabel[invoice.status]}</Badge>
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>
    </>
  );
}
