import { Head } from "@inertiajs/react";
import { useState, useTransition, type FormEvent } from "react";
import { saveSmsPricing } from "@/actions/admin";
import { SmsTabs } from "@/components/admin/sms-tabs";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Textarea } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";
import type { SmsRateValues } from "@/types/admin";

export default function AdminSmsSettings({ values: raw }: { values: unknown }) {
  const saved = camel<SmsRateValues>(raw);
  const [form, setForm] = useState({
    rateNonMasking: String(saved.rateNonMasking),
    rateMasking: String(saved.rateMasking),
    minPurchase: String(saved.minPurchase),
    paymentNote: saved.paymentNote ?? "",
    bookingOtpRequired: saved.bookingOtpRequired,
  });
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  function set<K extends keyof typeof form>(key: K, value: (typeof form)[K]) {
    setForm((current) => ({ ...current, [key]: value }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      setResult(await toastAction(saveSmsPricing(form), "Saving settings…"));
    });
  }

  return (
    <>
      <Head title="SMS pricing · Admin" />
      <PageHeader title="SMS" />
      <SmsTabs />
      <form onSubmit={handleSubmit} noValidate className="max-w-2xl space-y-5">
        <Card>
          <CardHeader title="Price per SMS part" description="Doctors pay this amount in BDT for every part of a message. A long or Bangla message can use more than one part." />
          <CardBody>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Non-masking (BDT)" htmlFor="rate-non-masking" error={errors.rateNonMasking}>
                <Input id="rate-non-masking" type="number" step="0.01" min={0} value={form.rateNonMasking} onChange={(event) => set("rateNonMasking", event.target.value)} aria-invalid={Boolean(errors.rateNonMasking)} />
              </Field>
              <Field label="Masking (BDT)" htmlFor="rate-masking" error={errors.rateMasking}>
                <Input id="rate-masking" type="number" step="0.01" min={0} value={form.rateMasking} onChange={(event) => set("rateMasking", event.target.value)} aria-invalid={Boolean(errors.rateMasking)} />
              </Field>
            </div>
          </CardBody>
        </Card>

        <Card>
          <CardHeader title="Buying credit" />
          <CardBody className="space-y-4">
            <Field label="Minimum purchase (BDT)" htmlFor="min-purchase" error={errors.minPurchase} className="max-w-48">
              <Input id="min-purchase" type="number" min={1} value={form.minPurchase} onChange={(event) => set("minPurchase", event.target.value)} aria-invalid={Boolean(errors.minPurchase)} />
            </Field>
            <Field label="Payment instructions" htmlFor="payment-note" error={errors.paymentNote} hint="Shown to doctors on the Buy SMS page.">
              <Textarea
                id="payment-note"
                rows={4}
                value={form.paymentNote}
                onChange={(event) => set("paymentNote", event.target.value)}
                placeholder="bKash merchant number, bank account and what the doctor should send"
                aria-invalid={Boolean(errors.paymentNote)}
              />
            </Field>
          </CardBody>
        </Card>

        <Card>
          <CardHeader title="Online booking" />
          <CardBody>
            <div className="flex items-start justify-between gap-4">
              <div>
                <p className="text-sm font-medium text-slate-900">Require an SMS code to book online</p>
                <p className="mt-1 text-sm text-slate-500">
                  Patients enter a code sent to their mobile before a booking is accepted. The platform pays for these messages, and any mobile app must send the code too. Daily booking limits apply either way.
                </p>
              </div>
              <Switch label="Require an SMS code to book online" checked={form.bookingOtpRequired} onChange={(on) => set("bookingOtpRequired", on)} />
            </div>
          </CardBody>
        </Card>

        <div className="flex justify-end">
          <Button type="submit" disabled={isPending} className="h-11 px-6">
            Save settings
          </Button>
        </div>
      </form>
    </>
  );
}
