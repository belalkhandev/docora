import { parseISODate, toISODate } from "@/lib/utils";
import type { Appointment } from "@/types/appointment";

const DAY = 86_400_000;

const sameName = (a: string, b: string) => a.trim().toLowerCase() === b.trim().toLowerCase();

export function nextAppointmentOf(appointments: Appointment[], patientName: string): Appointment | null {
  const today = toISODate(new Date());
  const upcoming = appointments
    .filter((appointment) => appointment.date.slice(0, 10) >= today && (appointment.status === "pending" || appointment.status === "confirmed"))
    .sort((a, b) => a.date.localeCompare(b.date) || (a.expectedTime ?? "").localeCompare(b.expectedTime ?? ""));

  return upcoming.find((appointment) => sameName(appointment.patientName, patientName)) ?? upcoming[0] ?? null;
}

export const isForPatient = (appointment: Appointment, patientName: string) => sameName(appointment.patientName, patientName);

export function daysAway(date: string) {
  const days = Math.round((parseISODate(date.slice(0, 10)).getTime() - parseISODate(toISODate(new Date())).getTime()) / DAY);
  if (days <= 0) return "today";
  if (days === 1) return "tomorrow";
  if (days < 14) return `in ${days} days`;
  if (days < 60) return `in ${Math.round(days / 7)} weeks`;

  return `in ${Math.round(days / 30)} months`;
}
