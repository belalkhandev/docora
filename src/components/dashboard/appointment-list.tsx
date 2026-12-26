import { CalendarX } from "lucide-react";
import { formatAge } from "@/lib/patient";
import { capitalize, formatDay, formatTime } from "@/lib/utils";
import { visitTypeLabel, type Appointment } from "@/types/appointment";
import { formatTaka } from "@/lib/billing";
import { Badge } from "@/components/ui/badge";
import { AppointmentActions, type AppointmentActionsProps } from "./appointment-actions";
import { AppointmentStatusBadge } from "./appointment-status-badge";

interface AppointmentListProps {
  appointments: Appointment[];
  emptyLabel: string;
  showDate?: boolean;
  canPrescribe?: boolean;
  showDoctor?: boolean;
  onFollowUp?: (appointment: Appointment) => void;
  /** The bill of each appointment, or where to make one. Left out for people who cannot make bills. */
  billOf?: (appointment: Appointment) => { href?: string; due: number | null };
  actions?: Pick<AppointmentActionsProps, "basePath" | "canBook" | "canChangeStatus" | "canEdit">;
}

const headCell = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500";
const cell = "px-5 py-3.5 align-top text-sm text-slate-600";

export function AppointmentList({
  appointments,
  emptyLabel,
  showDate = true,
  canPrescribe = true,
  showDoctor = false,
  onFollowUp,
  billOf,
  actions,
}: AppointmentListProps) {
  if (appointments.length === 0) {
    return (
      <div className="flex flex-col items-center px-6 py-14 text-center">
        <span className="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
          <CalendarX className="h-6 w-6" />
        </span>
        <p className="mt-4 text-sm text-slate-600">{emptyLabel}</p>
      </div>
    );
  }

  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-[880px] border-collapse">
        <thead className="border-b border-slate-100 bg-slate-50/60">
          <tr>
            <th className={headCell}>Serial</th>
            <th className={headCell}>Patient</th>
            <th className={headCell}>Reason</th>
            <th className={headCell}>Chamber</th>
            <th className={headCell}>Status</th>
            <th className={`${headCell} text-right`}>Actions</th>
          </tr>
        </thead>
        <tbody className="divide-y divide-slate-100">
          {appointments.map((appointment) => {
            const bill = billOf?.(appointment);
            return (
            <tr key={appointment.id}>
              <td className={`${cell} whitespace-nowrap`}>
                <span className="flex items-center gap-3">
                  {appointment.serial ? (
                    <span
                      className={`flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-sm font-bold ${
                        appointment.status === "cancelled"
                          ? "bg-slate-100 text-slate-400 line-through"
                          : "bg-brand-50 text-brand-700"
                      }`}
                    >
                      {appointment.serialLabel}
                    </span>
                  ) : (
                    <span className="flex h-9 min-w-9 items-center justify-center rounded-lg bg-slate-100 px-2 text-sm text-slate-400">
                      –
                    </span>
                  )}
                  <span>
                    <span className="block text-xs font-medium text-slate-900">
                      {appointment.expectedTime
                        ? `~ ${formatTime(appointment.expectedTime)}`
                        : appointment.status === "pending"
                          ? "Awaiting confirmation"
                          : appointment.serial
                            ? "Report serial"
                            : "No serial"}
                    </span>
                    {appointment.serialTemporary ? <span className="block text-xs font-medium text-amber-700">Temporary serial</span> : null}
                    {showDate ? (
                      <span className="text-xs text-slate-500">
                        {formatDay(appointment.date, {
                          weekday: "short",
                          day: "numeric",
                          month: "short",
                        })}
                      </span>
                    ) : null}
                  </span>
                </span>
              </td>
              <td className={cell}>
                <span className="flex flex-wrap items-center gap-2 font-medium text-slate-900">
                  {appointment.patientName}
                  {appointment.visitType === "new" ? null : <Badge tone="warning">{visitTypeLabel[appointment.visitType]}</Badge>}
                </span>
                {showDoctor ? <span className="block text-xs text-slate-600">{appointment.doctorName}</span> : null}
                <span className="block text-xs text-slate-500">
                  {formatAge({
                    years: appointment.patientAge,
                    months: appointment.patientAgeMonths,
                    days: appointment.patientAgeDays,
                  })}{" "}
                  · {capitalize(appointment.patientGender)}
                  {appointment.patientBloodGroup ? ` · ${appointment.patientBloodGroup}` : ""} ·{" "}
                  {appointment.patientPhone}
                </span>
                <span className="text-xs text-slate-400">{appointment.reference}</span>
              </td>
              <td className={`${cell} max-w-56`}>{appointment.reason || "—"}</td>
              <td className={cell}>{appointment.chamberName}</td>
              <td className={cell}>
                <AppointmentStatusBadge status={appointment.status} />
                {bill && bill.due !== null ? (
                  <span className={`mt-1 block text-xs font-medium ${bill.due > 0 ? "text-amber-700" : "text-emerald-700"}`}>{bill.due > 0 ? `Due ${formatTaka(bill.due)}` : "Bill paid"}</span>
                ) : null}
              </td>
              <td className={cell}>
                <AppointmentActions
                  id={appointment.id}
                  status={appointment.status}
                  patientName={appointment.patientName}
                  canPrescribe={canPrescribe}
                  onFollowUp={onFollowUp ? () => onFollowUp(appointment) : undefined}
                  billHref={bill?.href}
                  {...actions}
                />
              </td>
            </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );
}
