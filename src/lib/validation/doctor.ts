import { z } from "zod";
import { DOCTOR_STATUSES, MAX_SPECIALTIES, SLOT_DURATIONS, WEEKDAYS } from "@/types/doctor";
import { email, phone, required, time } from "./shared";

const link = z
  .string()
  .trim()
  .max(200)
  .refine((value) => {
    if (value === "") return true;
    try {
      const url = new URL(value);
      return url.protocol === "https:" || url.protocol === "http:";
    } catch {
      return false;
    }
  }, "Enter a full link starting with https://");

const currentYear = new Date().getFullYear();
const year = z.number().int().min(1950, "Enter a valid year").max(currentYear, "Enter a valid year");

const faq = z.object({
  question: required(200),
  answer: required(1500),
});

export const doctorProfileSchema = z.object({
  title: z.string().trim().max(20),
  firstName: required(60),
  lastName: required(60),
  specialties: z.array(required(80)).min(1, "Add at least one specialty").max(MAX_SPECIALTIES, `Add at most ${MAX_SPECIALTIES} specialties`),
  degrees: required(160),
  headline: required(160),
  bio: z.string().trim().min(40, "Write at least 40 characters").max(2000),
  email,
  phone,
  registrationNumber: required(40),
  yearsOfExperience: z.number().int().min(0, "Must be 0 or more").max(70),
  languages: z.array(required(40)).min(1, "Add at least one language"),
  services: z.array(required(80)).min(1, "Add at least one service"),
  education: z.array(
    z.object({
      degree: required(120),
      institution: required(160),
      country: required(80),
      year,
    }),
  ),
  experience: z.array(
    z
      .object({
        role: required(120),
        organization: required(160),
        startYear: year,
        endYear: year.nullable(),
      })
      .refine((item) => item.endYear === null || item.endYear >= item.startYear, {
        path: ["endYear"],
        message: "Must be after the start year",
      }),
  ),
  faqs: z.array(faq).max(20, "Add at most 20 questions"),
  social: z.object({
    facebook: link,
    youtube: link,
    website: link,
    linkedin: link,
  }),
  bn: z
    .object({
      fullName: z.string().trim().max(120),
      headline: z.string().trim().max(200),
      bio: z.string().trim().max(3000),
      services: z.array(z.string().trim().min(1).max(120)),
      faqs: z.array(faq).max(20),
    })
    .nullable(),
});

export const adminDoctorSchema = doctorProfileSchema.extend({
  status: z.enum(DOCTOR_STATUSES),
});

export const chamberSchema = z.object({
  name: required(120),
  hospitalSlug: z.string().max(120).nullable(),
  booking: z.object({
    dailyLimit: z.number().int("Enter a whole number").min(0, "Must be 0 or more").max(500, "Too high"),
    advanceDays: z.number().int("Enter a whole number").min(1, "At least 1 day").max(10, "At most 10 days"),
    autoConfirm: z.boolean(),
  }),
  address: required(200),
  area: required(80),
  city: required(80),
  phone,
  fee: z.number().min(0, "Must be 0 or more").nullable(),
  slotMinutes: z.union(SLOT_DURATIONS.map((value) => z.literal(value))),
  schedule: z
    .array(
      z
        .object({
          day: z.enum(WEEKDAYS),
          isOpen: z.boolean(),
          opensAt: time,
          closesAt: time,
          sessions: z
            .array(
              z
                .object({
                  opensAt: time,
                  closesAt: time,
                  limit: z.number({ error: "Set a patient limit" }).int("Enter a whole number").min(1, "Set a patient limit").max(500, "Too high"),
                })
                .refine((session) => session.closesAt > session.opensAt, {
                  path: ["closesAt"],
                  message: "Must be after opening time",
                }),
            )
            .min(1, "Add at least one session")
            .max(3, "At most 3 sessions a day")
            .refine(
              (sessions) =>
                [...sessions]
                  .sort((a, b) => a.opensAt.localeCompare(b.opensAt))
                  .every((session, index, sorted) => index === 0 || session.opensAt >= sorted[index - 1].closesAt),
              "Sessions on the same day cannot overlap",
            ),
        }),
    )
    .length(WEEKDAYS.length)
    .refine((days) => days.some((day) => day.isOpen), "Open the chamber on at least one day"),
});
