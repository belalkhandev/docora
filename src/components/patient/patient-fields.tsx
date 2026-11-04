"use client";

import { Field, Input, Select, Textarea } from "@/components/ui/field";
import { useState } from "react";
import { useI18n } from "@/i18n/provider";
import {
  BLOOD_GROUPS,
  ageFromDob,
  dobFromAge,
  type AgeParts,
} from "@/lib/patient";
import { cn } from "@/lib/utils";
import type { FieldErrors } from "@/types/api";
import { GENDERS, type Appointment, type Gender } from "@/types/appointment";

export interface PatientValues {
  patientName: string;
  patientPhone: string;
  ageMode: "age" | "dob";
  years: string;
  months: string;
  days: string;
  dob: string;
  patientGender: Gender;
  weight: string;
  height: string;
  bloodGroup: string;
  reason: string;
}

export const emptyPatientValues: PatientValues = {
  patientName: "",
  patientPhone: "",
  ageMode: "age",
  years: "",
  months: "",
  days: "",
  dob: "",
  patientGender: "female",
  weight: "",
  height: "",
  bloodGroup: "",
  reason: "",
};

export function patientValuesFrom(appointment: Appointment): PatientValues {
  return {
    patientName: appointment.patientName,
    patientPhone: appointment.patientPhone,
    ageMode: appointment.patientDob ? "dob" : "age",
    years: String(appointment.patientAge),
    months: appointment.patientAgeMonths
      ? String(appointment.patientAgeMonths)
      : "",
    days: appointment.patientAgeDays ? String(appointment.patientAgeDays) : "",
    dob: appointment.patientDob ?? "",
    patientGender: appointment.patientGender,
    weight: appointment.patientWeight,
    height: appointment.patientHeight,
    bloodGroup: appointment.patientBloodGroup,
    reason: appointment.reason,
  };
}

export function toPatientPayload(values: PatientValues) {
  const base = {
    patientName: values.patientName,
    patientPhone: values.patientPhone,
    patientGender: values.patientGender,
    patientWeight: values.weight.trim(),
    patientHeight: values.height.trim(),
    patientBloodGroup: values.bloodGroup,
    reason: values.reason,
  };

  if (values.ageMode === "dob") {
    const parts = ageFromDob(values.dob);
    return {
      ...base,
      patientAge: parts ? parts.years : -1,
      patientAgeMonths: parts ? parts.months : 0,
      patientAgeDays: parts ? parts.days : 0,
      patientDob: values.dob || null,
    };
  }

  const empty =
    !values.years.trim() && !values.months.trim() && !values.days.trim();
  return {
    ...base,
    patientAge: empty ? -1 : Number(values.years) || 0,
    patientAgeMonths: Number(values.months) || 0,
    patientAgeDays: Number(values.days) || 0,
    patientDob: null,
  };
}

export interface PatientLabels {
  name: string;
  mobile: string;
  age: string;
  ageByAge: string;
  ageByDob: string;
  years: string;
  months: string;
  days: string;
  dob: string;
  day: string;
  month: string;
  year: string;
  dobFuture: string;
  bornAround: string;
  gender: string;
  genders: Record<Gender, string>;
  weight: string;
  height: string;
  bloodGroup: string;
  notSure: string;
  reason: string;
}

export const englishPatientLabels: PatientLabels = {
  name: "Patient name",
  mobile: "Mobile number",
  age: "Age",
  ageByAge: "Age",
  ageByDob: "Date of birth",
  years: "Years",
  months: "Months",
  days: "Days",
  dob: "Date of birth",
  day: "Day",
  month: "Month",
  year: "Year",
  dobFuture: "Date of birth cannot be in the future.",
  bornAround: "Born around",
  gender: "Gender",
  genders: { female: "Female", male: "Male", other: "Other" },
  weight: "Weight (kg)",
  height: "Height (cm)",
  bloodGroup: "Blood group",
  notSure: "Not known",
  reason: "Reason for visit",
};

function daysIn(year: number | null, month: number | null) {
  if (!month) return 31;
  return new Date(year ?? 2000, month, 0).getDate();
}

function DobPicker({
  value,
  onChange,
  labels,
  idPrefix,
  invalid,
}: {
  value: string;
  onChange: (iso: string) => void;
  labels: PatientLabels;
  idPrefix: string;
  invalid: boolean;
}) {
  const { locale } = useI18n();
  const [initialYear, initialMonth, initialDay] = value
    ? value.split("-").map(Number)
    : [0, 0, 0];
  const [parts, setParts] = useState({
    year: initialYear || 0,
    month: initialMonth || 0,
    day: initialDay || 0,
  });
  const [thisYear] = useState(() => new Date().getFullYear());
  const intl = locale === "bn" ? "bn-BD" : "en";
  const months = Array.from({ length: 12 }, (_, index) =>
    new Intl.DateTimeFormat(intl, { month: "long" }).format(
      new Date(2000, index, 1),
    ),
  );
  const maxDay = daysIn(parts.year || null, parts.month || null);

  function update(patch: Partial<typeof parts>) {
    const next = { ...parts, ...patch };
    if (next.day > daysIn(next.year || null, next.month || null)) next.day = 0;
    setParts(next);
    onChange(
      next.year && next.month && next.day
        ? `${next.year}-${String(next.month).padStart(2, "0")}-${String(next.day).padStart(2, "0")}`
        : "",
    );
  }

  const select = (
    name: string,
    current: number,
    placeholder: string,
    options: { value: number; label: string }[],
  ) => (
    <Select
      id={`${idPrefix}-dob-${name}`}
      aria-label={placeholder}
      aria-invalid={invalid || undefined}
      value={current || ""}
      onChange={(event) =>
        update({ [name]: Number(event.target.value) } as Partial<typeof parts>)
      }
      className={cn(!current && "text-slate-400")}
    >
      <option value="">{placeholder}</option>
      {options.map((option) => (
        <option key={option.value} value={option.value}>
          {option.label}
        </option>
      ))}
    </Select>
  );

  return (
    <div className="grid grid-cols-[0.8fr_1.4fr_1fr] gap-3">
      {select(
        "day",
        parts.day,
        labels.day,
        Array.from({ length: maxDay }, (_, index) => ({
          value: index + 1,
          label: String(index + 1),
        })),
      )}
      {select(
        "month",
        parts.month,
        labels.month,
        months.map((name, index) => ({ value: index + 1, label: name })),
      )}
      {select(
        "year",
        parts.year,
        labels.year,
        Array.from({ length: 121 }, (_, index) => ({
          value: thisYear - index,
          label: String(thisYear - index),
        })),
      )}
    </div>
  );
}

function describeAge(parts: AgeParts, labels: PatientLabels) {
  const items = [
    [parts.years, labels.years],
    [parts.months, labels.months],
    [parts.days, labels.days],
  ] as const;
  const shown = items
    .filter(([count]) => count > 0)
    .map(([count, name]) => `${count} ${name.toLowerCase()}`);

  return shown.length > 0 ? shown.join(", ") : `0 ${labels.days.toLowerCase()}`;
}

interface PatientFieldsProps {
  values: PatientValues;
  onChange: (patch: Partial<PatientValues>) => void;
  errors: FieldErrors;
  idPrefix: string;
  labels?: PatientLabels;
  reasonRows?: number;
}

export function PatientFields({
  values,
  onChange,
  errors,
  idPrefix,
  labels = englishPatientLabels,
  reasonRows = 3,
}: PatientFieldsProps) {
  const id = (name: string) => `${idPrefix}-${name}`;
  const ageError =
    errors.patientAge ??
    errors.patientAgeMonths ??
    errors.patientAgeDays ??
    errors.patientDob;
  const { locale } = useI18n();
  const derived =
    values.ageMode === "dob" && values.dob ? ageFromDob(values.dob) : null;
  const dobInFuture =
    values.ageMode === "dob" && Boolean(values.dob) && derived === null;
  const hasAge = Boolean(
    values.years.trim() || values.months.trim() || values.days.trim(),
  );
  const approxDob =
    values.ageMode === "age" && hasAge
      ? new Intl.DateTimeFormat(locale === "bn" ? "bn-BD" : "en", {
          month: "long",
          year: "numeric",
        }).format(
          new Date(
            dobFromAge({
              years: Number(values.years) || 0,
              months: Number(values.months) || 0,
              days: Number(values.days) || 0,
            }),
          ),
        )
      : null;

  function switchMode(mode: PatientValues["ageMode"]) {
    if (mode === values.ageMode) return;

    if (mode === "dob") {
      const empty =
        !values.years.trim() && !values.months.trim() && !values.days.trim();
      onChange({
        ageMode: "dob",
        dob: empty
          ? ""
          : dobFromAge({
              years: Number(values.years) || 0,
              months: Number(values.months) || 0,
              days: Number(values.days) || 0,
            }),
      });
      return;
    }

    const parts = ageFromDob(values.dob);
    onChange({
      ageMode: "age",
      years: parts ? String(parts.years) : values.years,
      months: parts ? String(parts.months) : values.months,
      days: parts ? String(parts.days) : values.days,
    });
  }

  const segment = (active: boolean) =>
    cn(
      "flex-1 whitespace-nowrap px-3 py-1.5 text-xs font-medium transition-colors",
      active
        ? "bg-brand-600 text-white"
        : "bg-white text-slate-600 hover:bg-slate-50",
    );

  return (
    <div className="grid gap-4 sm:grid-cols-2">
      <Field
        label={labels.name}
        htmlFor={id("name")}
        error={errors.patientName}
      >
        <Input
          id={id("name")}
          value={values.patientName}
          onChange={(event) => onChange({ patientName: event.target.value })}
          autoComplete="name"
        />
      </Field>
      <Field
        label={labels.mobile}
        htmlFor={id("phone")}
        error={errors.patientPhone}
      >
        <Input
          id={id("phone")}
          type="tel"
          placeholder="+880 1XXX XXXXXX"
          value={values.patientPhone}
          onChange={(event) => onChange({ patientPhone: event.target.value })}
          autoComplete="tel"
        />
      </Field>

      <div className="space-y-1.5 sm:col-span-2">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <span className="text-sm font-medium text-slate-700">
            {labels.age}
          </span>
          <div
            className="flex overflow-hidden rounded-md border border-slate-200"
            role="group"
            aria-label={labels.age}
          >
            <button
              type="button"
              aria-pressed={values.ageMode === "age"}
              onClick={() => switchMode("age")}
              className={segment(values.ageMode === "age")}
            >
              {labels.ageByAge}
            </button>
            <button
              type="button"
              aria-pressed={values.ageMode === "dob"}
              onClick={() => switchMode("dob")}
              className={cn(
                segment(values.ageMode === "dob"),
                "border-l border-slate-200",
              )}
            >
              {labels.ageByDob}
            </button>
          </div>
        </div>
        {values.ageMode === "age" ? (
          <div className="space-y-2">
            <div className="grid grid-cols-3 gap-3">
              {(
                [
                  ["years", labels.years, 120],
                  ["months", labels.months, 11],
                  ["days", labels.days, 30],
                ] as const
              ).map(([key, label, max]) => (
                <div key={key} className="relative">
                  <Input
                    id={id(key)}
                    type="number"
                    min={0}
                    max={max}
                    inputMode="numeric"
                    aria-label={label}
                    value={values[key]}
                    onChange={(event) =>
                      onChange({ [key]: event.target.value })
                    }
                    className="pr-16"
                  />
                  <span className="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">
                    {label}
                  </span>
                </div>
              ))}
            </div>
            {approxDob ? (
              <p className="text-xs text-slate-500">
                {labels.bornAround} {approxDob}
              </p>
            ) : null}
          </div>
        ) : (
          <div className="space-y-2">
            <DobPicker
              idPrefix={idPrefix}
              labels={labels}
              value={values.dob}
              invalid={dobInFuture}
              onChange={(dob) => onChange({ dob })}
            />
            {derived ? (
              <p className="inline-flex rounded-md bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700">
                {describeAge(derived, labels)}
              </p>
            ) : null}
          </div>
        )}
        {dobInFuture ? (
          <p className="text-xs text-rose-600">{labels.dobFuture}</p>
        ) : null}
        {ageError ? <p className="text-xs text-rose-600">{ageError}</p> : null}
      </div>

      <Field
        label={labels.gender}
        htmlFor={id("gender")}
        error={errors.patientGender}
      >
        <Select
          id={id("gender")}
          value={values.patientGender}
          onChange={(event) =>
            onChange({ patientGender: event.target.value as Gender })
          }
        >
          {GENDERS.map((gender) => (
            <option key={gender} value={gender}>
              {labels.genders[gender]}
            </option>
          ))}
        </Select>
      </Field>
      <Field
        label={labels.bloodGroup}
        htmlFor={id("blood")}
        error={errors.patientBloodGroup}
      >
        <Select
          id={id("blood")}
          value={values.bloodGroup}
          onChange={(event) => onChange({ bloodGroup: event.target.value })}
        >
          <option value="">{labels.notSure}</option>
          {BLOOD_GROUPS.map((group) => (
            <option key={group} value={group}>
              {group}
            </option>
          ))}
        </Select>
      </Field>
      <Field
        label={labels.weight}
        htmlFor={id("weight")}
        error={errors.patientWeight}
      >
        <Input
          id={id("weight")}
          type="number"
          min={0}
          step="0.1"
          inputMode="decimal"
          value={values.weight}
          onChange={(event) => onChange({ weight: event.target.value })}
        />
      </Field>
      <Field
        label={labels.height}
        htmlFor={id("height")}
        error={errors.patientHeight}
      >
        <Input
          id={id("height")}
          type="number"
          min={0}
          step="0.1"
          inputMode="decimal"
          value={values.height}
          onChange={(event) => onChange({ height: event.target.value })}
        />
      </Field>

      <Field
        label={labels.reason}
        htmlFor={id("reason")}
        error={errors.reason}
        className="sm:col-span-2"
      >
        <Textarea
          id={id("reason")}
          rows={reasonRows}
          value={values.reason}
          onChange={(event) => onChange({ reason: event.target.value })}
        />
      </Field>
    </div>
  );
}
