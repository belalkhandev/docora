import type { CSSProperties } from "react";
import {
  RX_PATIENT_FIELDS,
  type RxGenderFormat,
  type RxPatient,
  type RxPatientField,
  type RxPatientSides,
  type RxPatientSpacing,
  type RxPrintLayout,
} from "@/types/prescription";
import { PATIENT_FIELD_DEFS, patientFieldValue } from "@/components/prescription/cells";

export const ZERO_SIDES: RxPatientSides = { top: 0, right: 0, bottom: 0, left: 0 };
export const MAX_PATIENT_SPACE = 1.5;

const isField = (value: unknown): value is RxPatientField => RX_PATIENT_FIELDS.includes(value as RxPatientField);

export const patientDefinition = (field: RxPatientField) => PATIENT_FIELD_DEFS.find((item) => item.key === field)!;

export function patientFieldsOf(print: Pick<RxPrintLayout, "patientFields">): RxPatientField[] {
  const seen = new Set<RxPatientField>();
  const fields = print.patientFields.filter((field) => isField(field) && !seen.has(field) && seen.add(field));

  return fields.length > 0 ? fields : ["name"];
}

export const patientLabelOf = (print: Pick<RxPrintLayout, "patientLabels">, field: RxPatientField) =>
  print.patientLabels[field]?.trim() || patientDefinition(field).label;

export const DEFAULT_PATIENT_GAP = 0.2;
export const MIN_PATIENT_SIZE = 0.3;
export const MAX_PATIENT_SIZE = 8;

export const DEFAULT_PATIENT_SPACE_TOP = 0.11;
export const DEFAULT_PATIENT_SPACE_BOTTOM = 0.14;

export const patientGapOf = (print: Pick<RxPrintLayout, "patientGap">) => print.patientGap ?? DEFAULT_PATIENT_GAP;

export const patientSizeOf = (print: Pick<RxPrintLayout, "patientSizes">, field: RxPatientField): number | null =>
  print.patientSizes?.[field] ?? null;

export function patientSpacingOf(print: Pick<RxPrintLayout, "patientSpacing">, field: RxPatientField): RxPatientSpacing {
  const stored = print.patientSpacing?.[field];

  return {
    margin: { ...ZERO_SIDES, ...stored?.margin },
    padding: { ...ZERO_SIDES, ...stored?.padding },
  };
}

export const sidesCss = (sides: RxPatientSides) => `${sides.top}in ${sides.right}in ${sides.bottom}in ${sides.left}in`;

export function formatGender(value: string, format: RxGenderFormat = "full"): string {
  const text = value.trim();
  if (!text) return "";
  const full = text[0].toUpperCase() + text.slice(1).toLowerCase();

  return format === "short" ? full[0] : full;
}

export function formatAge(value: string): string {
  const text = value.trim();
  if (!/^\d+(\.\d+)?$/.test(text)) return text;

  return `${text} ${Number(text) === 1 ? "year" : "years"}`;
}

export function patientValue(
  field: RxPatientField,
  patient: RxPatient,
  date: string,
  number: string | null,
  print: Pick<RxPrintLayout, "genderFormat">,
): string {
  if (field === "gender") return formatGender(patient.gender ?? "", print.genderFormat);
  if (field === "age") return formatAge(patient.age ?? "");

  return patientFieldValue(field, patient, date, number);
}

export function testValue(print: Pick<RxPrintLayout, "patientSamples" | "genderFormat">, field: RxPatientField): string {
  const text = print.patientSamples?.[field]?.trim() || patientDefinition(field).sample;
  if (field === "gender") return formatGender(text, print.genderFormat);
  if (field === "age") return formatAge(text);

  return text;
}

export function reorderFields(fields: RxPatientField[], from: number, to: number): RxPatientField[] {
  const next = [...fields];
  const [moved] = next.splice(from, 1);
  if (!moved) return fields;
  next.splice(Math.max(0, Math.min(from < to ? to - 1 : to, next.length)), 0, moved);

  return next;
}

export const unusedFields = (fields: RxPatientField[]) => RX_PATIENT_FIELDS.filter((field) => !fields.includes(field));

export function patientCellStyle(
  print: Pick<RxPrintLayout, "patientSizes" | "patientSpacing">,
  field: RxPatientField,
): { slot: CSSProperties; box: CSSProperties; fixed: boolean } {
  const spacing = patientSpacingOf(print, field);
  const size = patientSizeOf(print, field);

  return {
    slot: {
      padding: sidesCss(spacing.margin),
      boxSizing: "content-box",
      ...(size ? { width: `${size}in`, flex: "0 1 auto" } : { flex: "0 1 auto" }),
    },
    box: { padding: sidesCss(spacing.padding), boxSizing: "border-box" },
    fixed: size !== null,
  };
}
