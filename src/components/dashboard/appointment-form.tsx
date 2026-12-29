"use client";

import { useState, useTransition, type FormEvent } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { CircleAlert, LoaderCircle } from "lucide-react";
import { saveAppointment } from "@/actions/appointments";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { DatePicker } from "@/components/ui/date-picker";
import { Field, Input, Select } from "@/components/ui/field";
import {
  PatientFields,
  toPatientPayload,
  type PatientValues,
} from "@/components/patient/patient-fields";
import { routes } from "@/config/site";
import { sessionsOn } from "@/lib/appointments/booking";
import { appointmentDayQuery } from "@/lib/appointments/query";
import { toastAction } from "@/lib/toast";
import { capitalize, formatCurrency, formatTime } from "@/lib/utils";
import type { ActionFailure } from "@/types/api";
import { APPOINTMENT_STATUSES, VISIT_TYPES, visitTypeLabel } from "@/types/appointment";
import type { AppointmentStatus, VisitType } from "@/types/appointment";
import type { Chamber } from "@/types/doctor";

export interface AppointmentFormValues {
  chamberId: number;
  date: string;
  patient: PatientValues;
  status: AppointmentStatus;
  patientEmail: string;
  session: number | null;
  visitType: VisitType;
}

interface AppointmentFormProps {
  id: number | null;
  chambers: Pick<Chamber, "id" | "name" | "area" | "fee" | "schedule">[];
  currency: string;
  initialValues: AppointmentFormValues;
  serial?: number | string | null;
  basePath?: string;
}

export function AppointmentForm({
  id,
  chambers,
  currency,
  initialValues,
  serial = null,
  basePath = routes.dashboardAppointments,
}: AppointmentFormProps) {
  const router = useRouter();
  const [values, setValues] = useState(initialValues);
  const [failure, setFailure] = useState<ActionFailure | null>(null);
  const [isSaving, startSaving] = useTransition();
  const errors = failure?.fieldErrors ?? {};
  const chamber =
    chambers.find((item) => item.id === values.chamberId) ?? chambers[0];
  const sessions = chamber ? sessionsOn(chamber, values.date) : [];
  const session = values.session !== null && values.session < sessions.length ? values.session : null;

  function set<K extends keyof AppointmentFormValues>(
    key: K,
    value: AppointmentFormValues[K],
  ) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function setPatient(patch: Partial<PatientValues>) {
    setValues((current) => ({
      ...current,
      patient: { ...current.patient, ...patch },
    }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startSaving(async () => {
      const result = await toastAction(
        saveAppointment(id, {
          chamberId: values.chamberId,
          date: values.date,
          ...toPatientPayload(values.patient),
          status: values.status,
          patientEmail: values.patientEmail.trim() || null,
          session,
          visitType: values.visitType,
        }, basePath),
        id === null ? "Adding appointment…" : "Saving appointment…",
      );
      if (result.ok) router.push(`${basePath}${appointmentDayQuery(values.date)}`);
      else setFailure(result);
    });
  }

  return (
    <form
      onSubmit={handleSubmit}
      noValidate
      className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
    >
      <Card>
        <CardHeader title="Patient" />
        <CardBody>
          <PatientFields
            idPrefix="apt"
            values={values.patient}
            errors={errors}
            onChange={setPatient}
            reasonRows={4}
          />
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Appointment" />
        <CardBody className="space-y-5">
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Chamber" htmlFor="apt-chamber">
              <Select
                id="apt-chamber"
                value={values.chamberId}
                onChange={(event) =>
                  set("chamberId", Number(event.target.value))
                }
              >
                {chambers.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.name} — {item.area}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Date" htmlFor="apt-date" error={errors.date}>
              <DatePicker
                id="apt-date"
                value={values.date}
                onChange={(next) => set("date", next ?? "")}
                disablePast={id === null}
                invalid={Boolean(errors.date)}
              />
            </Field>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Visit type" htmlFor="apt-type" error={errors.visitType} hint="Follow-ups and reports have their own serial: R-1, R-2…">
              <Select id="apt-type" value={values.visitType} onChange={(event) => set("visitType", event.target.value as VisitType)}>
                {VISIT_TYPES.map((type) => (
                  <option key={type} value={type}>
                    {visitTypeLabel[type]}
                  </option>
                ))}
              </Select>
            </Field>
            {sessions.length > 1 ? (
              <Field label="Session" htmlFor="apt-session" error={errors.session}>
                <Select
                  id="apt-session"
                  value={session ?? ""}
                  onChange={(event) => set("session", event.target.value === "" ? null : Number(event.target.value))}
                >
                  <option value="">Next available</option>
                  {sessions.map((item, index) => (
                    <option key={index} value={index}>
                      {formatTime(item.opensAt)} – {formatTime(item.closesAt)}
                    </option>
                  ))}
                </Select>
              </Field>
            ) : null}
            <Field
              label="Patient email (optional)"
              htmlFor="apt-email"
              error={errors.patientEmail}
              hint="Used for appointment emails and follow-up reminders."
            >
              <Input
                id="apt-email"
                type="email"
                value={values.patientEmail}
                onChange={(event) => set("patientEmail", event.target.value)}
                autoComplete="off"
              />
            </Field>
          </div>

          <p className="rounded-md bg-slate-50 px-4 py-3 text-xs text-slate-600">
            {serial
              ? `Serial No. ${serial} is already issued for this appointment. Moving it to another date or session, or between new visits and follow-ups, issues a new serial and the patient is notified.`
              : "The serial number is issued when the appointment is confirmed, and the patient is notified."}
          </p>

          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Status" htmlFor="apt-status">
              <Select
                id="apt-status"
                value={values.status}
                onChange={(event) =>
                  set("status", event.target.value as AppointmentStatus)
                }
              >
                {APPOINTMENT_STATUSES.filter(
                  (status) =>
                    id !== null ||
                    status === "confirmed" ||
                    status === "pending",
                ).map((status) => (
                  <option key={status} value={status}>
                    {capitalize(status)}
                  </option>
                ))}
              </Select>
            </Field>
            <div className="rounded-md bg-slate-50 px-4 py-2.5">
              <p className="text-xs text-slate-500">Consultation fee</p>
              <p className="text-base font-bold text-slate-900">
                {chamber ? formatCurrency(chamber.fee, currency) : "—"}
              </p>
            </div>
          </div>
        </CardBody>
      </Card>

      <div className="flex flex-wrap items-center justify-end gap-3 xl:col-span-2">
        {failure && Object.keys(errors).length === 0 ? (
          <p
            role="alert"
            className="mr-auto flex items-center gap-2 text-sm text-rose-600"
          >
            <CircleAlert className="h-4 w-4" />
            {failure.message}
          </p>
        ) : null}
        <Link
          href={routes.dashboardAppointments}
          className={buttonStyles({ variant: "secondary" })}
        >
          Cancel
        </Link>
        <Button type="submit" disabled={isSaving || !values.date}>
          {isSaving ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
          {id === null ? "Add appointment" : "Save changes"}
        </Button>
      </div>
    </form>
  );
}
