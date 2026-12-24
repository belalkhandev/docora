import { Banknote, Copy, CreditCard, ExternalLink, Paperclip, ShieldCheck, Smartphone, X } from "lucide-react";
import { useRef, useState } from "react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Field, Input } from "@/components/ui/field";
import { MAX_ATTACHMENT_BYTES, formatTaka, methodDestination, methodLabel, payLabel } from "@/lib/billing";
import type { PaymentForm } from "@/types/billing";
import { cn } from "@/lib/utils";

export interface PaymentLine {
  label: string;
  amount: number;
}

interface PaymentPanelProps {
  variant: "split" | "stack";
  methods: string[];
  accounts: Record<string, string>;
  form: PaymentForm;
  onChange: (patch: Partial<PaymentForm>) => void;
  errors?: Record<string, string>;
  total: number;
  lines?: PaymentLine[];
  submitLabel?: string;
  pending?: boolean;
  disabled?: boolean;
  onSubmit?: () => void;
}

async function copy(text: string) {
  try {
    await navigator.clipboard.writeText(text);
    toast.success("Copied");
  } catch {
    toast.error("Could not copy. Select and copy it by hand.");
  }
}

function MethodIcon({ method }: { method: string }) {
  const Icon = method === "eps" ? CreditCard : method === "bank" ? Banknote : Smartphone;

  return <Icon className="h-[18px] w-[18px]" />;
}

export function PaymentPanel(props: PaymentPanelProps) {
  const { variant, methods, accounts, form, onChange, errors = {}, total, lines = [], submitLabel, pending, disabled, onSubmit } = props;
  const method = form.method;
  const destination = methodDestination[method] ?? { label: "", howTo: "" };
  const input = useRef<HTMLInputElement>(null);
  const [fileError, setFileError] = useState<string>();

  function pick(file: File | undefined) {
    if (!file) return;
    if (file.size > MAX_ATTACHMENT_BYTES) {
      setFileError("The file is larger than 4 MB.");
      return;
    }
    setFileError(undefined);
    onChange({ attachment: file });
  }
  const account = accounts[method] ?? "";

  const online = (
    <div className={variant === "split" ? "grid md:grid-cols-2 md:divide-x md:divide-slate-200 [&>*]:min-w-0" : "space-y-4"}>
      <div className={variant === "split" ? "flex flex-col gap-5 bg-slate-50 p-6 sm:p-7" : "flex items-baseline justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 px-5 py-4"}>
        <div className={variant === "stack" ? "contents" : ""}>
          <p className={cn("text-xs font-bold uppercase tracking-wider", variant === "stack" ? "text-brand-900" : "text-slate-500")}>You pay</p>
          <p className={cn("font-bold tracking-tight", variant === "stack" ? "text-3xl text-brand-900" : "mt-1.5 text-4xl text-slate-900")}>{formatTaka(total)}</p>
        </div>
        {variant === "split" && lines.length > 0 ? (
          <dl className="space-y-2">
            {lines.map((line) => (
              <div key={line.label} className="flex justify-between gap-3 text-sm">
                <dt className="text-slate-600">{line.label}</dt>
                <dd className="font-bold tabular-nums text-slate-900">{formatTaka(line.amount)}</dd>
              </div>
            ))}
          </dl>
        ) : null}
      </div>
      <div className={variant === "split" ? "flex flex-col gap-5 p-6 sm:p-7" : "flex flex-col gap-4"}>
        <img src="/images/eps/checkout.png" alt="Pay with EPS: Visa, Mastercard, American Express, bKash, Nagad, Rocket and others" width={1000} height={172} className="h-auto w-full max-w-md" />
        <p className="text-[15px] leading-6 text-slate-700">You go to the secure EPS page to pay, then come back here. Your payment is confirmed automatically, so there is no transaction ID to enter.</p>
        <p className="text-sm text-slate-500">
          Read our{" "}
          <a href="/refund-policy" target="_blank" rel="noopener" className="font-semibold text-brand-700 hover:underline">refund policy</a> and{" "}
          <a href="/privacy-policy" target="_blank" rel="noopener" className="font-semibold text-brand-700 hover:underline">privacy policy</a>.
        </p>
        {errors.method || errors.transactionRef ? <p className="text-sm text-rose-600">{errors.method ?? errors.transactionRef}</p> : null}
        {variant === "split" && onSubmit ? (
          <Button type="button" onClick={onSubmit} disabled={disabled || pending} className="h-12 text-base font-bold">
            <ExternalLink className="h-[18px] w-[18px]" />
            {payLabel(method, total)}
          </Button>
        ) : null}
      </div>
    </div>
  );

  const send = (
    <div className={variant === "split" ? "flex flex-col gap-5 bg-slate-50 p-6 sm:p-7" : "flex flex-col gap-4"}>
      <div className={variant === "stack" ? "flex items-baseline justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 px-5 py-4" : ""}>
        <p className={cn("text-xs font-bold uppercase tracking-wider", variant === "stack" ? "text-brand-900" : "text-slate-500")}>Send exactly</p>
        <p className={cn("font-bold tracking-tight", variant === "stack" ? "text-3xl text-brand-900" : "mt-1.5 text-4xl text-slate-900")}>{formatTaka(total)}</p>
      </div>
      {variant === "split" && lines.length > 0 ? (
        <dl className="space-y-2">
          {lines.map((line) => (
            <div key={line.label} className="flex justify-between gap-3 text-sm">
              <dt className="text-slate-600">{line.label}</dt>
              <dd className="font-bold tabular-nums text-slate-900">{formatTaka(line.amount)}</dd>
            </div>
          ))}
        </dl>
      ) : null}
      <div className={variant === "split" ? "border-t border-slate-200 pt-5" : ""}>
        <p className="text-sm font-semibold text-slate-600">{destination.label}</p>
        <div className="mt-2 flex items-center justify-between gap-3 rounded-xl border border-slate-300 bg-white px-4 py-2.5">
          <span className="break-all font-mono text-lg font-semibold text-slate-900">{account}</span>
          <button
            type="button"
            onClick={() => void copy(account)}
            className="flex h-9 shrink-0 items-center gap-2 rounded-lg bg-brand-50 px-3 text-sm font-bold text-brand-800 hover:bg-brand-100"
          >
            <Copy className="h-4 w-4" />
            Copy
          </button>
        </div>
        <p className="mt-2.5 text-sm leading-6 text-slate-500">{destination.howTo}</p>
      </div>
    </div>
  );

  const confirm = (
    <div className={variant === "split" ? "flex flex-col gap-5 p-6 sm:p-7" : "flex flex-col gap-4"}>
      {variant === "split" ? (
        <div>
          <p className="text-xs font-bold uppercase tracking-wider text-slate-500">Then confirm</p>
          <p className="mt-1.5 text-[15px] leading-6 text-slate-700">After you send the money, copy the transaction ID from the confirmation message and paste it here.</p>
        </div>
      ) : null}
      <Field label="Transaction ID" htmlFor="payment-ref" error={errors.transactionRef} hint={variant === "stack" ? "From the confirmation message of your payment. Required." : undefined}>
        <Input
          id="payment-ref"
          value={form.reference}
          onChange={(event) => onChange({ reference: event.target.value })}
          minLength={4}
          maxLength={60}
          placeholder="For example 9K4D2L7Q1P"
          aria-invalid={Boolean(errors.transactionRef)}
          className="h-12 font-mono text-base"
        />
      </Field>

      {method === "bank" ? (
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Your bank name" htmlFor="payment-bank" error={errors.bankName}>
            <Input id="payment-bank" value={form.bankName} onChange={(event) => onChange({ bankName: event.target.value })} maxLength={100} aria-invalid={Boolean(errors.bankName)} />
          </Field>
          <Field label="Account name" htmlFor="payment-account-name" error={errors.accountName}>
            <Input id="payment-account-name" value={form.accountName} onChange={(event) => onChange({ accountName: event.target.value })} maxLength={100} aria-invalid={Boolean(errors.accountName)} />
          </Field>
          <Field label="Account number" htmlFor="payment-account-no" error={errors.accountNo} className="sm:col-span-2">
            <Input id="payment-account-no" value={form.accountNo} onChange={(event) => onChange({ accountNo: event.target.value })} maxLength={60} aria-invalid={Boolean(errors.accountNo)} className="font-mono" />
          </Field>
        </div>
      ) : (
        <Field label="Number you sent from (optional)" htmlFor="payment-phone" error={errors.senderPhone} hint="The bKash or Nagad number the money came from.">
          <Input id="payment-phone" type="tel" value={form.senderPhone} onChange={(event) => onChange({ senderPhone: event.target.value })} maxLength={20} placeholder="01XXXXXXXXX" aria-invalid={Boolean(errors.senderPhone)} />
        </Field>
      )}

      <div className="space-y-1.5">
        <p className="text-sm font-medium text-slate-700">Payment receipt (optional)</p>
        <input
          ref={input}
          id="payment-attachment"
          type="file"
          accept="image/jpeg,image/png,image/webp,application/pdf"
          className="sr-only"
          onChange={(event) => {
            pick(event.target.files?.[0]);
            event.target.value = "";
          }}
        />
        {form.attachment ? (
          <div className="flex items-center justify-between gap-3 rounded-xl border border-slate-300 bg-white px-4 py-3">
            <span className="flex min-w-0 items-center gap-2.5 text-sm text-slate-800">
              <Paperclip className="h-4 w-4 shrink-0 text-slate-500" />
              <span className="truncate font-medium">{form.attachment.name}</span>
              <span className="shrink-0 text-xs text-slate-500">{Math.max(1, Math.round(form.attachment.size / 1024))} KB</span>
            </span>
            <button type="button" onClick={() => onChange({ attachment: null })} aria-label="Remove receipt" className="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-slate-500 hover:bg-slate-100">
              <X className="h-4 w-4" />
            </button>
          </div>
        ) : (
          <label htmlFor="payment-attachment" className="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 px-4 py-3.5 text-sm text-slate-600 hover:border-brand-400 hover:bg-brand-50/40">
            <Paperclip className="h-[18px] w-[18px] shrink-0 text-slate-500" />
            <span>
              <span className="font-semibold text-brand-700">Attach a screenshot or PDF</span>
              <span className="block text-xs text-slate-500">JPG, PNG, WEBP or PDF, up to 4 MB.</span>
            </span>
          </label>
        )}
        {fileError || errors.attachment ? <p className="text-xs text-rose-600">{fileError ?? errors.attachment}</p> : null}
      </div>
      {variant === "split" && onSubmit ? (
        <>
          <Button type="button" onClick={onSubmit} disabled={disabled || pending} className="h-12 text-base font-bold">
            {submitLabel ?? "Send payment"}
          </Button>
          <p className="flex gap-2.5 text-sm leading-6 text-slate-500">
            <ShieldCheck className="mt-0.5 h-[18px] w-[18px] shrink-0" />
            Our team reviews every payment by hand. Your tools open once your BMDC details are approved.
          </p>
        </>
      ) : null}
    </div>
  );

  return (
    <div>
      <div role="group" aria-label="Payment method" className={cn("flex gap-2", variant === "split" ? "overflow-x-auto border-b border-slate-200 px-6 sm:px-7" : "mb-4 flex-wrap")}>
        {methods.map((item) => {
          const active = item === method;

          return (
            <button
              key={item}
              type="button"
              aria-pressed={active}
              onClick={() => onChange({ method: item })}
              className={
                variant === "split"
                  ? cn(
                      "-mb-px flex h-12 shrink-0 items-center gap-2.5 border-b-[3px] px-5 text-[15px] font-bold transition-colors",
                      active ? "border-brand-700 text-brand-700" : "border-transparent text-slate-600 hover:text-slate-900",
                    )
                  : cn(
                      "flex h-11 flex-1 items-center whitespace-nowrap px-3 justify-center gap-2 rounded-xl border-2 text-sm font-bold transition-colors",
                      active ? "border-brand-600 bg-brand-50 text-brand-800" : "border-slate-200 bg-white text-slate-700 hover:border-slate-300",
                    )
              }
            >
              {variant === "split" ? <MethodIcon method={item} /> : null}
              {methodLabel[item] ?? item}
            </button>
          );
        })}
      </div>
      {method === "eps" ? (
        online
      ) : variant === "split" ? (
        <div className="grid md:grid-cols-2 md:divide-x md:divide-slate-200 [&>*]:min-w-0">
          {send}
          {confirm}
        </div>
      ) : (
        <div className="space-y-4">
          {send}
          {confirm}
        </div>
      )}
    </div>
  );
}
