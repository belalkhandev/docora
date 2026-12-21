import { Link } from "@inertiajs/react";
import { CalendarDays } from "lucide-react";
import { useCallback, useState, type ReactNode } from "react";
import { PreviewPanel } from "@/components/prescription/list/preview-panel";
import { rxStatusLabel, rxStatusTone } from "@/components/prescription/list/table";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { daysAway, isForPatient, nextAppointmentOf } from "@/lib/appointments/upcoming";
import { bmiSummary, isToday, pressureReadings, shortDay, vitalSummary, type PressureReading, type VitalSummary } from "@/lib/prescription/vital-summary";
import { cn, formatDay, formatTime } from "@/lib/utils";
import { visitTypeLabel, type Appointment } from "@/types/appointment";
import type { RxPatient, RxSummary, RxVitalRecord } from "@/types/prescription";

const VISITS_SHOWN = 5;
const CHART_HEIGHT = 150;
const CHART_LABEL = 24;

function Panel({ title, aside, children }: { title: string; aside?: ReactNode; children: ReactNode }) {
  return (
    <section className="flex flex-col gap-5 rounded-xl bg-white p-4 ring-1 ring-gray-200 sm:p-5">
      <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
        <h2 className="text-base font-semibold text-gray-900">{title}</h2>
        {aside}
      </div>
      {children}
    </section>
  );
}

export function NextAppointment({ appointments, patientName }: { appointments: Appointment[]; patientName: string }) {
  const next = nextAppointmentOf(appointments, patientName);

  return (
    <section className="flex items-center gap-3.5 rounded-xl bg-white px-4 py-3.5 ring-1 ring-gray-200 sm:px-5">
      <CalendarDays className={cn("h-[22px] w-[22px] shrink-0", next ? "text-brand-700" : "text-gray-400")} aria-hidden />
      <div className="min-w-0">
        <h2 className="text-sm text-gray-500">Next appointment{next ? `, ${daysAway(next.date)}` : ""}</h2>
        {next ? (
          <p className="mt-0.5 text-sm text-gray-500">
            <strong className="mr-1.5 text-base font-semibold text-gray-900">
              {formatDay(next.date.slice(0, 10), { weekday: "short", day: "numeric", month: "short" })}
              {next.expectedTime ? `, ${formatTime(next.expectedTime)}` : ""}
            </strong>
            {[isForPatient(next, patientName) ? null : `For ${next.patientName}`, visitTypeLabel[next.visitType], next.serialLabel ? `serial ${next.serialLabel}` : null, next.chamberName]
              .filter(Boolean)
              .join(", ")}
          </p>
        ) : (
          <p className="mt-0.5 text-base font-semibold text-gray-900">Nothing booked</p>
        )}
      </div>
    </section>
  );
}

function PressureChart({ readings }: { readings: PressureReading[] }) {
  const low = Math.min(...readings.map((reading) => Math.min(reading.systolic, reading.diastolic)));
  const high = Math.max(...readings.map((reading) => Math.max(reading.systolic, reading.diastolic)));
  const scale = (CHART_HEIGHT - CHART_LABEL * 2) / Math.max(high - low, 40);
  const label = readings.map((reading) => `${reading.systolic}/${reading.diastolic} on ${shortDay(reading.date)}`).join(", ");

  return (
    <div role="img" aria-label={`Blood pressure: ${label}`} className="flex min-w-0 flex-[999_1_17rem] gap-1.5">
      {readings.map((reading, index) => {
        const last = index === readings.length - 1;
        const bottom = CHART_LABEL + (Math.min(reading.systolic, reading.diastolic) - low) * scale;
        const height = Math.max(Math.abs(reading.systolic - reading.diastolic) * scale, 6);

        return (
          <div key={`${reading.date}-${index}`} className="flex min-w-0 flex-1 flex-col items-center gap-2">
            <div className="relative w-full" style={{ height: CHART_HEIGHT }}>
              <span className="absolute inset-x-0 text-center text-sm font-semibold tabular-nums text-gray-900" style={{ bottom: bottom + height + 2 }}>
                {reading.systolic}
              </span>
              <span className={cn("absolute left-1/2 w-[22px] -translate-x-1/2 rounded-md", last ? "bg-brand-700" : "bg-brand-300")} style={{ bottom, height }} />
              <span className="absolute inset-x-0 text-center text-sm tabular-nums text-gray-500" style={{ bottom: bottom - 22 }}>
                {reading.diastolic}
              </span>
            </div>
            <span className={cn("whitespace-nowrap text-xs", last ? "font-semibold text-gray-900" : "text-gray-500")}>{shortDay(reading.date)}</span>
          </div>
        );
      })}
    </div>
  );
}

function Reading({ label, summary }: { label: string; summary: VitalSummary | null }) {
  if (!summary) return null;

  return (
    <div className="flex min-w-0 flex-col gap-0.5">
      <dt className="text-sm text-gray-500">{label}</dt>
      <dd className="text-3xl font-bold tabular-nums leading-tight text-gray-900">
        {summary.value} <span className="text-sm font-medium text-gray-500">{summary.unit}</span>
      </dd>
      {summary.note ? <dd className="text-sm text-gray-500">{summary.note}</dd> : null}
    </div>
  );
}

export function LatestVitals({ records, patient, action }: { records: RxVitalRecord[]; patient: RxPatient; action: ReactNode }) {
  const [latest] = records;

  if (!latest) {
    return (
      <section className="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-white p-4 ring-1 ring-gray-200 sm:p-5">
        <div className="min-w-0 flex-1 basis-64">
          <h2 className="text-base font-semibold text-gray-900">No vital signs yet</h2>
          <p className="mt-1 text-sm text-gray-500">Readings you add, and those written on prescriptions, appear here.</p>
        </div>
        {action}
      </section>
    );
  }

  const pressure = vitalSummary(records, "bp", "mmHg");
  const readings = pressureReadings(records);
  const main = [
    { label: "Random blood sugar", summary: vitalSummary(records, "rbs", "mmol/L") },
    { label: "Weight", summary: vitalSummary(records, "weight", "kg") },
    { label: "Heart rate", summary: vitalSummary(records, "pulse", "bpm") },
    { label: "BMI", summary: bmiSummary(records, patient) },
  ].filter((item) => item.summary);
  const small = [
    { label: "Temperature", summary: vitalSummary(records, "temperature", "°F") },
    { label: "SpO₂", summary: vitalSummary(records, "spo2", "%") },
    { label: "Respiratory rate", summary: vitalSummary(records, "rr", "/min") },
  ].filter((item) => item.summary);
  const day = isToday(latest.recorded_at) ? "today" : shortDay(latest.recorded_at);

  return (
    <Panel
      title="Latest vital signs"
      aside={
        <p className="text-sm text-gray-500">
          Last measured {day}, {formatTime(latest.recorded_at.slice(11, 16))}
        </p>
      }
    >
      {pressure ? (
        <div className="flex flex-wrap items-center gap-x-9 gap-y-6">
          <div className="flex flex-1 basis-48 flex-col gap-1.5">
            <p className="text-sm text-gray-500">Blood pressure</p>
            <p className="text-5xl font-bold tabular-nums leading-none text-brand-800">{pressure.value}</p>
            <p className="text-sm text-gray-500">
              mmHg
              {pressure.note ? (
                <>
                  <br />
                  {pressure.note}
                </>
              ) : null}
            </p>
          </div>
          {readings.length > 1 ? <PressureChart readings={readings} /> : null}
        </div>
      ) : null}
      {main.length > 0 ? (
        <dl className={cn("grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-4", pressure && "border-t border-gray-200 pt-5")}>
          {main.map((item) => (
            <Reading key={item.label} {...item} />
          ))}
        </dl>
      ) : null}
      {small.length > 0 ? (
        <dl className="flex flex-wrap gap-x-7 gap-y-2 text-sm">
          {small.map(({ label, summary }) => (
            <div key={label} className="flex gap-2">
              <dt className="text-gray-500">{label}</dt>
              <dd className="font-semibold tabular-nums text-gray-900">
                {summary?.value} {summary?.unit}
                {summary?.note.startsWith("measured") ? <span className="ml-1.5 font-normal text-gray-500">{summary.note}</span> : null}
              </dd>
            </div>
          ))}
        </dl>
      ) : null}
    </Panel>
  );
}

export function Visits({ rows, patientCode, onShowAll }: { rows: RxSummary[]; patientCode: string; onShowAll: () => void }) {
  const [viewing, setViewing] = useState<RxSummary | null>(null);
  const closeView = useCallback(() => setViewing(null), []);
  const visits = [...rows].sort((a, b) => b.date.localeCompare(a.date) || b.id - a.id).slice(0, VISITS_SHOWN);

  return (
    <Panel
      title="Visits"
      aside={
        rows.length > 0 ? (
          <button type="button" onClick={onShowAll} className="py-1 text-sm font-semibold text-brand-700 hover:underline">
            All prescriptions
          </button>
        ) : null
      }
    >
      <PreviewPanel row={viewing} onClose={closeView} />
      {visits.length === 0 ? <p className="text-sm text-gray-500">No prescriptions yet. Start the first one with Write prescription.</p> : null}
      <ol>
        {visits.map((row, index) => {
          const last = index === visits.length - 1;
          const own = row.patient.code === patientCode;
          const details = [row.number ?? "Not saved yet", row.followUpOfId ? "follow-up" : null, row.chamberName].filter(Boolean).join(", ");

          return (
            <li key={row.id} className="flex gap-3 sm:gap-4">
              <div className="w-14 shrink-0 pt-3 text-right">
                <strong className="block whitespace-nowrap text-sm font-semibold text-gray-900">{formatDay(row.date.slice(0, 10), { day: "numeric", month: "short" })}</strong>
                <span className="text-xs text-gray-500">{row.date.slice(0, 4)}</span>
              </div>
              <div aria-hidden className="flex w-3 shrink-0 flex-col items-center">
                <span className={cn("h-4 w-0.5", index > 0 && "bg-gray-200")} />
                <span className={cn("h-3 w-3 shrink-0 rounded-full border-[3px] border-brand-700", own ? "bg-brand-700" : "bg-white")} />
                <span className={cn("w-0.5 flex-1", !last && "bg-gray-200")} />
              </div>
              <div className={cn("flex min-w-0 flex-1 flex-wrap items-center justify-between gap-x-4 gap-y-2 pb-4 pt-2.5", !last && "border-b border-gray-200")}>
                <div className="min-w-0 flex-1 basis-52">
                  {own ? null : <p className="text-sm text-gray-500">{row.patient.name}</p>}
                  <p className="break-words text-sm font-semibold text-gray-900">{row.diagnoses.length > 0 ? row.diagnoses.join(", ") : "No diagnosis written"}</p>
                  <p className="mt-0.5 text-sm text-gray-500">{details}</p>
                </div>
                <div className="flex items-center gap-3">
                  <span className={cn("rounded-full px-2.5 py-0.5 text-xs font-medium", rxStatusTone[row.status])}>{rxStatusLabel[row.status]}</span>
                  {row.status === "draft" ? (
                    <Link href={routes.rxWriteShow(row.id)} aria-label={`Continue the draft for ${row.patient.name}`} className={buttonStyles({ variant: "secondary", size: "sm" })}>
                      Continue
                    </Link>
                  ) : (
                    <button
                      type="button"
                      aria-haspopup="dialog"
                      aria-label={`View ${row.number ?? "prescription"} for ${row.patient.name}`}
                      onClick={() => setViewing(row)}
                      className={buttonStyles({ variant: "secondary", size: "sm" })}
                    >
                      View
                    </button>
                  )}
                </div>
              </div>
            </li>
          );
        })}
      </ol>
    </Panel>
  );
}
