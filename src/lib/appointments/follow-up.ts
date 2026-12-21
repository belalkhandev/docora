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
  // The server sends these as null when the patient record leaves them empty.
  const age = patient.age ?? "";

  return {
    patient: {
      patientName: patient.name,
      patientPhone: patient.phone ?? "",
      patientGender: patient.gender,
      ageMode: patient.dateOfBirth ? "dob" : "age",
      dob: patient.dateOfBirth ?? "",
      years: part(age, "y") || (/^\d+$/.test(age.trim()) ? age.trim() : ""),
      months: part(age, "m"),
      days: part(age, "d"),
      weight: patient.weight ?? "",
      height: patient.height ?? "",
    },
    chamberId,
    date,
    email: patient.email ?? "",
    visitType: "follow_up",
    followUpOfId: appointmentId,
  };
}
