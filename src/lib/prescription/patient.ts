import {
  RX_MAX_PATIENT_ROWS,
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

export function patientRowsOf(print: Pick<RxPrintLayout, "patientFields" | "patientRows">): RxPatientField[][] {
  const seen = new Set<RxPatientField>();
  const rows = (print.patientRows?.length ? print.patientRows : [print.patientFields])
    .map((row) => row.filter((field) => isField(field) && !seen.has(field) && seen.add(field)))
    .filter((row) => row.length > 0);

  return rows.length > 0 ? rows.slice(0, RX_MAX_PATIENT_ROWS) : [["name"]];
}

export const patientLabelOf = (print: Pick<RxPrintLayout, "patientLabels">, field: RxPatientField) =>
  print.patientLabels[field]?.trim() || patientDefinition(field).label;

export const patientWidthOf = (print: Pick<RxPrintLayout, "patientWidths">, field: RxPatientField) =>
  print.patientWidths[field] || patientDefinition(field).width;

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

export const flattenRows = (rows: RxPatientField[][]) => rows.flat();

export function moveField(
  rows: RxPatientField[][],
  from: { row: number; index: number },
  to: { row: number; index: number },
): RxPatientField[][] {
  const next = rows.map((row) => [...row]);
  const [moved] = next[from.row].splice(from.index, 1);
  if (!moved) return rows;

  const target = from.row === to.row && from.index < to.index ? to.index - 1 : to.index;
  next[to.row].splice(Math.max(0, Math.min(target, next[to.row].length)), 0, moved);

  return next.filter((row) => row.length > 0);
}

export const unusedFields = (rows: RxPatientField[][]) =>
  RX_PATIENT_FIELDS.filter((field) => !rows.some((row) => row.includes(field)));
