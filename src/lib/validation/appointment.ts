import { z } from "zod";
import { APPOINTMENT_STATUSES, GENDERS } from "@/types/appointment";
import { BLOOD_GROUPS } from "@/lib/patient";
import { isoDate, phone, required } from "./shared";

const measure = (message: string, min: number, max: number) =>
  z
    .string()
    .trim()
    .refine((value) => value === "" || (Number(value) >= min && Number(value) <= max), message);

export const appointmentSchema = z.object({
  doctorId: z.number().int().positive(),
  chamberId: z.number().int().positive(),
  date: isoDate,
  patientName: required(120),
  patientPhone: phone,
  patientAge: z.number().int().min(0, "Enter a valid age").max(120, "Enter a valid age"),
  patientAgeMonths: z.number().int().min(0, "0–11 months").max(11, "0–11 months"),
  patientAgeDays: z.number().int().min(0, "0–30 days").max(30, "0–30 days"),
  patientDob: z.string().regex(/^\d{4}-\d{2}-\d{2}$/, "Choose a valid date").nullable(),
  patientGender: z.enum(GENDERS),
  patientWeight: measure("Enter weight in kg", 1, 400),
  patientHeight: measure("Enter height in cm", 30, 260),
  patientBloodGroup: z.enum(["", ...BLOOD_GROUPS], { error: "Choose a blood group" }),
  reason: z.string().trim().max(500),
});

export const appointmentFormSchema = appointmentSchema.omit({ doctorId: true }).extend({
  status: z.enum(APPOINTMENT_STATUSES),
});

export const appointmentStatusSchema = z.enum(APPOINTMENT_STATUSES);
