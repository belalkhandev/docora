import { Head, Link } from "@inertiajs/react";
import { Check, CircleCheck, ShieldCheck, UserRound } from "lucide-react";
import { useMemo, useState, useTransition } from "react";
import { submitPayment } from "@/actions/billing";
import { InvoicesTable } from "@/components/billing/invoices-table";
import { PaymentPanel, type PaymentLine } from "@/components/billing/payment-panel";
import { PlanCards } from "@/components/billing/plan-cards";
import { RenewModal } from "@/components/billing/renew-modal";
import { StatusHero } from "@/components/billing/status-hero";
import { TermPicker } from "@/components/billing/term-picker";
import { PageHeader } from "@/components/layout/page-header";
import { buttonStyles } from "@/components/ui/button";
import { Card, CardHeader } from "@/components/ui/card";
import { routes } from "@/config/site";
import { formatTaka, monthsLabel, newPayment, offLabel, paymentReady } from "@/lib/billing";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import type { ActionResult } from "@/types/api";
import type { BillingAccess, BillingFeatureKey, BillingInvoice, BillingPrices, PaymentForm } from "@/types/billing";

interface Props {
  access: BillingAccess;
  gaps: string[];
  prices: BillingPrices;
  methods: string[];
  accounts: Record<string, string>;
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

function Setup({ prices, methods, accounts }: Pick<Props, "prices" | "methods" | "accounts">) {
  const [features, setFeatures] = useState<BillingFeatureKey[]>(["appointments"]);
  const [months, setMonths] = useState(3);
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
      setResult(await toastAction(submitPayment(billed, months, form), "Sending payment…"));
    });
  }

  return (
    <div className="space-y-6">
      <Banner tone="brand">
        <strong>Your profile is complete.</strong> Pay the profile fee and it goes to our team for review.
      </Banner>

      <Card>
        <CardHeader title="Choose what you need" description="The profile fee is always included. Add monthly tools now or later from this page." />
        <div className="space-y-5 px-5 py-6 sm:px-7">
          <div className="flex items-center gap-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand-800">
              <UserRound className="h-[22px] w-[22px]" />
            </span>
            <div className="min-w-0 flex-1">
              <p className="text-[15px] font-bold text-slate-900">
                Doctor profile <span className="ml-1.5 rounded-md bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-800">Required</span>
              </p>
              <p className="mt-0.5 text-sm text-slate-500">Public page, search listing, chambers and patient reviews. {prices.profileTerm === "yearly" ? "Renewed every year." : "Yours for life."}</p>
            </div>
            <div className="text-right">
              {offLabel(prices.original.profile, prices.profile) ? (
                <p className="text-xs">
                  <span className="mr-1.5 text-slate-400 line-through">{formatTaka(prices.original.profile)}</span>
                  <span className="rounded-full bg-[#E11D48] px-2.5 py-1 text-xs font-extrabold text-white shadow-sm">{offLabel(prices.original.profile, prices.profile)}</span>
                </p>
              ) : null}
              <p className="text-lg font-extrabold text-slate-900">{formatTaka(prices.profile)}</p>
              <p className="text-xs text-slate-500">{prices.profileTerm === "yearly" ? "per year" : "one time"}</p>
            </div>
          </div>

          <div className="grid gap-4 md:grid-cols-2">
            {offers.map((offer) => {
              const included = offer.key === "appointments" && features.includes("prescriptions");
              const on = features.includes(offer.key) || included;

              return (
                <button
                  key={offer.key}
                  type="button"
                  aria-pressed={on}
                  disabled={included}
                  onClick={() => toggle(offer.key)}
                  className={cn(
                    "relative flex flex-col overflow-hidden rounded-xl border-2 p-5 text-left transition-colors",
                    on ? "border-brand-600 bg-brand-50" : "border-slate-200 bg-white hover:border-slate-300",
                  )}
                >
                  {!included && offLabel(prices.original[offer.key], prices[offer.key]) ? (
                    <span className="absolute -right-11 top-5 w-40 rotate-45 bg-[#E11D48] py-1.5 text-center text-sm font-extrabold uppercase tracking-wide text-white shadow">
                      {offLabel(prices.original[offer.key], prices[offer.key])}
                    </span>
                  ) : null}
                  <span className="flex items-start justify-between gap-3">
                    <span>
                      <span className="block text-base font-bold text-slate-900">{offer.name}</span>
                      <span className="mt-0.5 block text-sm text-slate-500">{offer.pitch}</span>
                    </span>
                    <span className={cn("flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2", on ? "border-brand-700 bg-brand-700 text-white" : "border-slate-300 bg-white text-white")}>
                      <Check className="h-3.5 w-3.5" strokeWidth={3.2} />
                    </span>
                  </span>
                  <span className="mt-4 flex items-baseline gap-1">
                    {!included && offLabel(prices.original[offer.key], prices[offer.key]) ? <span className="text-base text-slate-400 line-through">{formatTaka(prices.original[offer.key])}</span> : null}
                    <span className="text-[26px] font-extrabold text-slate-900">{included ? "Included" : formatTaka(prices[offer.key])}</span>
                    <span className="text-sm text-slate-500">{included ? "with Prescriptions" : "per month"}</span>
                  </span>
                  <span className="mt-3.5 space-y-2">
                    {offer.bullets.map((bullet) => (
                      <span key={bullet} className="flex items-start gap-2 text-sm text-slate-700">
                        <Check className="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" strokeWidth={2.4} />
                        {bullet}
                      </span>
                    ))}
                  </span>
                </button>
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
        </div>
      </Card>

      <Card className="overflow-hidden">
        <div className="px-5 pt-5 sm:px-7">
          <h2 className="text-lg font-bold text-slate-900">Pay and confirm</h2>
          <p className="mt-1 text-sm text-slate-500">Send the money, then enter the transaction ID so we can match your payment.</p>
        </div>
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
            submitLabel={`Send payment · ${formatTaka(total)}`}
            pending={isPending}
            disabled={!paymentReady(form)}
            onSubmit={send}
          />
        </div>
      </Card>
    </div>
  );
}

export default function BillingIndex({ access, gaps, prices, methods, accounts, pendingInvoice, invoices }: Props) {
  const [renew, setRenew] = useState<{ open: boolean; feature: BillingFeatureKey | null }>({ open: false, feature: null });
  const latest = invoices.find((invoice) => invoice.id === pendingInvoice) ?? invoices.find((invoice) => invoice.status === "paid") ?? null;

  return (
    <>
      <Head title="Billing · Dashboard" />
      <PageHeader title="Billing and plan" />

      {access.stage === "profile" ? (
        <section className="rounded-xl border border-brand-200 bg-brand-50 px-6 py-5">
          <p className="text-base font-bold text-brand-900">Complete your profile first</p>
          <p className="mt-1 text-sm text-brand-800">Fill in the missing details below. You can pay for your profile once everything is filled in.</p>
          <ul className="mt-3 list-inside list-disc text-sm text-brand-900">
            {gaps.map((gap) => (
              <li key={gap}>{gap}</li>
            ))}
          </ul>
          <Link href={routes.dashboardProfile} className={buttonStyles({ className: "mt-4" })}>
            Complete profile
          </Link>
        </section>
      ) : null}

      {access.stage === "payment" ? <Setup prices={prices} methods={methods} accounts={accounts} /> : null}

      {access.stage === "verifying" ? <StatusHero mode="verifying" invoice={latest} /> : null}
      {access.stage === "review" ? <StatusHero mode="review" invoice={latest} /> : null}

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
        </div>
      ) : null}
    </>
  );
}
