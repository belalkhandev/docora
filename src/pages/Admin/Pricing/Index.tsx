import { Head } from "@inertiajs/react";
import { useState, useTransition, type FormEvent } from "react";
import { savePricing, type PricingForm } from "@/actions/admin";
import { PricingTabs } from "@/components/admin/pricing-tabs";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { DateTimePicker } from "@/components/ui/date-time-picker";
import { Field, Input, Select } from "@/components/ui/field";
import { discountLabels, quoteSummary, termLabels, toPickerValue } from "@/lib/admin-pricing";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";
import type { PriceQuote, PricingRow } from "@/types/admin";

interface Props {
  prices: unknown;
  quotes: unknown;
}

const blurb: Record<string, string> = {
  profile: "Charged when a doctor joins the directory.",
  appointments: "Charged per month for online booking and serials.",
  prescriptions: "Charged per month for prescription writing.",
};

export default function AdminPricing({ prices: rawPrices, quotes: rawQuotes }: Props) {
  const prices = camel<PricingRow[]>(rawPrices);
  const quotes = camel<Record<string, PriceQuote>>(rawQuotes);
  const [forms, setForms] = useState<Record<string, PricingForm>>(() =>
    Object.fromEntries(
      prices.map((row) => [
        row.product,
        {
          amount: String(row.amount),
          term: row.term,
          discountType: row.discountType ?? "",
          discountValue: row.discountValue === null ? "" : String(row.discountValue),
          discountStartsAt: toPickerValue(row.discountStartsAt),
          discountEndsAt: toPickerValue(row.discountEndsAt),
        },
      ]),
    ),
  );
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  function set(product: string, key: keyof PricingForm, value: string) {
    setForms((current) => ({ ...current, [product]: { ...current[product], [key]: value } }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      setResult(await toastAction(savePricing(forms), "Saving pricing…"));
    });
  }

  return (
    <>
      <Head title="Pricing · Admin" />
      <PageHeader title="Pricing" />
      <PricingTabs />
      <form onSubmit={handleSubmit} noValidate className="max-w-3xl space-y-5">
        {prices.map((row) => {
          const form = forms[row.product];
          const err = (field: string) => errors[`prices.${row.product}.${field}`];
          const quote = quotes[row.product];

          return (
            <Card key={row.product}>
              <CardHeader title={row.label} description={blurb[row.product]} />
              <CardBody className="space-y-5">
                <div className="grid gap-4 sm:grid-cols-2">
                  <Field label="Price (BDT)" htmlFor={`${row.product}-amount`} error={err("amount")}>
                    <Input id={`${row.product}-amount`} type="number" min={0} step="0.01" value={form.amount} onChange={(event) => set(row.product, "amount", event.target.value)} aria-invalid={Boolean(err("amount"))} />
                  </Field>
                  <Field label="Billing" htmlFor={`${row.product}-term`} error={err("term")}>
                    {row.terms.length > 1 ? (
                      <Select id={`${row.product}-term`} value={form.term} onChange={(event) => set(row.product, "term", event.target.value)}>
                        {row.terms.map((term) => (
                          <option key={term} value={term}>
                            {termLabels[term]}
                          </option>
                        ))}
                      </Select>
                    ) : (
                      <p className="flex h-10 items-center text-sm text-slate-600">{termLabels[row.terms[0]]}</p>
                    )}
                  </Field>
                </div>

                <div className="space-y-4 border-t border-slate-100 pt-5">
                  <p className="text-sm font-semibold text-slate-800">Discount</p>
                  <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Type" htmlFor={`${row.product}-discount-type`} error={err("discountType")}>
                      <Select id={`${row.product}-discount-type`} value={form.discountType} onChange={(event) => set(row.product, "discountType", event.target.value)}>
                        <option value="">No discount</option>
                        {Object.entries(discountLabels).map(([value, label]) => (
                          <option key={value} value={value}>
                            {label}
                          </option>
                        ))}
                      </Select>
                    </Field>
                    {form.discountType === "percent" || form.discountType === "fixed" ? (
                      <Field label={form.discountType === "percent" ? "Percent off" : "Amount off (BDT)"} htmlFor={`${row.product}-discount-value`} error={err("discountValue")}>
                        <Input id={`${row.product}-discount-value`} type="number" min={0} step="0.01" value={form.discountValue} onChange={(event) => set(row.product, "discountValue", event.target.value)} aria-invalid={Boolean(err("discountValue"))} />
                      </Field>
                    ) : null}
                  </div>
                  {form.discountType ? (
                    <div className="grid gap-4 sm:grid-cols-2">
                      <Field label="Starts (optional)" htmlFor={`${row.product}-discount-start`} error={err("discountStartsAt")} hint="Leave empty to start right away.">
                        <DateTimePicker id={`${row.product}-discount-start`} mode="datetime" value={form.discountStartsAt || null} onChange={(value) => set(row.product, "discountStartsAt", value ?? "")} />
                      </Field>
                      <Field label="Ends (optional)" htmlFor={`${row.product}-discount-end`} error={err("discountEndsAt")} hint="Leave empty to keep it until you remove it.">
                        <DateTimePicker id={`${row.product}-discount-end`} mode="datetime" value={form.discountEndsAt || null} onChange={(value) => set(row.product, "discountEndsAt", value ?? "")} />
                      </Field>
                    </div>
                  ) : null}
                </div>

                {quote ? (
                  <div className="flex flex-wrap items-center gap-2 rounded-md bg-slate-50 px-3 py-2 text-sm text-slate-700">
                    <Badge tone={quote.source === "none" ? "neutral" : "success"}>{quote.source === "none" ? "Live price" : quote.source === "campaign" ? "Campaign active" : "Discount active"}</Badge>
                    {quoteSummary(quote)}
                  </div>
                ) : null}
              </CardBody>
            </Card>
          );
        })}

        <p className="text-sm text-slate-500">A running campaign can lower these prices further. Doctors always get the single best offer, offers do not add up.</p>

        <div className="flex justify-end">
          <Button type="submit" disabled={isPending} className="h-11 px-6">
            Save pricing
          </Button>
        </div>
      </form>
    </>
  );
}
