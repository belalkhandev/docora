import type { CSSProperties } from "react";
import type { RxBullet, RxMedicine, RxMedicineOptions } from "@/types/prescription";

export const DEFAULT_MEDICINE_OPTIONS: RxMedicineOptions = {
  bullet: "number",
  showGeneric: true,
  showForm: true,
  generic: { size: null, bold: false, italic: false, underline: false, color: null },
};

export function medicineOptions(options?: Partial<RxMedicineOptions> | null): RxMedicineOptions {
  return {
    bullet: options?.bullet ?? DEFAULT_MEDICINE_OPTIONS.bullet,
    showGeneric: options?.showGeneric ?? DEFAULT_MEDICINE_OPTIONS.showGeneric,
    showForm: options?.showForm ?? DEFAULT_MEDICINE_OPTIONS.showForm,
    generic: { ...DEFAULT_MEDICINE_OPTIONS.generic, ...options?.generic },
  };
}

const LEADING_FORM = /^[A-Za-z]{2,8}\.\s+/;

/** Whole words of a dosage form and the short form written on a prescription, e.g. Tablet → Tab. */
const FORM_WORDS: [RegExp, string][] = [
  [/\btablets?\b/gi, "Tab."],
  [/\bcapsules?\b/gi, "Cap."],
  [/\binjections?\b/gi, "Inj."],
  [/\bsyrup\b/gi, "Syp."],
  [/\bsuspension\b/gi, "Susp."],
  [/\bsolution\b/gi, "Sol."],
  [/\bointment\b/gi, "Oint."],
  [/\binfusion\b/gi, "Inf."],
  [/\bsuppository\b/gi, "Supp."],
  [/\binhaler\b/gi, "Inh."],
  [/\bophthalmic\b/gi, "Oph."],
  [/\bpediatric\b/gi, "Ped."],
];

/** Release and coating types, kept because they matter clinically: Tablet (Extended Release) → Tab. (ER) */
const FORM_QUALIFIERS: [RegExp, string][] = [
  [/\bextended release\b/gi, "ER"],
  [/\bsustained release\b/gi, "SR"],
  [/\bdelayed release\b/gi, "DR"],
  [/\bcontrolled release\b/gi, "CR"],
  [/\bmodified release\b/gi, "MR"],
  [/\btimed release\b/gi, "TR"],
  [/\benteric coated\b/gi, "EC"],
];

/** Abbreviation of a dosage form, e.g. "Capsule" → "Cap.", "Tablet (Extended Release)" → "Tab. (ER)". */
export function formAbbreviation(form: string): string {
  let short = form.trim();
  for (const [pattern, replacement] of [...FORM_QUALIFIERS, ...FORM_WORDS]) {
    short = short.replace(pattern, replacement);
  }

  return short.replace(/\s+/g, " ");
}

/** The leading full form word of a name saved without its form, e.g. "Capsule Aumi 20mg". */
const LEADING_FORM_WORD = /^(tablets?|capsules?|injections?|syrup|suspension|solution|ointment|suppository|inhaler)\s+/i;

/** Writes the name's leading dosage form short, as prescriptions do: "Capsule Aumi 20mg" → "Cap. Aumi 20mg". */
function withShortForm(name: string, form: string | undefined, custom: boolean): string {
  if (form && name.toLowerCase().startsWith(form.toLowerCase())) {
    const rest = name.slice(form.length).trim();
    if (rest) return `${formAbbreviation(form)} ${rest}`;
  }

  if (!form && !custom) {
    const match = name.match(LEADING_FORM_WORD);
    if (match) return `${formAbbreviation(match[1])} ${name.slice(match[0].length)}`;
  }

  return name;
}

export function medicineName(medicine: Pick<RxMedicine, "name" | "form" | "custom">, showForm: boolean): string {
  const name = medicine.name || "Medicine";
  if (showForm) return withShortForm(name, medicine.form?.trim(), Boolean(medicine.custom));

  const form = medicine.form?.trim();
  if (form && name.toLowerCase().startsWith(form.toLowerCase())) {
    const rest = name.slice(form.length).trim();
    if (rest) return rest;
  }

  if (!form && !medicine.custom) {
    const rest = name.replace(LEADING_FORM, "");
    if (rest && rest !== name) return rest;
  }

  return name;
}

export function medicineMarker(bullet: RxBullet, index: number): string {
  if (bullet === "number") return `${index + 1}.`;
  if (bullet === "dot") return "\u2022";
  return "";
}

export function genericStyle(options: RxMedicineOptions, muted: string, unit: "pt" | "px" = "pt", scale = 1): CSSProperties {
  const { size, bold, italic, underline, color } = options.generic;

  return {
    color: color ?? muted,
    fontWeight: bold ? 700 : 400,
    fontStyle: italic ? "italic" : "normal",
    textDecoration: underline ? "underline" : "none",
    ...(size ? { fontSize: `${size * scale}${unit}` } : {}),
  };
}
