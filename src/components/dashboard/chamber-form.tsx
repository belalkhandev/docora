"use client";

import { useState, useTransition, type FormEvent, type ReactNode } from "react";
import { router } from "@inertiajs/react";
import { LoaderCircle } from "lucide-react";
import { toast } from "sonner";
import { saveChamber } from "@/actions/doctors";
import { ScheduleFields } from "@/components/forms/schedule-fields";
import { Button } from "@/components/ui/button";
import { Switch } from "@/components/ui/switch";
import { toastAction } from "@/lib/toast";
import { chamberPayload } from "@/lib/map";
import { Field, Input, Select } from "@/components/ui/field";
import type { ActionFailure, FieldErrors } from "@/types/api";
import type { HospitalOption } from "@/types/hospital";
import { SLOT_DURATIONS, type ChamberInput } from "@/types/doctor";
import { routes } from "@/config/site";

export type ChamberFormSection = "all" | "create" | "details" | "pricing" | "schedule";

interface ChamberFormProps {
  id: number | null;
  initialValues: ChamberInput;
  currency: string;
  hospitals: HospitalOption[];
  section?: ChamberFormSection;
  /** Where chambers are saved; defaults to the signed-in doctor's own chambers. */
  basePath?: string;
  onDone?: () => void;
  /** Page to open when cancelling a form that is its own page. */
  returnTo?: string;
}

const FIELD_KEYS: Record<string, string> = {
  slot_minutes: "slotMinutes",
  daily_limit: "booking.dailyLimit",
  advance_days: "booking.advanceDays",
  auto_confirm: "booking.autoConfirm",
  hospital: "hospitalSlug",
};

function toFieldErrors(errors: Record<string, string>): FieldErrors {
  return Object.entries(errors).reduce<FieldErrors>(
    (result, [key, message]) => ({ ...result, [FIELD_KEYS[key] ?? key.replace(/_([a-z])/g, (_, c: string) => c.toUpperCase())]: message }),
    {},
  );
}

function Section({ framed, title, description, children }: { framed: boolean; title: string; description?: string; children: ReactNode }) {
  if (!framed) return <div className="space-y-4">{children}</div>;

  return (
    <section className="rounded-lg border border-slate-200 bg-white">
      <header className="border-b border-slate-100 px-5 py-4 sm:px-6">
        <h2 className="text-sm font-semibold text-slate-900">{title}</h2>
        {description ? <p className="mt-0.5 text-xs leading-5 text-slate-500">{description}</p> : null}
      </header>
      <div className="p-5 sm:p-6">{children}</div>
    </section>
  );
}

export function ChamberForm({
  id,
  initialValues,
  currency,
  hospitals,
  section = "all",
  basePath = routes.dashboardChambers,
  onDone,
  returnTo,
}: ChamberFormProps) {
  const [values, setValues] = useState(initialValues);
  const [failure, setFailure] = useState<ActionFailure | null>(null);
  const [creating, setCreating] = useState(false);
  const [isPending, startTransition] = useTransition();
  const errors = failure?.fieldErrors ?? {};
  const framed = section === "all" || section === "create";
  const showDetails = section === "all" || section === "create" || section === "details";
  const showFee = section === "all" || section === "create" || section === "pricing";
  const showSchedule = section === "all" || section === "schedule";
  const showBooking = section === "all" || section === "pricing";
  const busy = isPending || creating;
  const feeCanBeUnknown = initialValues.fee === null;

  function leave() {
    if (returnTo) router.visit(returnTo);
    else onDone?.();
  }

  function set<K extends keyof ChamberInput>(key: K, value: ChamberInput[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function selectHospital(slug: string) {
    const hospital = hospitals.find((item) => item.slug === slug);
    if (!hospital) {
      set("hospitalSlug", null);
      return;
    }

    setValues((current) => ({
      ...current,
      hospitalSlug: hospital.slug,
      name: hospital.name,
      address: hospital.address,
      area: hospital.area,
      city: hospital.city,
      phone: hospital.phone,
    }));
  }

  function setBooking(patch: Partial<ChamberInput["booking"]>) {
    setValues((current) => ({ ...current, booking: { ...current.booking, ...patch } }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (section === "create") {
      router.post(basePath, chamberPayload(values), {
        onStart: () => setCreating(true),
        onFinish: () => setCreating(false),
        onSuccess: () => toast.success("Chamber created. Now set your visiting hours and online booking."),
        onError: (found) => setFailure({ ok: false, message: Object.values(found)[0] ?? "Please check the form.", fieldErrors: toFieldErrors(found) }),
      });
      return;
    }

    startTransition(async () => {
      const result = await toastAction(saveChamber(id, values, basePath), "Saving chamber…");
      if (result.ok) onDone?.();
      else setFailure(result);
    });
  }

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-5">
      {section === "all" ? (
        <Section framed title="Status" description="Choose whether patients can see and book this chamber.">
          <div className="flex items-start justify-between gap-4">
            <div>
              <p className="text-sm font-medium text-slate-800">Chamber is open</p>
              <p className="mt-0.5 text-xs leading-5 text-slate-500">
                Switch off when you stop seeing patients here. It is hidden from your public profile and online booking, and your
                past appointments are kept.
              </p>
            </div>
            <Switch checked={values.isActive} onChange={(next) => set("isActive", next)} label="Chamber is open" />
          </div>
        </Section>
      ) : null}

      {showDetails ? (
        <Section framed={framed} title="Chamber details" description="Where you see patients.">
          <div className="grid gap-4 sm:grid-cols-2">
            <Field
              label="Hospital"
              htmlFor="chamber-hospital"
              hint="Choose a hospital to list yourself on its page, or leave as private chamber."
              className="sm:col-span-2"
            >
              <Select id="chamber-hospital" value={values.hospitalSlug ?? ""} onChange={(event) => selectHospital(event.target.value)}>
                <option value="">Private chamber (not at a listed hospital)</option>
                {hospitals.map((hospital) => (
                  <option key={hospital.slug} value={hospital.slug}>
                    {hospital.name} — {hospital.area}, {hospital.city}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Chamber name" htmlFor="chamber-name" error={errors.name}>
              <Input
                id="chamber-name"
                value={values.name}
                onChange={(event) => set("name", event.target.value)}
                placeholder="e.g. Shapla Heart Centre"
              />
            </Field>
            <Field label="Chamber phone" htmlFor="chamber-phone" error={errors.phone}>
              <Input
                id="chamber-phone"
                type="tel"
                value={values.phone}
                onChange={(event) => set("phone", event.target.value)}
                placeholder="+880 1XXX XXXXXX"
              />
            </Field>
            <Field label="Address" htmlFor="chamber-address" error={errors.address} className="sm:col-span-2">
              <Input
                id="chamber-address"
                value={values.address}
                onChange={(event) => set("address", event.target.value)}
                placeholder="House, road, building"
              />
            </Field>
            <Field label="Area" htmlFor="chamber-area" error={errors.area} hint="Patients search by this area.">
              <Input
                id="chamber-area"
                value={values.area}
                onChange={(event) => set("area", event.target.value)}
                placeholder="e.g. Dhanmondi"
              />
            </Field>
            <Field label="City" htmlFor="chamber-city" error={errors.city}>
              <Input id="chamber-city" value={values.city} onChange={(event) => set("city", event.target.value)} />
            </Field>
          </div>
        </Section>
      ) : null}

      {showFee ? (
        <Section
          framed={framed}
          title={section === "create" ? "Fee and consultation time" : "Fee"}
          description="What a visit costs and how long a consultation takes on average."
        >
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label={`Consultation fee (${currency})`} htmlFor="chamber-fee" error={errors.fee}>
              <Input
                id="chamber-fee"
                type="number"
                min={0}
                placeholder={feeCanBeUnknown ? "Leave empty if not known" : undefined}
                value={values.fee || ""}
                onChange={(event) => set("fee", event.target.valueAsNumber || (feeCanBeUnknown ? null : 0))}
              />
            </Field>
            <Field label="Average consultation minutes" htmlFor="chamber-slot" error={errors.slotMinutes}>
              <Select id="chamber-slot" value={values.slotMinutes} onChange={(event) => set("slotMinutes", Number(event.target.value))}>
                {SLOT_DURATIONS.map((minutes) => (
                  <option key={minutes} value={minutes}>
                    {minutes} minutes
                  </option>
                ))}
              </Select>
            </Field>
          </div>
        </Section>
      ) : null}

      {showSchedule ? (
        <Section
          framed={framed}
          title="Visiting hours and session limits"
          description="Pick the days you sit, then add up to 3 sessions a day, for example morning and evening. Each session has its own patient limit."
        >
          <ScheduleFields value={values.schedule} errors={errors} slotMinutes={values.slotMinutes} onChange={(schedule) => set("schedule", schedule)} />
          {errors.schedule ? <p className="mt-2 text-xs text-rose-600">{errors.schedule}</p> : null}
        </Section>
      ) : null}

      {showBooking ? (
        <Section framed={framed} title="Online booking" description="Control how patients book this chamber online.">
          <div className="space-y-5">
            <div className="grid gap-4 sm:grid-cols-2">
              <Field
                label="Maximum bookings per day"
                htmlFor="booking-limit"
                error={errors["booking.dailyLimit"]}
                hint="Online booking closes for a date once this many appointments are taken. 0 means no limit."
              >
                <Input
                  id="booking-limit"
                  type="number"
                  min={0}
                  value={values.booking.dailyLimit}
                  onChange={(event) => setBooking({ dailyLimit: event.target.valueAsNumber || 0 })}
                />
              </Field>
              <Field
                label="Open for booking (days ahead)"
                htmlFor="booking-days"
                error={errors["booking.advanceDays"]}
                hint="How far in advance patients can book (up to 10 days)."
              >
                <Input
                  id="booking-days"
                  type="number"
                  min={1}
                  max={10}
                  value={values.booking.advanceDays}
                  onChange={(event) => setBooking({ advanceDays: event.target.valueAsNumber || 1 })}
                />
              </Field>
            </div>
            <div className="flex items-start justify-between gap-4 rounded-md bg-slate-50 p-4">
              <div>
                <p className="text-sm font-medium text-slate-800">Auto-confirm bookings</p>
                <p className="mt-0.5 text-xs leading-5 text-slate-500">
                  Patients get their serial number immediately, until the session limit is reached. Bookings after that wait for your
                  approval. Turn this off to approve every booking yourself or through an assistant.
                </p>
              </div>
              <Switch
                checked={values.booking.autoConfirm}
                onChange={(next) => setBooking({ autoConfirm: next })}
                label="Auto-confirm bookings"
              />
            </div>
          </div>
        </Section>
      ) : null}

      <div className="flex items-center justify-end gap-2">
        {failure && Object.keys(errors).length === 0 ? (
          <p role="alert" className="mr-auto text-sm text-rose-600">
            {failure.message}
          </p>
        ) : null}
        <Button variant="secondary" disabled={busy} onClick={leave}>
          Cancel
        </Button>
        <Button type="submit" disabled={busy}>
          {busy ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
          {section === "create" ? "Create chamber" : "Save changes"}
        </Button>
      </div>
    </form>
  );
}
