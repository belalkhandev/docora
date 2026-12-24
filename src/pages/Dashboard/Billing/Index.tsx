import { Head, Link } from "@inertiajs/react";
import { Check, CircleCheck, ShieldCheck } from "lucide-react";
import { useMemo, useState, useTransition } from "react";
import { submitPayment } from "@/actions/billing";
import { FreeMonthOfferNote, FreeMonthStatus, StartFreeMonth } from "@/components/billing/free-month";
import { InvoicesTable } from "@/components/billing/invoices-table";
import { PaymentPanel, type PaymentLine } from "@/components/billing/payment-panel";
import { PlanCards } from "@/components/billing/plan-cards";
import { RenewModal } from "@/components/billing/renew-modal";
import { StatusHero } from "@/components/billing/status-hero";
import { TermPicker } from "@/components/billing/term-picker";
import { PageHeader } from "@/components/layout/page-header";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardHeader } from "@/components/ui/card";
import { routes } from "@/config/site";
import { formatTaka, monthsLabel, newPayment, offLabel, payLabel, paymentReady } from "@/lib/billing";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import type { ActionResult } from "@/types/api";
import type { BillingAccess, BillingFeatureKey, BillingInvoice, BillingPrices, PaymentForm } from "@/types/billing";

type PaymentNotice = "paid" | "review" | "checking" | "unpaid";

const notices: Record<PaymentNotice, { good: boolean; title: string; body: string }> = {
  paid: { good: true, title: "Payment received.", body: "Thank you. Your invoice is ready and your plan is updated." },
  review: { good: false, title: "Payment received, but the amount is different.", body: "Our team is checking it and will update your plan." },
  checking: { good: false, title: "We are still confirming your payment.", body: "This page updates once EPS confirms it, usually within a few minutes. Please do not pay again." },
  unpaid: { good: false, title: "The payment was not completed.", body: "You can try again. If money left your account, wait a few minutes: we keep checking with EPS." },
};

interface Props {
  access: BillingAccess;
  gaps: string[];
  prices: BillingPrices;
  methods: string[];
  accounts: Record<string, string>;
  paymentNotice: PaymentNotice | null;
  pendingInvoice: number | null;
  invoices: BillingInvoice[];
}

const offers: { key: BillingFeatureKey; name: string; pitch: string; bullets: string[] }[] = [
  {
    key: "appointments",
    name: "Appointments",
    pitch: "Take bookings and run every serial.",
    bullets: ["Online booking from your profile", "Serials, session limits and off days", "Assistant accounts for your chambers"],
  },
  {
    key: "prescriptions",
    name: "Prescriptions + Appointments",
    pitch: "Write and print on web or desktop, and take bookings too.",
    bullets: ["Appointments included, no extra charge", "Templates and your own print layout", "Desktop app that works offline", "Patient history and follow-ups"],
  },
];

const cards: { key: "profile" | BillingFeatureKey; name: string; pitch: string; bullets: string[] }[] = [
  {
    key: "profile",
    name: "Doctor profile",
    pitch: "Your public page in the directory.",
    bullets: ["Public page and search listing", "Chambers, visiting hours and fees", "Patient reviews"],
  },
  ...offers,
];

function Banner({ tone, children }: { tone: "brand" | "success"; children: React.ReactNode }) {
  return (
    <section
      className={cn(
        "flex items-center gap-4 rounded-xl border px-5 py-4",
        tone === "brand" ? "border-brand-200 bg-brand-50 text-brand-900" : "border-emerald-200 bg-emerald-50 text-emerald-900",
      )}
    >
      <span className={cn("flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-white", tone === "brand" ? "bg-brand-700" : "bg-emerald-700")}>
        <Check className="h-[18px] w-[18px]" strokeWidth={3} />
      </span>
      <div className="min-w-0 flex-1 text-[15px]">{children}</div>
    </section>
  );
}

interface Intro {
  title: string;
  body: string;
}

const defaultIntro: Intro = { title: "Your profile is complete.", body: "Pay the profile fee and it goes to our team for review." };

function Setup({ prices, methods, accounts, intro = defaultIntro }: Pick<Props, "prices" | "methods" | "accounts"> & { intro?: Intro }) {
  const [features, setFeatures] = useState<BillingFeatureKey[]>(["appointments"]);
  const [months, setMonths] = useState(1);
  const [step, setStep] = useState<1 | 2>(1);
  const [form, setForm] = useState<PaymentForm>(() => newPayment(methods[0] ?? "bkash"));
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  const billed = features.includes("prescriptions") ? features.filter((key) => key !== "appointments") : features;
  const monthly = billed.reduce((sum, key) => sum + prices[key], 0);
  const lines = useMemo<PaymentLine[]>(
    () => [
      { label: prices.profileTerm === "yearly" ? "Doctor profile (yearly)" : "Doctor profile", amount: prices.profile },
      ...offers.filter((offer) => billed.includes(offer.key)).map((offer) => ({ label: `${offer.name} × ${monthsLabel(months)}`, amount: prices[offer.key] * months })),
    ],
    [billed, months, prices],
  );
  const total = lines.reduce((sum, line) => sum + line.amount, 0);

  function toggle(key: BillingFeatureKey) {
    setFeatures((current) => (current.includes(key) ? current.filter((item) => item !== key) : [...current, key]));
  }

  function send() {
    startTransition(async () => {
      setResult(await toastAction(submitPayment(billed, months, form), form.method === "eps" ? "Opening the payment page…" : "Sending payment…"));
    });
  }

  return (
    <div className="space-y-6">
      <Banner tone="brand">
        <strong>{intro.title}</strong> {intro.body}
      </Banner>

      <ol className="flex items-center gap-3 text-sm font-semibold" aria-label="Steps">
        {["Choose your plan", "Pay and confirm"].map((label, index) => {
          const number = index + 1;
          const reached = step >= number;

          return (
            <li key={label} className="flex items-center gap-2">
              <span className={cn("flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold", reached ? "bg-brand-700 text-white" : "bg-slate-200 text-slate-500")}>{number}</span>
              <span className={reached ? "text-slate-900" : "text-slate-500"}>{label}</span>
              {number < 2 ? <span className="mx-1 h-px w-8 bg-slate-300" aria-hidden /> : null}
            </li>
          );
        })}
      </ol>

      {step === 1 ? (
      <Card>
        <CardHeader title="Choose what you need" description="The profile is always included. Tick the monthly tools you want now, or add them later from this page." />
        <div className="space-y-5 px-5 py-6 sm:px-7">
          <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {cards.map((card) => {
              const required = card.key === "profile";
              const included = card.key === "appointments" && features.includes("prescriptions");
              const on = required || included || (card.key !== "profile" && features.includes(card.key));
              const price = card.key === "profile" ? prices.profile : prices[card.key];
              const original = card.key === "profile" ? prices.original.profile : prices.original[card.key];
              const off = !included ? offLabel(original, price) : null;
              const period = card.key === "profile" ? (prices.profileTerm === "yearly" ? "per year" : "one time") : included ? "with Prescriptions" : "per month";

              return (
                <label
                  key={card.key}
                  className={cn(
                    "relative flex gap-3.5 overflow-hidden rounded-xl border-2 p-5 transition-colors",
                    required || included ? "cursor-default" : "cursor-pointer",
                    on ? "border-brand-600 bg-brand-50" : "border-slate-200 bg-white hover:border-slate-300",
                  )}
                >
                  {off ? (
                    <span className="absolute -right-11 top-5 w-40 rotate-45 bg-[#E11D48] py-1.5 text-center text-sm font-bold uppercase tracking-wide text-white shadow">{off}</span>
                  ) : null}
                  <input
                    type="checkbox"
                    checked={on}
                    disabled={required || included}
                    onChange={() => (card.key === "profile" ? undefined : toggle(card.key))}
                    className="mt-1 h-5 w-5 shrink-0 rounded border-slate-300 accent-brand-700"
                  />
                  <span className="flex min-w-0 flex-1 flex-col">
                    <span className="block pr-6 text-base font-bold text-slate-900">
                      {card.name}
                      {required ? <span className="ml-2 rounded-md bg-brand-100 px-2 py-0.5 align-middle text-xs font-semibold text-brand-800">Required</span> : null}
                    </span>
                    <span className="mt-0.5 block text-sm text-slate-500">{card.pitch}</span>
                    <span className="mt-4 flex flex-wrap items-baseline gap-x-1.5">
                      {off ? <span className="text-base text-slate-400 line-through">{formatTaka(original)}</span> : null}
                      <span className="text-[26px] font-bold text-slate-900">{included ? "Included" : formatTaka(price)}</span>
                      <span className="text-sm text-slate-500">{period}</span>
                    </span>
                    <span className="mt-3.5 space-y-2">
                      {card.bullets.map((bullet) => (
                        <span key={bullet} className="flex items-start gap-2 text-sm text-slate-700">
                          <Check className="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" strokeWidth={2.4} />
                          {bullet}
                        </span>
                      ))}
                      {card.key === "profile" ? (
                        <span className="flex items-start gap-2 text-sm text-slate-700">
                          <Check className="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" strokeWidth={2.4} />
                          {prices.profileTerm === "yearly" ? "Renewed every year" : "Yours for life"}
                        </span>
                      ) : null}
                    </span>
                  </span>
                </label>
              );
            })}
          </div>
          {errors.features ? <p className="text-sm text-rose-600">{errors.features}</p> : null}

          <div className="space-y-3.5 border-t border-slate-100 pt-5">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
              <h3 className="text-[15px] font-bold text-slate-900">How long do you want to pay for?</h3>
              <p className="text-sm text-slate-500">{monthly > 0 ? "Monthly tools are paid in advance." : "Pick a monthly plan above to see prices."}</p>
            </div>
            <TermPicker months={months} onChange={setMonths} monthly={monthly} max={prices.maxMonths} />
          </div>

          <div className="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-5">
            <div>
              <p className="text-sm text-slate-500">Total to pay now</p>
              <p className="text-2xl font-bold text-slate-900">{formatTaka(total)}</p>
            </div>
            <Button type="button" onClick={() => setStep(2)} className="h-11 px-7 text-[15px] font-bold">
              Continue to payment
            </Button>
          </div>
        </div>
      </Card>
      ) : (
      <Card className="overflow-hidden">
        <div className="flex flex-wrap items-start justify-between gap-3 px-5 pt-5 sm:px-7">
          <div>
            <h2 className="text-lg font-bold text-slate-900">Pay and confirm</h2>
            <p className="mt-1 text-sm text-slate-500">{form.method === "eps" ? "Pay securely online by card, bKash, Nagad and more." : "Send the money, then enter the transaction ID so we can match your payment."}</p>
          </div>
          <button type="button" onClick={() => setStep(1)} className="text-sm font-semibold text-brand-700 hover:underline">
            ← Change plan
          </button>
        </div>
        {errors.features ? <p className="px-5 pt-3 text-sm text-rose-600 sm:px-7">{errors.features}</p> : null}
        <div className="mt-4">
          <PaymentPanel
            variant="split"
            methods={methods}
            accounts={accounts}
            form={form}
            onChange={(patch) => setForm((current) => ({ ...current, ...patch }))}
            errors={errors}
            total={total}
            lines={lines}
            submitLabel={payLabel(form.method, total)}
            pending={isPending}
            disabled={!paymentReady(form)}
            onSubmit={send}
          />
        </div>
      </Card>
      )}
    </div>
  );
}

export default function BillingIndex({ access, gaps, prices, methods, accounts, paymentNotice, pendingInvoice, invoices }: Props) {
  const [renew, setRenew] = useState<{ open: boolean; feature: BillingFeatureKey | null }>({ open: false, feature: null });
  const latest = invoices.find((invoice) => invoice.id === pendingInvoice) ?? invoices.find((invoice) => invoice.status === "paid") ?? null;
  const trial = access.trial;
  const trialOwing = trial.status !== "none" && trial.feeOwed;
  const payNow: Intro = trialOwing
    ? trial.status === "ended"
      ? { title: "Pay to continue.", body: "Choose your plan below. The profile fee is included." }
      : { title: "Prefer to pay?", body: "You can pay at any time. Paid months are added after your free month, so no free day is lost." }
    : { title: "Prefer to pay now?", body: "Pay the profile fee and it goes to our team for review." };
  const waiting = pendingInvoice ? (
    <section className="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
      <ShieldCheck className="h-5 w-5 shrink-0" />
      Your payment is waiting for review. Your access stays open meanwhile.
    </section>
  ) : (
    <Setup prices={prices} methods={methods} accounts={accounts} intro={payNow} />
  );

  return (
    <>
      <Head title="Billing · Dashboard" />
      <PageHeader title="Billing and plan" />

      {paymentNotice ? (
        <section role="status" className={cn("mb-6 rounded-xl border px-5 py-4 text-[15px]", notices[paymentNotice].good ? "border-emerald-200 bg-emerald-50 text-emerald-900" : "border-amber-200 bg-amber-50 text-amber-900")}>
          <strong>{notices[paymentNotice].title}</strong> {notices[paymentNotice].body}
        </section>
      ) : null}

      {access.stage === "profile" ? (
        <section className="rounded-xl border border-brand-200 bg-brand-50 px-6 py-5">
          <p className="text-base font-bold text-brand-900">Complete your profile first</p>
          <p className="mt-1 text-sm text-brand-800">Fill in the missing details below. You can pay for your profile once everything is filled in.</p>
          <ul className="mt-3 list-inside list-disc text-sm text-brand-900">
            {gaps.map((gap) => (
              <li key={gap}>{gap}</li>
            ))}
          </ul>
          {trial.eligible ? <FreeMonthOfferNote trial={trial} /> : null}
          <Link href={routes.dashboardProfile} className={buttonStyles({ className: "mt-4" })}>
            Complete profile
          </Link>
        </section>
      ) : null}

      {access.stage === "payment" ? (
        <div className="space-y-6">
          {trial.eligible ? <StartFreeMonth trial={trial} /> : null}
          {trial.status === "ended" ? <FreeMonthStatus trial={trial} /> : null}
          <Setup prices={prices} methods={methods} accounts={accounts} intro={trial.eligible || trial.status === "ended" ? payNow : defaultIntro} />
        </div>
      ) : null}

      {access.stage === "verifying" ? <StatusHero mode="verifying" invoice={latest} /> : null}
      {access.stage === "review" && trial.status !== "pending" ? <StatusHero mode="review" invoice={latest} /> : null}
      {access.stage === "review" && trial.status === "pending" ? (
        <div className="space-y-6">
          <FreeMonthStatus trial={trial} />
          {waiting}
        </div>
      ) : null}

      {access.stage === "suspended" ? (
        <section className="rounded-xl border border-rose-200 bg-rose-50 px-6 py-5">
          <p className="text-base font-bold text-rose-900">Your account is suspended</p>
          <p className="mt-1 text-sm text-rose-800">Please contact support to restore your profile.</p>
        </section>
      ) : null}

      {access.stage === "active" ? (
        <div className="space-y-6">
          <Banner tone="success">
            <span className="flex items-center gap-1.5 font-bold">
              <CircleCheck className="h-4 w-4" /> Your profile is live
            </span>
            <span className="text-sm">Manage your monthly plans and see every payment here.</span>
          </Banner>

          {trialOwing ? (
            <>
              <FreeMonthStatus trial={trial} />
              {waiting}
              <InvoicesTable invoices={invoices} />
            </>
          ) : (
            <>
              {pendingInvoice ? (
                <section className="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                  <ShieldCheck className="h-5 w-5 shrink-0" />
                  Your last payment is waiting for review. You can renew again once it is confirmed.
                </section>
              ) : null}

              <PlanCards access={access} prices={prices} disabled={Boolean(pendingInvoice)} onRenew={(feature) => setRenew({ open: true, feature })} />
              <InvoicesTable invoices={invoices} />
              <RenewModal
                open={renew.open}
                initial={renew.feature}
                onClose={() => setRenew({ open: false, feature: null })}
                access={access}
                prices={prices}
                methods={methods}
                accounts={accounts}
              />
            </>
          )}
        </div>
      ) : null}
    </>
  );
}
