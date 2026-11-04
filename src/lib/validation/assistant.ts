import { z } from "zod";
import { email, phone, required } from "./shared";

export const assistantSchema = z.object({
  name: required(120),
  email,
  phone,
  chamberIds: z.array(z.number().int().positive()).min(1, "Assign at least one chamber"),
});
