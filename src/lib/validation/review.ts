import { z } from "zod";
import { phone, required } from "./shared";

export const reviewSchema = z.object({
  doctorId: z.number().int().positive(),
  patientName: required(80),
  patientPhone: phone,
  rating: z.number().int().min(1, "Choose a rating").max(5, "Choose a rating"),
  comment: z.string().trim().max(600, "Keep it under 600 characters"),
});
