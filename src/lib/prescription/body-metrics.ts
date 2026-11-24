import type { RxBodyMetrics, RxVitals } from "@/types/prescription";

const POUNDS_PER_KG = 2.2046226218;
const CM_PER_INCH = 2.54;
const IDEAL_BMI = 22;
const ACTIVITY_FACTORS: Record<string, number> = { sedentary: 1.2, light: 1.375, moderate: 1.55, very: 1.725, extra: 1.9 };

export interface BodyProfile {
  gender: string;
  ageYears: number | null;
}

function toNumber(value: string) {
  const parsed = Number(value.trim());
  return value.trim() !== "" && Number.isFinite(parsed) && parsed > 0 ? parsed : null;
}

function category(bmi: number) {
  if (bmi < 18.5) return "Underweight";
  if (bmi < 25) return "Normal";
  if (bmi < 30) return "Overweight";
  return "Obese";
}

function text(value: number | null, digits = 0) {
  return value === null ? "" : value.toFixed(digits);
}

export function ageYearsOf(age: string | null | undefined, dateOfBirth: string | null) {
  if (dateOfBirth) {
    const birth = new Date(`${dateOfBirth}T00:00:00`);
    const now = new Date();
    let years = now.getFullYear() - birth.getFullYear();
    if (now.getMonth() < birth.getMonth() || (now.getMonth() === birth.getMonth() && now.getDate() < birth.getDate())) years -= 1;
    return Math.max(0, years);
  }
  const value = age ?? "";
  const match = value.match(/^(\d+)\s*y/i);
  if (match) return Number(match[1]);
  return value.trim() ? 0 : null;
}

export function calculateBodyMetrics(vitals: RxVitals, inputs: RxBodyMetrics, profile: BodyProfile): RxBodyMetrics {
  const weightRaw = toNumber(vitals.weight);
  const heightRaw = toNumber(vitals.height);
  const weight = weightRaw === null ? null : vitals.weight_unit === "lb" ? weightRaw / POUNDS_PER_KG : weightRaw;
  const height = heightRaw === null ? null : vitals.height_unit === "in" ? heightRaw * CM_PER_INCH : heightRaw;
  const extra = Number.isInteger(Number(inputs.extra_calories)) && inputs.extra_calories.trim() !== "" ? Number(inputs.extra_calories) : 0;
  const factor = ACTIVITY_FACTORS[inputs.activity_level];

  if (height === null) {
    return { ...inputs, bmi: "", bmi_category: "", bsa: "", bmr: "", tdee: "", ideal_weight: "", ideal_bmi: "", target_calories: "" };
  }

  const meters = height / 100;
  const bmi = weight === null ? null : Math.round((weight / meters ** 2) * 10) / 10;
  const base = weight !== null && profile.ageYears !== null ? 10 * weight + 6.25 * height - 5 * profile.ageYears : null;
  const offset = profile.gender === "male" ? 5 : profile.gender === "female" ? -161 : -78;
  const bmr = base === null ? null : Math.round(base + offset);
  const tdee = bmr !== null && factor ? Math.round(bmr * factor) : null;
  const idealKg = Math.round(IDEAL_BMI * meters ** 2 * 10) / 10;
  const ideal = inputs.ideal_weight_unit === "lb" ? idealKg * POUNDS_PER_KG : idealKg;

  return {
    ...inputs,
    bmi: text(bmi, 1),
    bmi_category: bmi === null ? "" : category(bmi),
    bsa: weight === null ? "" : (Math.round(Math.sqrt((height * weight) / 3600) * 100) / 100).toFixed(2),
    bmr: text(bmr),
    tdee: text(tdee),
    ideal_weight: ideal.toFixed(1),
    ideal_bmi: IDEAL_BMI.toFixed(1),
    target_calories: tdee === null ? "" : String(Math.max(0, tdee + extra)),
  };
}
