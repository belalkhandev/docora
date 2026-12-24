"use client";

import { Check } from "lucide-react";
import { useEffect, useState, useTransition } from "react";
import { submitPayment } from "@/actions/billing";
import { PaymentPanel } from "@/components/billing/payment-panel";
import { TermPicker } from "@/components/billing/term-picker";
import { Button, buttonStyles } from "@/components/ui/button";
import { Modal } from "@/components/ui/modal";
import { formatDay, formatTaka, monthsLabel, newPayment, paymentReady } from "@/lib/billing";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import type { ActionResult } from "@/types/api";
import type { BillingAccess, BillingFeatureKey, BillingPrices, PaymentForm } from "@/types/billing";

interface RenewModalProps {
  open: boolean;
  initial: BillingFeatureKey | null;
  onClose: () => void;
  access: BillingAccess;
  prices: BillingPrices;
  methods: string[];
  accounts: Record<string, string>;
}

const names: Record<BillingFeatureKey, string> = { appointments: "Appointments", prescriptions: "Prescriptions + Appointments" };
const order: BillingFeatureKey[] = ["appointments", "prescriptions"];

function statusText(access: BillingAccess, key: BillingFeatureKey) {
  const feature = access.features[key];

  if (feature.state === "none") return "Not subscribed";
  if (feature.state === "active") return `Active until ${formatDay(feature.until)} · renewal opens ${formatDay(feature.opensOn)}`;
  if (feature.state === "ending") return `Ends ${formatDay(feature.until)} · ${feature.daysLeft} ${feature.daysLeft === 1 ? "day" : "days"} left`;
  if (feature.state === "grace") return `Ended ${formatDay(feature.until)} · usable until ${formatDay(feature.graceEndsOn)}`;

  return `Locked since ${formatDay(feature.graceEndsOn)}`;
}

export function RenewModal({ open, initial, onClose, access, prices, methods, accounts }: RenewModalProps) {
  const [picked, setPicked] = useState<BillingFeatureKey[]>([]);
  const [months, setMonths] = useState(1);
  const [form, setForm] = useState<PaymentForm>(() => newPayment(methods[0] ?? "bkash"));
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  useEffect(() => {
    if (!open) return;
    setPicked(initial && access.features[initial].renewable ? [initial] : order.filter((key) => access.features[key].renewable).slice(0, 1));
    setMonths(1);
    setForm(newPayment(methods[0] ?? "bkash"));
    setResult(null);
  }, [open, initial, access, methods]);

  const billed = picked.includes("prescriptions") ? picked.filter((key) => key !== "appointments") : picked;
  const monthly = billed.reduce((sum, key) => sum + prices[key], 0);
  const total = monthly * months;
  const summary = billed.map((key) => `${names[key]} × ${monthsLabel(months)}`).join(", ");
  const ready = picked.length > 0 && paymentReady(form);

  function toggle(key: BillingFeatureKey) {
    setPicked((current) => (current.includes(key) ? current.filter((item) => item !== key) : [...current, key]));
  }

  function send() {
    startTransition(async () => {
      const response = await toastAction(submitPayment(billed, months, form), form.method === "eps" ? "Opening the payment page…" : "Sending payment…");
      setResult(response);
      if (response.ok) onClose();
    });
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Renew or add a plan"
      description="New time is added after any days you have left, so you never lose a day."
      footer={
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <p className="text-sm text-slate-500">{summary || "Pick at least one plan"}</p>
            <p className="text-2xl font-bold text-slate-900">{formatTaka(total)}</p>
          </div>
          <div className="flex items-center gap-3">
            <button type="button" onClick={onClose} className={buttonStyles({ variant: "secondary", className: "h-11 px-5 text-[15px] font-bold" })}>
              Cancel
            </button>
            <Button onClick={send} disabled={!ready || isPending} className="h-11 px-7 text-[15px] font-bold">
              {form.method === "eps" ? "Pay now" : "Send payment"}
            </Button>
          </div>
        </div>
      }
    >
      <div className="grid md:grid-cols-2">
        <div className="space-y-6 p-6 sm:p-8">
          <div className="space-y-3">
            <h3 className="text-[15px] font-bold text-slate-900">Which plans?</h3>
            {order.map((key) => {
              const feature = access.features[key];
              const included = key === "appointments" && picked.includes("prescriptions");
              const on = picked.includes(key) || included;
              const locked = !feature.renewable && !included;

              return (
                <button
                  key={key}
                  type="button"
                  disabled={locked || included}
                  aria-pressed={on}
                  onClick={() => toggle(key)}
                  className={cn(
                    "flex w-full items-center gap-3.5 rounded-xl border-2 px-4 py-3.5 text-left transition-colors",
                    locked ? "cursor-not-allowed border-dashed border-slate-300 bg-slate-50 opacity-60" : on ? "border-brand-600 bg-brand-50" : "border-slate-200 bg-white hover:border-slate-300",
                  )}
                >
                  <span className={cn("flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2", on ? "border-brand-700 bg-brand-700 text-white" : "border-slate-300 bg-white text-white")}>
                    <Check className="h-3.5 w-3.5" strokeWidth={3.2} />
                  </span>
                  <span className="min-w-0 flex-1">
                    <span className="block text-[15px] font-bold text-slate-900">{names[key]}</span>
                    <span className="block text-sm text-slate-500">{statusText(access, key)}</span>
                  </span>
                  <span className="shrink-0 text-[15px] font-bold text-slate-900">
                    {included ? "Included" : formatTaka(prices[key])}
                    {included ? null : <span className="text-xs font-medium text-slate-500"> / month</span>}
                  </span>
                </button>
              );
            })}
            {errors.features ? <p className="text-sm text-rose-600">{errors.features}</p> : null}
          </div>

          <div className="space-y-3">
            <h3 className="text-[15px] font-bold text-slate-900">How many months to add?</h3>
            <TermPicker months={months} onChange={setMonths} monthly={monthly} max={prices.maxMonths} columns={2} />
          </div>
        </div>

        <div className="border-t border-slate-100 bg-slate-50 p-6 sm:p-8 md:border-l md:border-t-0">
          <h3 className="mb-4 text-[15px] font-bold text-slate-900">Pay and confirm</h3>
          <PaymentPanel
            variant="stack"
            methods={methods}
            accounts={accounts}
            form={form}
            onChange={(patch) => setForm((current) => ({ ...current, ...patch }))}
            errors={errors}
            total={total}
          />
        </div>
      </div>
    </Modal>
  );
}
