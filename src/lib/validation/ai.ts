import { z } from "zod";

export const symptomSchema = z
  .string()
  .trim()
  .min(10, "Describe your symptoms in a little more detail")
  .max(1000);
