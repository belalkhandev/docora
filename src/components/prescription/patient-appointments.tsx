import { AppointmentStatusBadge } from "@/components/dashboard/appointment-status-badge";
import { cn, formatTime } from "@/lib/utils";
import { visitTypeLabel, type Appointment } from "@/types/appointment";

const head = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500";
const cell = "px-5 py-4 align-middle text-sm text-gray-600";

function formatDate(value: string) {
  const [year, month, day] = value.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
}

/** A read-only list of a patient's appointments. `showPatient` names who each one is for. */
export function PatientAppointments({ appointments, showPatient }: { appointments: Appointment[]; showPatient: boolean }) {
  const titles = ["Date", ...(showPatient ? ["Patient"] : []), "Serial", "Visit", "Chamber", "Reason", "Status"];

  return (
    <>
      <div className="hidden overflow-hidden rounded-xl bg-white ring-1 ring-gray-200 sm:block">
        <div className="overflow-x-auto">
          <table className="w-full border-collapse text-sm">
            <thead>
              <tr className="border-b border-gray-200 bg-gray-50">
                <th scope="col" className={cn(head, "w-14 whitespace-nowrap")}>
                  SL
                </th>
                {titles.map((title) => (
                  <th key={title} scope="col" className={head}>
                    {title}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {appointments.map((appointment, index) => (
                <tr key={appointment.id} className="border-b border-gray-100 last:border-0">
                  <td className="px-5 py-4 align-middle text-sm font-medium tabular-nums text-gray-400">{index + 1}</td>
                  <td className={cn(cell, "whitespace-nowrap")}>
                    <p className="font-medium text-gray-900">{formatDate(appointment.date)}</p>
                    {appointment.expectedTime ? <p className="text-xs text-gray-500">{formatTime(appointment.expectedTime)}</p> : null}
                  </td>
                  {showPatient ? <td className={cn(cell, "font-medium text-gray-900")}>{appointment.patientName}</td> : null}
                  <td className={cn(cell, "tabular-nums")}>{appointment.serialLabel ?? "-"}</td>
                  <td className={cell}>{visitTypeLabel[appointment.visitType]}</td>
                  <td className={cell}>{appointment.chamberName}</td>
                  <td className={cn(cell, "max-w-[14rem]")}>
                    <span className="block truncate" title={appointment.reason || undefined}>
                      {appointment.reason || "-"}
                    </span>
                  </td>
                  <td className={cell}>
                    <AppointmentStatusBadge status={appointment.status} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      <div className="flex flex-col gap-3 sm:hidden">
        {appointments.map((appointment) => (
          <div key={appointment.id} className="space-y-1.5 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div className="flex items-center justify-between gap-2">
              <span className="text-sm font-semibold text-gray-900">
                {formatDate(appointment.date)}
                {appointment.expectedTime ? `, ${formatTime(appointment.expectedTime)}` : ""}
              </span>
              <AppointmentStatusBadge status={appointment.status} />
            </div>
            {showPatient ? <p className="text-sm text-gray-800">{appointment.patientName}</p> : null}
            <p className="text-xs text-gray-500">
              {[appointment.serialLabel ? `Serial ${appointment.serialLabel}` : null, visitTypeLabel[appointment.visitType], appointment.chamberName]
                .filter(Boolean)
                .join(" · ")}
            </p>
            {appointment.reason ? <p className="text-xs text-gray-500">{appointment.reason}</p> : null}
          </div>
        ))}
      </div>
    </>
  );
}
