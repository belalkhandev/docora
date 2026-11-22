"use client";

import { useState, type FormEvent, type KeyboardEvent } from "react";
import { ChevronRight, LoaderCircle } from "lucide-react";
import { createPatient, updatePatient, type PatientInput } from "@/actions/prescriptions";
import { toastAction } from "@/lib/toast";
import { BLOOD_GROUPS, ageFromDob, formatAge } from "@/lib/patient";
import { cn } from "@/lib/utils";
import type { ActionFailure } from "@/types/api";
import { GENDERS, type Gender } from "@/types/appointment";
import type { RxPatient } from "@/types/prescription";
import { RxDialog, dialogCancel, dialogConfirm, dialogInput } from "./dialog";

const ALLERGY_HINTS = ["Penicillin", "Sulfa drugs", "Aspirin", "Peanuts", "Dust"];
const CONDITION_HINTS = ["Diabetes", "Hypertension", "Asthma", "Thyroid disorder", "Heart disease"];

type AgeMode = "dob" | "age";
type HeightMode = "cm" | "ftin";

const CM_PER_INCH = 2.54;

function cmToFeetInches(cm: string) {
  const value = Number(cm);
  if (!cm.trim() || !Number.isFinite(value) || value <= 0) return { feet: "", inches: "" };
  const totalInches = Math.round((value / CM_PER_INCH) * 10) / 10;
  let feet = Math.floor(totalInches / 12);
  let inches = Math.round((totalInches - feet * 12) * 10) / 10;
  if (inches >= 12) {
    feet += 1;
    inches = 0;
  }

  return { feet: String(feet), inches: String(inches) };
}

function feetInchesToCm(feet: string, inches: string) {
  if (!feet.trim() && !inches.trim()) return "";
  const totalInches = (Number(feet) || 0) * 12 + (Number(inches) || 0);

  return String(Math.round(totalInches * CM_PER_INCH * 10) / 10);
}

interface Values {
  name: string;
  phone: string;
  gender: Gender | "";
  ageMode: AgeMode;
  dob: string;
  years: string;
  months: string;
  days: string;
  weight: string;
  heightMode: HeightMode;
  height: string;
  feet: string;
  inches: string;
  bloodGroup: string;
  allergies: string[];
  conditions: string[];
  email: string;
  city: string;
  address: string;
  guardianName: string;
  guardianPhone: string;
  notes: string;
}

function ageParts(label: string) {
  const pick = (unit: string) => label.match(new RegExp(`(\\d+)\\s*${unit}`))?.[1] ?? "";

  return { years: pick("y"), months: pick("m"), days: pick("d") };
}

function initialValues(patient: RxPatient | undefined, name: string, phone: string): Values {
  const parts = ageParts(patient?.age ?? "");

  return {
    name: patient?.name ?? name,
    phone: patient?.phone ?? phone,
    gender: patient?.gender ?? "",
    ageMode: patient && !patient.dateOfBirth ? "age" : "dob",
    dob: patient?.dateOfBirth ?? "",
    years: patient?.dateOfBirth ? "" : parts.years,
    months: patient?.dateOfBirth ? "" : parts.months,
    days: patient?.dateOfBirth ? "" : parts.days,
    weight: patient?.weight ?? "",
    heightMode: "cm",
    height: patient?.height ?? "",
    feet: "",
    inches: "",
    bloodGroup: patient?.bloodGroup ?? "",
    allergies: patient?.allergies ?? [],
    conditions: patient?.conditions ?? [],
    email: patient?.email ?? "",
    city: patient?.city ?? "",
    address: patient?.address ?? "",
    guardianName: patient?.guardianName ?? "",
    guardianPhone: patient?.guardianPhone ?? "",
    notes: patient?.notes ?? "",
  };
}

function toInput(values: Values): PatientInput {
  const fromDob = values.ageMode === "dob" ? ageFromDob(values.dob) : null;
  const typed = {
    years: Number(values.years) || 0,
    months: Number(values.months) || 0,
    days: Number(values.days) || 0,
  };
  const hasTyped = typed.years + typed.months + typed.days > 0;

  return {
    name: values.name.trim(),
    phone: values.phone,
    gender: values.gender,
    age: values.ageMode === "dob" ? (fromDob ? formatAge(fromDob) : "") : hasTyped ? formatAge(typed) : "",
    dateOfBirth: values.ageMode === "dob" ? values.dob : "",
    weight: values.weight,
    height: values.heightMode === "cm" ? values.height.trim() : feetInchesToCm(values.feet, values.inches),
    bloodGroup: values.bloodGroup,
    allergies: values.allergies,
    conditions: values.conditions,
    email: values.email,
    city: values.city,
    address: values.address,
    guardianName: values.guardianName,
    guardianPhone: values.guardianPhone,
    notes: values.notes,
  };
}

const labelClass = "flex items-center gap-1.5 text-sm font-medium text-gray-700";
const invalidClass = "border-red-300 focus:border-red-500 focus:ring-red-100";

function Rule() {
  return <span aria-hidden="true" className="h-px flex-1 bg-gray-200" />;
}

function Section({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <section className="py-4">
      <div className="mb-4 flex items-center gap-3">
        <h3 className="whitespace-nowrap text-sm font-semibold text-gray-900">{title}</h3>
        <Rule />
      </div>
      {children}
    </section>
  );
}

function Collapsible({
  title,
  hint,
  open,
  onToggle,
  children,
}: {
  title: string;
  hint: string;
  open: boolean;
  onToggle: () => void;
  children: React.ReactNode;
}) {
  return (
    <section className="py-4">
      <button
        type="button"
        aria-expanded={open}
        onClick={onToggle}
        className={cn("flex w-full items-center gap-3 text-left", open && "mb-4")}
      >
        <ChevronRight className={cn("-mr-1 h-4 w-4 shrink-0 text-gray-400 transition-transform", open && "rotate-90")} strokeWidth={2.25} />
        <span className="whitespace-nowrap text-sm font-semibold text-gray-900">{title}</span>
        {open ? null : <span className="truncate text-xs text-gray-400">{hint}</span>}
        <Rule />
      </button>
      {open ? children : null}
    </section>
  );
}

function Label({ htmlFor, required, bare, children }: { htmlFor?: string; required?: boolean; bare?: boolean; children: React.ReactNode }) {
  return (
    <label htmlFor={htmlFor} className={cn(labelClass, bare ? "" : "mb-1.5")}>
      {children}
      {required ? <span className="text-red-600">*</span> : null}
    </label>
  );
}

function FieldError({ message }: { message?: string }) {
  return message ? <p className="mt-1 text-xs text-red-600">{message}</p> : null;
}

function TagField({
  id,
  values,
  onChange,
  hints,
  tone,
}: {
  id: string;
  values: string[];
  onChange: (next: string[]) => void;
  hints: string[];
  tone: "allergy" | "condition";
}) {
  const [draft, setDraft] = useState("");

  function add(raw: string) {
    const text = raw.trim();
    setDraft("");
    if (text && !values.includes(text)) onChange([...values, text]);
  }

  function handleKey(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key === "Enter" || event.key === ",") {
      event.preventDefault();
      add(draft);
    }
    if (event.key === "Backspace" && !draft && values.length > 0) onChange(values.slice(0, -1));
  }

  return (
    <div>
      <div className="flex min-h-10 flex-wrap items-center gap-1.5 rounded-sm border border-gray-200 px-2 py-1.5 transition focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100">
        {values.map((value) => (
          <span
            key={value}
            className={cn(
              "inline-flex items-center gap-1 rounded-full py-0.5 pl-2.5 pr-1 text-[13px] font-medium",
              tone === "allergy" ? "bg-red-50 text-red-700" : "bg-blue-50 text-blue-700",
            )}
          >
            {value}
            <button
              type="button"
              aria-label={`Remove ${value}`}
              onClick={() => onChange(values.filter((item) => item !== value))}
              className="flex h-[18px] w-[18px] items-center justify-center rounded-full leading-none hover:bg-black/10"
            >
              ×
            </button>
          </span>
        ))}
        <input
          id={id}
          value={draft}
          autoComplete="off"
          placeholder="Type and press Enter"
          onChange={(event) => setDraft(event.target.value)}
          onKeyDown={handleKey}
          onBlur={() => add(draft)}
          className="h-7 min-w-32 flex-1 border-0 bg-transparent px-1 text-sm focus:outline-none"
        />
      </div>
      <div className="mt-2 flex flex-wrap gap-1.5">
        {hints
          .filter((hint) => !values.includes(hint))
          .map((hint) => (
            <button
              key={hint}
              type="button"
              onClick={() => add(hint)}
              className="rounded-full border border-dashed border-gray-300 px-2.5 py-0.5 text-xs text-gray-500 hover:border-gray-700 hover:text-gray-800"
            >
              + {hint}
            </button>
          ))}
      </div>
    </div>
  );
}

function Segmented<T extends string>({
  label,
  options,
  value,
  onChange,
}: {
  label: string;
  options: { value: T; label: string }[];
  value: T | "";
  onChange: (next: T) => void;
}) {
  return (
    <div role="group" aria-label={label} className="flex h-[42px] gap-1 rounded-md border border-gray-200 bg-white p-[3px]">
      {options.map((option) => (
        <button
          key={option.value}
          type="button"
          aria-pressed={value === option.value}
          onClick={() => onChange(option.value)}
          className={cn(
            "h-full flex-1 rounded text-sm font-medium transition",
            value === option.value ? "bg-blue-100 font-semibold text-[#136AFB] ring-1 ring-[#136AFB]/40" : "text-gray-500 hover:bg-gray-50 hover:text-gray-800",
          )}
        >
          {option.label}
        </button>
      ))}
    </div>
  );
}

function ModeSwitch<T extends string>({
  label,
  options,
  value,
  onChange,
}: {
  label: string;
  options: readonly (readonly [T, string])[];
  value: T;
  onChange: (next: T) => void;
}) {
  return (
    <div role="group" aria-label={label} className="flex gap-0.5 rounded-md bg-gray-100 p-0.5 text-xs font-medium">
      {options.map(([mode, text]) => (
        <button
          key={mode}
          type="button"
          aria-pressed={value === mode}
          onClick={() => onChange(mode)}
          className={cn(
            "rounded px-2 py-1 transition",
            value === mode ? "bg-blue-100 font-semibold text-[#136AFB]" : "text-gray-500 hover:text-gray-800",
          )}
        >
          {text}
        </button>
      ))}
    </div>
  );
}

interface PatientModalProps {
  open: boolean;
  initialName?: string;
  initialPhone?: string;
  patient?: RxPatient;
  onClose: () => void;
  onSaved: (patient: RxPatient) => void;
}

export function PatientModal({ open, initialName = "", initialPhone = "", patient, onClose, onSaved }: PatientModalProps) {
  const [values, setValues] = useState(() => initialValues(patient, initialName, initialPhone));
  const [contactOpen, setContactOpen] = useState(() => Boolean(patient?.email || patient?.city || patient?.address));
  const [moreOpen, setMoreOpen] = useState(() => Boolean(patient?.guardianName || patient?.guardianPhone || patient?.notes));
  const [failure, setFailure] = useState<ActionFailure | null>(null);
  const [busy, setBusy] = useState(false);
  const errors = failure?.fieldErrors ?? {};
  const set = <K extends keyof Values>(key: K, value: Values[K]) => setValues((current) => ({ ...current, [key]: value }));
  const dobAge = values.dob ? ageFromDob(values.dob) : null;

  function changeHeightMode(next: HeightMode) {
    setValues((current) => {
      if (current.heightMode === next) return current;
      if (next === "ftin") return { ...current, heightMode: next, ...cmToFeetInches(current.height) };

      return { ...current, heightMode: next, height: feetInchesToCm(current.feet, current.inches) };
    });
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    const input = toInput(values);
    const result = await toastAction(
      patient ? updatePatient(patient.id, input) : createPatient(input),
      patient ? "Saving patient…" : "Adding patient…",
    );
    setBusy(false);
    if (result.ok && result.data) onSaved(result.data);
    else if (!result.ok) setFailure(result);
  }

  return (
    <RxDialog open={open} onClose={onClose} title={patient ? "Edit patient" : "Add patient"} className="max-w-3xl!" bare>
      <form onSubmit={handleSubmit} noValidate className="flex min-h-0 flex-1 flex-col">
        <div className="shrink-0 border-b border-gray-100 px-6 py-4 pr-14">
          <h2 className="text-lg font-semibold text-gray-900">{patient ? "Edit patient" : "Add patient"}</h2>
          <p className="mt-0.5 text-sm text-gray-500">
            {patient ? "Changes apply to this patient everywhere." : "Fill in what you know now. The rest can be added later."}
          </p>
        </div>
        <div className="thin-scrollbar min-h-0 flex-1 overflow-y-auto px-6">
        <Section title="Basic information">
          <div className="grid items-start gap-x-4 gap-y-4 sm:grid-cols-2">
            <div>
              <Label htmlFor="pt-name" required>
                Full name
              </Label>
              <input
                id="pt-name"
                autoFocus
                placeholder="e.g. Rahela Khatun"
                value={values.name}
                onChange={(event) => set("name", event.target.value)}
                className={cn(dialogInput, errors.name && invalidClass)}
              />
              <FieldError message={errors.name} />
            </div>
            <div>
              <Label htmlFor="pt-phone">Mobile number</Label>
              <input
                id="pt-phone"
                type="tel"
                placeholder="+880 1XXX XXXXXX"
                value={values.phone}
                onChange={(event) => set("phone", event.target.value)}
                className={cn(dialogInput, errors.phone && invalidClass)}
              />
              <FieldError message={errors.phone} />
            </div>
            <div>
              <div className="mb-1.5 flex h-7 items-center">
                <Label required bare>Gender</Label>
              </div>
              <Segmented
                label="Gender"
                value={values.gender}
                onChange={(next) => set("gender", next)}
                options={GENDERS.map((gender) => ({ value: gender, label: gender.charAt(0).toUpperCase() + gender.slice(1) }))}
              />
              <FieldError message={errors.gender} />
            </div>
            <div>
              <div className="mb-1.5 flex h-7 items-center justify-between gap-3">
                <span className="flex items-center gap-2 text-sm font-medium text-gray-700">
                  Age
                  {values.ageMode === "dob" && dobAge ? (
                    <span className="rounded bg-blue-50 px-1.5 py-0.5 text-xs font-semibold text-blue-700">{formatAge(dobAge)}</span>
                  ) : null}
                </span>
                <ModeSwitch
                  label="Age input mode"
                  value={values.ageMode}
                  onChange={(next) => set("ageMode", next)}
                  options={
                    [
                      ["dob", "Date of birth"],
                      ["age", "Age"],
                    ] as const
                  }
                />
              </div>
              {values.ageMode === "dob" ? (
                <input
                  id="pt-dob"
                  type="date"
                  aria-label="Date of birth"
                  max={new Date().toISOString().slice(0, 10)}
                  value={values.dob}
                  onChange={(event) => set("dob", event.target.value)}
                  className={cn(dialogInput, errors.dateOfBirth && invalidClass)}
                />
              ) : (
                <div className="grid grid-cols-3 gap-2">
                  {(
                    [
                      ["years", "Years"],
                      ["months", "Months"],
                      ["days", "Days"],
                    ] as const
                  ).map(([key, placeholder]) => (
                    <input
                      key={key}
                      type="number"
                      min={0}
                      aria-label={placeholder}
                      placeholder={placeholder}
                      value={values[key]}
                      onChange={(event) => set(key, event.target.value)}
                      className={dialogInput}
                    />
                  ))}
                </div>
              )}
              <FieldError message={errors.dateOfBirth} />
            </div>
          </div>
        </Section>

        <Section title="Health">
          <div className="grid gap-x-4 gap-y-3.5 sm:grid-cols-2">
            <div>
              <div className="mb-1.5 flex h-7 items-center">
                <Label htmlFor="pt-weight" bare>
                  Weight (kg)
                </Label>
              </div>
              <input
                id="pt-weight"
                inputMode="decimal"
                placeholder="e.g. 62"
                value={values.weight}
                onChange={(event) => set("weight", event.target.value)}
                className={cn(dialogInput, errors.weight && invalidClass)}
              />
              <FieldError message={errors.weight} />
            </div>
            <div>
              <div className="mb-1.5 flex h-7 items-center justify-between gap-3">
                <Label htmlFor="pt-height" bare>
                  Height
                </Label>
                <ModeSwitch
                  label="Height unit"
                  value={values.heightMode}
                  onChange={changeHeightMode}
                  options={
                    [
                      ["cm", "cm"],
                      ["ftin", "ft / in"],
                    ] as const
                  }
                />
              </div>
              {values.heightMode === "cm" ? (
                <input
                  id="pt-height"
                  inputMode="decimal"
                  placeholder="e.g. 158"
                  value={values.height}
                  onChange={(event) => set("height", event.target.value)}
                  className={cn(dialogInput, errors.height && invalidClass)}
                />
              ) : (
                <div className="grid grid-cols-2 gap-2">
                  <input
                    id="pt-height"
                    type="number"
                    min={0}
                    inputMode="numeric"
                    aria-label="Feet"
                    placeholder="Feet"
                    value={values.feet}
                    onChange={(event) => set("feet", event.target.value)}
                    className={cn(dialogInput, errors.height && invalidClass)}
                  />
                  <input
                    type="number"
                    min={0}
                    max={11.9}
                    step="0.1"
                    inputMode="decimal"
                    aria-label="Inches"
                    placeholder="Inches"
                    value={values.inches}
                    onChange={(event) => set("inches", event.target.value)}
                    className={cn(dialogInput, errors.height && invalidClass)}
                  />
                </div>
              )}
              <FieldError message={errors.height} />
            </div>
            <div className="sm:col-span-2">
              <Label>Blood group</Label>
              <div role="group" aria-label="Blood group" className="grid grid-cols-4 gap-1.5 sm:grid-cols-8">
                {BLOOD_GROUPS.map((group) => (
                  <button
                    key={group}
                    type="button"
                    aria-pressed={values.bloodGroup === group}
                    onClick={() => set("bloodGroup", values.bloodGroup === group ? "" : group)}
                    className={cn(
                      "h-9 rounded-md border text-sm font-semibold transition",
                      values.bloodGroup === group
                        ? "border-[#136AFB] bg-[#136AFB] text-white"
                        : "border-gray-200 bg-white text-gray-800 hover:border-gray-400",
                    )}
                  >
                    {group}
                  </button>
                ))}
              </div>
              <FieldError message={errors.bloodGroup} />
            </div>
            <div className="sm:col-span-2">
              <Label htmlFor="pt-allergy">Allergies</Label>
              <TagField
                id="pt-allergy"
                tone="allergy"
                values={values.allergies}
                onChange={(next) => set("allergies", next)}
                hints={ALLERGY_HINTS}
              />
              <p className="mt-1.5 text-xs text-gray-500">
                Saved on the patient. Every new prescription starts with these and the drug allergy alert uses them.
              </p>
            </div>
            <div className="sm:col-span-2">
              <Label htmlFor="pt-condition">Chronic conditions</Label>
              <TagField
                id="pt-condition"
                tone="condition"
                values={values.conditions}
                onChange={(next) => set("conditions", next)}
                hints={CONDITION_HINTS}
              />
            </div>
          </div>
        </Section>

        <Collapsible title="Contact and address" hint="Email, city, address" open={contactOpen || Boolean(errors.email)} onToggle={() => setContactOpen((current) => !current)}>
          <div className="grid gap-x-4 gap-y-3.5 sm:grid-cols-2">
            <div>
              <Label htmlFor="pt-email">Email</Label>
              <input
                id="pt-email"
                type="email"
                placeholder="name@example.com"
                value={values.email}
                onChange={(event) => set("email", event.target.value)}
                className={cn(dialogInput, errors.email && invalidClass)}
              />
              <FieldError message={errors.email} />
            </div>
            <div>
              <Label htmlFor="pt-city">City / area</Label>
              <input
                id="pt-city"
                placeholder="e.g. Mymensingh, Charpara"
                value={values.city}
                onChange={(event) => set("city", event.target.value)}
                className={dialogInput}
              />
            </div>
            <div className="sm:col-span-2">
              <Label htmlFor="pt-address">Address</Label>
              <input
                id="pt-address"
                placeholder="House, road, locality"
                value={values.address}
                onChange={(event) => set("address", event.target.value)}
                className={dialogInput}
              />
            </div>
          </div>
        </Collapsible>

        <Collapsible title="Guardian and notes" hint="For children, elderly patients and reminders" open={moreOpen || Boolean(errors.guardianPhone)} onToggle={() => setMoreOpen((current) => !current)}>
          <div className="grid gap-x-4 gap-y-3.5 sm:grid-cols-2">
            <div>
              <Label htmlFor="pt-guardian">Guardian name</Label>
              <input
                id="pt-guardian"
                placeholder="For children and elderly patients"
                value={values.guardianName}
                onChange={(event) => set("guardianName", event.target.value)}
                className={dialogInput}
              />
            </div>
            <div>
              <Label htmlFor="pt-guardian-phone">Guardian mobile</Label>
              <input
                id="pt-guardian-phone"
                type="tel"
                placeholder="+880 1XXX XXXXXX"
                value={values.guardianPhone}
                onChange={(event) => set("guardianPhone", event.target.value)}
                className={cn(dialogInput, errors.guardianPhone && invalidClass)}
              />
              <FieldError message={errors.guardianPhone} />
            </div>
            <div className="sm:col-span-2">
              <Label htmlFor="pt-notes">Notes</Label>
              <textarea
                id="pt-notes"
                rows={3}
                placeholder="Anything worth remembering at the next visit"
                value={values.notes}
                onChange={(event) => set("notes", event.target.value)}
                className={dialogInput}
              />
            </div>
          </div>
        </Collapsible>

        </div>

        <div className="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-gray-50 px-6 py-4">
          <p className="text-xs text-gray-500">
            <span className="text-red-600">*</span> Required. Everything else can be added later with Edit.
          </p>
          <div className="ml-auto flex gap-2">
            <button type="button" onClick={onClose} disabled={busy} className={dialogCancel}>
              Cancel
            </button>
            <button type="submit" disabled={busy} className={dialogConfirm}>
              {busy ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
              {patient ? "Save changes" : "Add patient"}
            </button>
          </div>
        </div>
      </form>
    </RxDialog>
  );
}
