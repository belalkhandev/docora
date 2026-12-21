import type { AppointmentPrefill } from "@/components/dashboard/appointment-modal";
import { patientValuesFrom } from "@/components/patient/patient-fields";
import type { Appointment } from "@/types/appointment";
import type { RxPatient } from "@/types/prescription";

const part = (age: string, unit: string) => age.match(new RegExp(`(\\d+)\\s*${unit}`, "i"))?.[1] ?? "";

export function followUpOf(appointment: Appointment): AppointmentPrefill {
  return {
    patient: { ...patientValuesFrom(appointment), reason: "" },
    doctorId: appointment.doctorId,
    chamberId: appointment.chamberId,
    email: appointment.patientEmail ?? "",
    visitType: "follow_up",
    followUpOfId: appointment.id,
  };
}

export function followUpForPatient(patient: RxPatient, chamberId: number | null, appointmentId: number | null, date?: string): AppointmentPrefill {
  return {
    patient: {
      patientName: patient.name,
      patientPhone: patient.phone,
      patientGender: patient.gender,
      ageMode: patient.dateOfBirth ? "dob" : "age",
      dob: patient.dateOfBirth ?? "",
      years: part(patient.age, "y") || (/^\d+$/.test(patient.age.trim()) ? patient.age.trim() : ""),
      months: part(patient.age, "m"),
      days: part(patient.age, "d"),
      weight: patient.weight,
      height: patient.height,
    },
    chamberId,
    date,
    email: patient.email,
    visitType: "follow_up",
    followUpOfId: appointmentId,
  };
}
