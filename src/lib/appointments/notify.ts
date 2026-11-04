import { formatDay, formatTime } from "@/lib/utils";
import type { Appointment } from "@/types/appointment";
import type { SmsKind } from "@/types/sms";

interface Context {
  doctorName: string;
  appointment: Appointment;
}

function when(date: string) {
  return formatDay(date, { weekday: "short", day: "numeric", month: "short" });
}

export function buildAppointmentSms(kind: SmsKind, { doctorName, appointment }: Context) {
  const place = appointment.chamberName;
  const ref = appointment.reference;

  if (kind === "confirmed" || kind === "rescheduled") {
    const time = appointment.expectedTime ? `, expected around ${formatTime(appointment.expectedTime)}` : "";
    const lead = kind === "rescheduled" ? "has been moved to" : "on";

    return `Your appointment with ${doctorName} at ${place} ${lead} ${when(appointment.date)} is confirmed. Serial No: ${appointment.serial}${time}. Ref ${ref}.`;
  }

  if (kind === "cancelled") {
    return `Your appointment with ${doctorName} at ${place} on ${when(appointment.date)} has been cancelled. Ref ${ref}. Please book again if needed.`;
  }

  return `We received your appointment request with ${doctorName} at ${place} for ${when(appointment.date)}. Ref ${ref}. Your serial number will be sent by SMS once it is confirmed.`;
}
