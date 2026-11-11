"use client";

import { useState, useTransition, type FormEvent } from "react";
import { LoaderCircle } from "lucide-react";
import { saveChamber } from "@/actions/doctors";
import { ScheduleFields } from "@/components/forms/schedule-fields";
import { Button } from "@/components/ui/button";
import { Switch } from "@/components/ui/switch";
import { toastAction } from "@/lib/toast";
import { Field, Input, Select } from "@/components/ui/field";
import type { ActionFailure } from "@/types/api";
import type { HospitalOption } from "@/types/hospital";
import { SLOT_DURATIONS, type ChamberInput } from "@/types/doctor";
import { routes } from "@/config/site";

interface ChamberFormProps {
  id: number | null;
  initialValues: ChamberInput;
  currency: string;
  hospitals: HospitalOption[];
  /** Where chambers are saved; defaults to the signed-in doctor's own chambers. */
  basePath?: string;
  onDone: () => void;
}

export function ChamberForm({ id, initialValues, currency, hospitals, basePath = routes.dashboardChambers, onDone }: ChamberFormProps) {
  const [values, setValues] = useState(initialValues);
  const [failure, setFailure] = useState<ActionFailure | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = failure?.fieldErrors ?? {};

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
    startTransition(async () => {
      const result = await toastAction(saveChamber(id, values, basePath), "Saving chamber…");
      if (result.ok) onDone();
      else setFailure(result);
    });
  }

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-6">
      <div className="grid gap-4 sm:grid-cols-2">
        <div className="flex items-start justify-between gap-4 rounded-md border border-slate-200 p-4 sm:col-span-2">
          <div>
            <p className="text-sm font-medium text-slate-800">Chamber is open</p>
            <p className="mt-0.5 text-xs text-slate-500">
              Switch off when you stop seeing patients here. It is hidden from your public profile and online
              booking, and your past appointments are kept.
            </p>
          </div>
          <Switch checked={values.isActive} onChange={(next) => set("isActive", next)} label="Chamber is open" />
        </div>
        <Field
          label="Hospital"
          htmlFor="chamber-hospital"
          hint="Choose a hospital to list yourself on its page, or leave as private chamber."
          className="sm:col-span-2"
        >
          <Select
            id="chamber-hospital"
            value={values.hospitalSlug ?? ""}
            onChange={(event) => selectHospital(event.target.value)}
          >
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
        <Field
          label="Address"
          htmlFor="chamber-address"
          error={errors.address}
          className="sm:col-span-2"
        >
          <Input
            id="chamber-address"
            value={values.address}
            onChange={(event) => set("address", event.target.value)}
            placeholder="House, road, building"
          />
        </Field>
        <Field
          label="Area"
          htmlFor="chamber-area"
          error={errors.area}
          hint="Patients search by this area."
        >
          <Input
            id="chamber-area"
            value={values.area}
            onChange={(event) => set("area", event.target.value)}
            placeholder="e.g. Dhanmondi"
          />
        </Field>
        <Field label="City" htmlFor="chamber-city" error={errors.city}>
          <Input
            id="chamber-city"
            value={values.city}
            onChange={(event) => set("city", event.target.value)}
          />
        </Field>
        <Field label={`Consultation fee (${currency})`} htmlFor="chamber-fee" error={errors.fee}>
          <Input
            id="chamber-fee"
            type="number"
            min={0}
            value={values.fee || ""}
            onChange={(event) => set("fee", event.target.valueAsNumber || 0)}
          />
        </Field>
        <Field label="Time per patient" htmlFor="chamber-slot" error={errors.slotMinutes}>
          <Select
            id="chamber-slot"
            value={values.slotMinutes}
            onChange={(event) => set("slotMinutes", Number(event.target.value))}
          >
            {SLOT_DURATIONS.map((minutes) => (
              <option key={minutes} value={minutes}>
                {minutes} minutes
              </option>
            ))}
          </Select>
        </Field>
      </div>

      <div>
        <p className="text-sm font-medium text-slate-700">Visiting hours and session limits</p>
        <p className="mt-1 text-xs text-slate-500">
          Add up to 3 sessions a day, for example morning and evening. Each session needs a patient limit. With
          auto-confirm on, bookings are confirmed until the session limit is reached and later ones wait for approval.
        </p>
        <div className="mt-3 rounded-md border border-slate-200 p-4">
          <ScheduleFields
            value={values.schedule}
            errors={errors}
            onChange={(schedule) => set("schedule", schedule)}
          />
        </div>
        {errors.schedule ? <p className="mt-1.5 text-xs text-rose-600">{errors.schedule}</p> : null}
      </div>

      <div>
        <p className="text-sm font-medium text-slate-700">Online booking</p>
        <div className="mt-3 space-y-4 rounded-md border border-slate-200 p-4">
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
          <label className="flex cursor-pointer items-start gap-3">
            <input
              type="checkbox"
              checked={values.booking.autoConfirm}
              onChange={(event) => setBooking({ autoConfirm: event.target.checked })}
              className="mt-0.5 h-4 w-4 accent-brand-600"
            />
            <span>
              <span className="block text-sm font-medium text-slate-800">Auto-confirm bookings</span>
              <span className="block text-xs text-slate-500">
                Patients get their serial number immediately, until the session limit is reached. Bookings after
                that wait for your approval. Turn this off to approve every booking yourself or through an assistant.
              </span>
            </span>
          </label>
        </div>
      </div>

      <div className="flex items-center justify-end gap-2">
        {failure && Object.keys(errors).length === 0 ? (
          <p role="alert" className="mr-auto text-sm text-rose-600">
            {failure.message}
          </p>
        ) : null}
        <Button variant="secondary" disabled={isPending} onClick={onDone}>
          Cancel
        </Button>
        <Button type="submit" disabled={isPending}>
          {isPending ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
          Save chamber
        </Button>
      </div>
    </form>
  );
}
