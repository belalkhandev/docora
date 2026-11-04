import { z } from "zod";
import { email, phone, required } from "./shared";

export const loginSchema = z.object({
  email,
  password: z.string().min(1, "Enter your password"),
});

export const registerSchema = z.object({
  firstName: required(60),
  lastName: required(60),
  email,
  phone,
  specialty: required(80),
  registrationNumber: required(40),
  password: z.string().min(8, "Use at least 8 characters").max(72),
});
