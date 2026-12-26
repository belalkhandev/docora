"use client";

import { useState, type FormEvent } from "react";
import { LoaderCircle } from "lucide-react";
import { saveAppointment } from "@/actions/appointments";
import { emptyPatientValues, toPatientPayload, type PatientValues } from "@/components/patient/patient-fields";
import { RxDialog, dialogCancel, dialogConfirm, dialogInput } from "@/components/prescription/dialog";
import { FieldError, Label, ModeSwitch, Section } from "@/components/prescription/patient-modal";
import { DatePicker } from "@/components/ui/date-picker";
import { failure as failureFrom } from "@/lib/actions";
import { sessionsOn } from "@/lib/appointments/booking";
import { BLOOD_GROUPS, DOB_FROM_YEAR, ageFromDob } from "@/lib/patient";
import { toastAction } from "@/lib/toast";
import { cn, formatCurrency, formatTime, toISODate } from "@/lib/utils";
import type { ActionFailure } from "@/types/api";
import { GENDERS, VISIT_TYPES, visitTypeLabel, type VisitType } from "@/types/appointment";
import type { Chamber } from "@/types/doctor";

const invalidClass = "border-red-300 focus:border-red-500 focus:ring-red-100";

type BookingChamber = Pick<Chamber, "id" | "name" | "area" | "fee" | "schedule">;

export interface BookingDoctor {
  id: number;
  name: string;
  chambers: BookingChamber[];
}

export interface AppointmentPrefill {
  patient: Partial<PatientValues>;
  chamberId?: number | null;
  doctorId?: number;
  date?: string;
  email?: string;
  visitType: VisitType;
  followUpOfId?: number | null;
}

interface AppointmentModalProps {
  open: boolean;
  chambers?: BookingChamber[];
  doctors?: BookingDoctor[];
  prefill?: AppointmentPrefill;
  basePath?: string;
  onClose: () => void;
  onSaved?: () => void;
}

export function AppointmentModal({ open, chambers: ownChambers = [], doctors, prefill, basePath, onClose, onSaved }: AppointmentModalProps) {
  const [patient, setPatient] = useState<PatientValues>({ ...emptyPatientValues, ageMode: "dob", patientGender: "" as never, ...prefill?.patient });
  const [doctorId, setDoctorId] = useState(prefill?.doctorId ?? doctors?.[0]?.id ?? 0);
  const chambers = doctors ? (doctors.find((item) => item.id === doctorId)?.chambers ?? []) : ownChambers;
  const [pickedChamber, setChamberId] = useState(prefill?.chamberId ?? 0);
  const [visitType, setVisitType] = useState<VisitType>(prefill?.visitType ?? "new");
  const [date, setDate] = useState(prefill?.date ?? toISODate(new Date()));
  const [status, setStatus] = useState<"confirmed" | "pending">("confirmed");
  const [email, setEmail] = useState(prefill?.email ?? "");
  const [session, setSession] = useState<number | null>(null);
  const [failure, setFailure] = useState<ActionFailure | null>(null);
  const [busy, setBusy] = useState(false);
  const errors = failure?.fieldErrors ?? {};
  const chamber = chambers.find((item) => item.id === pickedChamber) ?? chambers[0];
  const chamberId = chamber?.id ?? 0;
  const isFollowUp = Boolean(prefill?.followUpOfId) || prefill?.visitType === "follow_up";
  const title = isFollowUp ? "Book a follow-up" : "Add appointment";
  const sessions = chamber ? sessionsOn(chamber, date) : [];
  const activeSession = session !== null && session < sessions.length ? session : null;
  const dobAge = patient.dob ? ageFromDob(patient.dob) : null;
  const set = <K extends keyof PatientValues>(key: K, value: PatientValues[K]) => setPatient((current) => ({ ...current, [key]: value }));

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    try {
      const result = await toastAction(
        saveAppointment(null, {
          chamberId,
          date,
          ...toPatientPayload(patient),
          status,
          patientEmail: email.trim() || null,
          session: activeSession,
          visitType,
          followUpOfId: prefill?.followUpOfId ?? null,
        }, basePath),
        "Adding appointment…",
      );
      setBusy(false);
      if (result.ok) {
        onSaved?.();
        onClose();
      } else setFailure(result);
    } catch (error) {
      // Without this, an error before the request leaves the button spinning forever.
      setBusy(false);
      setFailure(failureFrom(error));
    }
  }

  return (
    <RxDialog open={open} onClose={onClose} title={title} className="max-w-3xl!" bare>
      <form onSubmit={handleSubmit} noValidate className="flex min-h-0 flex-1 flex-col">
        <div className="shrink-0 border-b border-gray-100 px-6 py-4 pr-14">
          <h2 className="text-lg font-semibold text-gray-900">{title}</h2>
          <p className="mt-0.5 text-sm text-gray-500">{doctors ? "Choose the doctor, then the chamber and date." : isFollowUp ? "Same day or another day. Follow-ups and reports get their own serial." : "Book a patient into one of your chambers."}</p>
        </div>
        <div className="thin-scrollbar min-h-0 flex-1 overflow-y-auto px-6">
          <Section title="Patient">
            <div className="grid items-start gap-x-4 gap-y-4 sm:grid-cols-2">
              <div>
                <Label htmlFor="apt-name" required>
                  Full name
                </Label>
                <input
                  id="apt-name"
                  autoFocus
                  placeholder="e.g. Rahela Khatun"
                  value={patient.patientName}
                  onChange={(event) => set("patientName", event.target.value)}
                  className={cn(dialogInput, errors.patientName && invalidClass)}
                />
                <FieldError message={errors.patientName} />
              </div>
              <div>
                <Label htmlFor="apt-phone" required>
                  Mobile number
                </Label>
                <input
                  id="apt-phone"
                  type="tel"
                  placeholder="+880 1XXX XXXXXX"
                  value={patient.patientPhone}
                  onChange={(event) => set("patientPhone", event.target.value)}
                  className={cn(dialogInput, errors.patientPhone && invalidClass)}
                />
                <FieldError message={errors.patientPhone} />
              </div>
              <div>
                <div className="mb-1.5 flex h-7 items-center">
                  <Label required bare>
                    Gender
                  </Label>
                </div>
                <div role="group" aria-label="Gender" className="grid grid-cols-3 gap-1.5">
                  {GENDERS.map((gender) => (
                    <button
                      key={gender}
                      type="button"
                      aria-pressed={patient.patientGender === gender}
                      onClick={() => set("patientGender", gender)}
                      className={cn(
                        "h-[42px] rounded-md border text-sm font-semibold transition",
                        patient.patientGender === gender ? "border-[#136AFB] bg-[#136AFB] text-white" : "border-gray-200 bg-white text-gray-800 hover:border-gray-400",
                      )}
                    >
                      {gender.charAt(0).toUpperCase() + gender.slice(1)}
                    </button>
                  ))}
                </div>
                <FieldError message={errors.patientGender} />
              </div>
              <div>
                <div className="mb-1.5 flex h-7 items-center justify-between gap-3">
                  <span className="flex items-center gap-2 text-sm font-medium text-gray-700">
                    <span>
                      Age <span className="text-red-600">*</span>
                    </span>
                    {patient.ageMode === "dob" && dobAge ? (
                      <span className="rounded bg-blue-50 px-1.5 py-0.5 text-xs font-semibold text-blue-700">
                        {dobAge.years}y {dobAge.months}m
                      </span>
                    ) : null}
                  </span>
                  <ModeSwitch
                    label="Age input mode"
                    value={patient.ageMode}
                    onChange={(next) => set("ageMode", next)}
                    options={
                      [
                        ["dob", "Date of birth"],
                        ["age", "Age"],
                      ] as const
                    }
                  />
                </div>
                {patient.ageMode === "dob" ? (
                  <DatePicker
                    placeholder="Date of birth"
                    fromYear={DOB_FROM_YEAR}
                    disableFuture
                    value={patient.dob || null}
                    onChange={(next) => set("dob", next ?? "")}
                    invalid={Boolean(errors.patientDob || errors.patientAge)}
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
                        value={patient[key]}
                        onChange={(event) => set(key, event.target.value)}
                        className={cn(dialogInput, errors.patientAge && invalidClass)}
                      />
                    ))}
                  </div>
                )}
                <FieldError message={errors.patientDob ?? errors.patientAge} />
              </div>
              <div>
                <Label htmlFor="apt-weight">Weight (kg)</Label>
                <input
                  id="apt-weight"
                  inputMode="decimal"
                  placeholder="e.g. 62"
                  value={patient.weight}
                  onChange={(event) => set("weight", event.target.value)}
                  className={cn(dialogInput, errors.patientWeight && invalidClass)}
                />
                <FieldError message={errors.patientWeight} />
              </div>
              <div>
                <Label htmlFor="apt-height">Height (cm)</Label>
                <input
                  id="apt-height"
                  inputMode="decimal"
                  placeholder="e.g. 158"
                  value={patient.height}
                  onChange={(event) => set("height", event.target.value)}
                  className={cn(dialogInput, errors.patientHeight && invalidClass)}
                />
                <FieldError message={errors.patientHeight} />
              </div>
              <div className="sm:col-span-2">
                <Label>Blood group</Label>
                <div role="group" aria-label="Blood group" className="grid grid-cols-4 gap-1.5 sm:grid-cols-8">
                  {BLOOD_GROUPS.map((group) => (
                    <button
                      key={group}
                      type="button"
                      aria-pressed={patient.bloodGroup === group}
                      onClick={() => set("bloodGroup", patient.bloodGroup === group ? "" : group)}
                      className={cn(
                        "h-9 rounded-md border text-sm font-semibold transition",
                        patient.bloodGroup === group ? "border-[#136AFB] bg-[#136AFB] text-white" : "border-gray-200 bg-white text-gray-800 hover:border-gray-400",
                      )}
                    >
                      {group}
                    </button>
                  ))}
                </div>
              </div>
              <div className="sm:col-span-2">
                <Label htmlFor="apt-reason">Reason for visit</Label>
                <textarea
                  id="apt-reason"
                  rows={2}
                  placeholder="e.g. Fever for three days"
                  value={patient.reason}
                  onChange={(event) => set("reason", event.target.value)}
                  className={cn(dialogInput, errors.reason && invalidClass)}
                />
                <FieldError message={errors.reason} />
              </div>
            </div>
          </Section>

          <Section title="Appointment">
            <div className="grid items-start gap-x-4 gap-y-4 sm:grid-cols-2">
              <div className="sm:col-span-2">
                <div className="mb-1.5 flex h-7 items-center">
                  <Label bare>Visit type</Label>
                </div>
                <div role="group" aria-label="Visit type" className="grid grid-cols-3 gap-1.5">
                  {VISIT_TYPES.map((type) => (
                    <button
                      key={type}
                      type="button"
                      aria-pressed={visitType === type}
                      onClick={() => setVisitType(type)}
                      className={cn(
                        "h-[42px] rounded-md border px-2 text-sm font-semibold transition",
                        visitType === type ? "border-[#136AFB] bg-[#136AFB] text-white" : "border-gray-200 bg-white text-gray-800 hover:border-gray-400",
                      )}
                    >
                      {visitTypeLabel[type]}
                    </button>
                  ))}
                </div>
                {visitType === "new" ? null : <p className="mt-1.5 text-xs text-gray-500">Gets a report serial such as R-1, counted apart from regular serials.</p>}
                <FieldError message={errors.visitType} />
              </div>
              {doctors ? (
                <div className="sm:col-span-2">
                  <Label htmlFor="apt-doctor" required>
                    Doctor
                  </Label>
                  <select id="apt-doctor" value={doctorId} onChange={(event) => setDoctorId(Number(event.target.value))} className={dialogInput}>
                    {doctors.map((item) => (
                      <option key={item.id} value={item.id}>
                        {item.name}
                      </option>
                    ))}
                  </select>
                  {chambers.length === 0 ? <p className="mt-1.5 text-xs text-amber-700">This doctor has no active chamber yet. Add one from the Doctors page.</p> : null}
                </div>
              ) : null}
              <div>
                <Label htmlFor="apt-chamber" required>
                  Chamber
                </Label>
                <select id="apt-chamber" value={chamberId} onChange={(event) => setChamberId(Number(event.target.value))} className={dialogInput}>
                  {chambers.map((item) => (
                    <option key={item.id} value={item.id}>
                      {item.name} — {item.area}
                    </option>
                  ))}
                </select>
                <FieldError message={errors.chamberId} />
              </div>
              <div>
                <Label htmlFor="apt-date" required>
                  Date
                </Label>
                <DatePicker
                  id="apt-date"
                  disablePast
                  value={date || null}
                  onChange={(next) => setDate(next ?? "")}
                  invalid={Boolean(errors.date)}
                />
                <FieldError message={errors.date} />
              </div>
              {sessions.length > 1 ? (
                <div>
                  <Label htmlFor="apt-session">Session</Label>
                  <select
                    id="apt-session"
                    value={activeSession ?? ""}
                    onChange={(event) => setSession(event.target.value === "" ? null : Number(event.target.value))}
                    className={dialogInput}
                  >
                    <option value="">Next available</option>
                    {sessions.map((item, index) => (
                      <option key={index} value={index}>
                        {formatTime(item.opensAt)} – {formatTime(item.closesAt)}
                      </option>
                    ))}
                  </select>
                  <FieldError message={errors.session} />
                </div>
              ) : null}
              <div>
                <Label htmlFor="apt-email">Patient email (optional)</Label>
                <input
                  id="apt-email"
                  type="email"
                  autoComplete="off"
                  placeholder="name@example.com"
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                  className={cn(dialogInput, errors.patientEmail && invalidClass)}
                />
                <FieldError message={errors.patientEmail} />
              </div>
              <div>
                <div className="mb-1.5 flex h-7 items-center">
                  <Label bare>Status</Label>
                </div>
                <div role="group" aria-label="Status" className="grid grid-cols-2 gap-1.5">
                  {(["confirmed", "pending"] as const).map((item) => (
                    <button
                      key={item}
                      type="button"
                      aria-pressed={status === item}
                      onClick={() => setStatus(item)}
                      className={cn(
                        "h-[42px] rounded-md border text-sm font-semibold transition",
                        status === item ? "border-[#136AFB] bg-[#136AFB] text-white" : "border-gray-200 bg-white text-gray-800 hover:border-gray-400",
                      )}
                    >
                      {item.charAt(0).toUpperCase() + item.slice(1)}
                    </button>
                  ))}
                </div>
              </div>
              <div className="rounded-md bg-gray-50 px-4 py-2.5">
                <p className="text-xs text-gray-500">Consultation fee</p>
                <p className="text-base font-bold text-gray-900">{chamber ? formatCurrency(chamber.fee, "BDT") : "—"}</p>
              </div>
            </div>
            <p className="mt-4 rounded-md bg-gray-50 px-4 py-3 text-xs text-gray-600">The serial number is issued when the appointment is confirmed, and the patient is notified.</p>
          </Section>
        </div>

        <div className="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-gray-50 px-6 py-4">
          {failure && Object.keys(errors).length === 0 ? (
            <p role="alert" className="text-xs text-red-600">
              {failure.message}
            </p>
          ) : (
            <p className="text-xs text-gray-500">
              <span className="text-red-600">*</span> Required.
            </p>
          )}
          <div className="ml-auto flex gap-2">
            <button type="button" onClick={onClose} disabled={busy} className={dialogCancel}>
              Cancel
            </button>
            <button type="submit" disabled={busy || !date || !chamber} className={dialogConfirm}>
              {busy ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
              {title}
            </button>
          </div>
        </div>
      </form>
    </RxDialog>
  );
}
