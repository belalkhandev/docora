import { z } from "zod";

export const required = (max: number) =>
  z.string().trim().min(1, "This field is required").max(max);

export const phone = z
  .string()
  .trim()
  .regex(/^\+?[\d\s-]{7,20}$/, "Enter a valid phone number");

export const email = z.email("Enter a valid email address");

export const time = z.string().regex(/^([01]\d|2[0-3]):[0-5]\d$/, "Use HH:MM format");

export const isoDate = z.string().regex(/^\d{4}-\d{2}-\d{2}$/, "Choose a date");
