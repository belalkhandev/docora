import { z } from "zod";
import { GENDERS } from "@/types/appointment";
import {
  RX_CERTAINTIES,
  RX_FOLLOW_UP_MODES,
  RX_HISTORY_KEYS,
  RX_PAPERS,
  RX_PATIENT_FIELDS,
  RX_PRESET_KEYS,
  RX_SECTION_KEYS,
  RX_VITAL_KEYS,
} from "@/types/prescription";
import { isoDate, phone, required } from "./shared";

const text = z.string().trim().max(200);
const items = z.array(required(200)).max(200);
const margin = z.number().min(0).max(40);
const line = z.string().trim().max(300);

const sectionStyle = z.object({
  size: z.number().min(8).max(28),
  bold: z.boolean(),
  italic: z.boolean(),
  underline: z.boolean(),
  color: z.string().regex(/^#[0-9a-fA-F]{6}$/),
  gap: z.number().min(0).max(40),
  bullet: z.enum(["dot", "number", "none"]),
});

export const rxLayoutSchema = z.object({
  leftWidth: z.number().min(20).max(60),
  divider: z.boolean(),
  signatureLine: z.boolean(),
  sections: z
    .array(
      z.object({
        key: z.enum(RX_SECTION_KEYS),
        title: required(40),
        visible: z.boolean(),
        column: z.enum(["left", "right"]),
        style: sectionStyle.optional(),
      }),
    )
    .length(RX_SECTION_KEYS.length),
});

const cell = z.object({
  width: z.number().min(0).max(100),
  type: z.enum(["text", "image", "barcode"]).optional(),
  content: z.string().max(1000).nullable().optional(),
  align: z.enum(["left", "center", "right"]).optional(),
});

const banner = z.string().max(4_500_000).nullable();

export const rxPrintSchema = z.object({
  paper: z.enum(RX_PAPERS),
  orientation: z.enum(["portrait", "landscape"]),
  margins: z.object({ top: margin, right: margin, bottom: margin, left: margin }),
  fontSize: z.number().min(8).max(14),
  showHeader: z.boolean(),
  headerSpace: z.number().min(0).max(80),
  headerCells: z.array(cell).max(4),
  headerBanner: banner,
  patientFields: z.array(z.enum(RX_PATIENT_FIELDS)).min(1, "Show at least one patient field"),
  patientLabels: z.record(z.string(), z.string().max(30)),
  patientWidths: z.record(z.string(), z.number().min(5).max(60)),
  showFooter: z.boolean(),
  footerCells: z.array(cell).max(4),
  footerBanner: banner,
  footerText: text,
  showSignature: z.boolean(),
});

export const rxPresetsSchema = z.object(
  Object.fromEntries(RX_PRESET_KEYS.map((key) => [key, items])) as Record<
    (typeof RX_PRESET_KEYS)[number],
    typeof items
  >,
);

const historyItem = z.object({ text: line, note: line });

const medicine = z.object({
  name: line,
  generic: line,
  note: line,
  custom: z.boolean().optional(),
  steps: z
    .array(z.object({ frequency: line, instruction: line, duration: line }))
    .max(10),
});

export const rxContentSchema = z.object({
  complaints: z.array(z.object({ text: line, duration: line, note: line })).max(100),
  history: z.object(
    Object.fromEntries(RX_HISTORY_KEYS.map((key) => [key, z.array(historyItem).max(100)])) as Record<
      (typeof RX_HISTORY_KEYS)[number],
      z.ZodArray<typeof historyItem>
    >,
  ),
  vitals: z.object(
    Object.fromEntries(RX_VITAL_KEYS.map((key) => [key, z.string().trim().max(20)])) as Record<
      (typeof RX_VITAL_KEYS)[number],
      z.ZodString
    >,
  ),
  examinations: z.array(z.object({ text: line, value: line })).max(100),
  diagnoses: z.array(z.object({ text: line, certainty: z.enum(RX_CERTAINTIES) })).max(100),
  investigations: z.array(z.object({ text: line, instruction: line })).max(100),
  medicines: z.array(medicine).max(50),
  advices: z.array(line).max(100),
  followUp: z.object({
    mode: z.enum(RX_FOLLOW_UP_MODES),
    value: z.string().trim().max(4),
    unit: z.enum(["day", "week", "month"]),
    date: z.string().max(10),
    note: line,
  }),
});

export const rxDraftSchema = z.object({
  content: rxContentSchema,
  chamberId: z.number().int().positive().nullable(),
  date: isoDate,
  lockVersion: z.number().int().positive(),
});

export const rxFinalizeSchema = rxContentSchema.refine(
  (content) => content.medicines.some((item) => item.name.trim()),
  { path: ["medicines"], message: "Add at least one medicine" },
);

export const rxTemplateSchema = z
  .object({
    name: required(80),
    content: rxContentSchema.omit({ history: true }),
  })
  .refine(
    ({ content }) =>
      content.medicines.length +
        content.complaints.length +
        content.examinations.length +
        content.diagnoses.length +
        content.investigations.length +
        content.advices.length >
      0,
    { path: ["name"], message: "Write something on the prescription before saving it as a template" },
  );

export const rxPatientSchema = z.object({
  name: required(120),
  phone,
  age: text,
  gender: z.enum(GENDERS),
  weight: z.string().trim().max(10),
  bloodGroup: z.string().trim().max(5),
});

export const rxReasonSchema = z.string().trim().min(5, "Give a short reason").max(300);
