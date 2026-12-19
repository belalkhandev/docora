import { generateBanglaProfile as generate } from "@/lib/bangla";
import type { BanglaProfileSource } from "@/types/ai";
import type { ActionResult } from "@/types/api";
import type { DoctorLocalized } from "@/types/doctor";

export async function generateBanglaProfile(source: BanglaProfileSource): Promise<ActionResult<DoctorLocalized>> {
  if (!source.firstName.trim() || source.specialties.length === 0) {
    return { ok: false, message: "Add your name and specialty before generating the Bangla version.", fieldErrors: {} };
  }

  await new Promise((resolve) => setTimeout(resolve, 900));

  return { ok: true, message: "Bangla version generated. Review it before saving.", data: generate(source) };
}
