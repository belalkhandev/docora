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

export function medicineName(medicine: Pick<RxMedicine, "name" | "form" | "custom">, showForm: boolean): string {
  const name = medicine.name || "Medicine";
  if (showForm) return name;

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
