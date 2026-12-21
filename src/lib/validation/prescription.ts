import { z } from "zod";
import { GENDERS } from "@/types/appointment";
import {
  RX_CERTAINTIES,
  RX_CUSTOM_TITLE_MAX,
  RX_FOLLOW_UP_MODES,
  RX_HISTORY_KEYS,
  RX_MAX_CUSTOM_ITEMS,
  RX_MAX_CUSTOM_SECTIONS,
  RX_PAPERS,
  RX_PATIENT_FIELDS,
  RX_BREAST_FLAG_KEYS,
  RX_BREAST_TEXT_KEYS,
  RX_GYNAE_EXAM_KEYS,
  RX_GYNAE_HISTORY_KEYS,
  RX_PRESET_KEYS,
  RX_SECTION_KEYS,
  RX_VITAL_KEYS,
} from "@/types/prescription";
import { CUSTOM_KEY_PATTERN, duplicateTitleMessage, isCustomKey } from "@/lib/prescription/custom-sections";
import { isoDate, phone, required } from "./shared";

const text = z.string().trim().max(200);
const items = z.array(required(200)).max(200);
const margin = z.number().min(0).max(40);
const patientSide = z.number().min(0).max(1.5);
const line = z.string().trim().max(300);

const sectionSide = z.number().min(0).max(1.5).optional();
const sectionSides = z.object({ top: sectionSide, right: sectionSide, bottom: sectionSide, left: sectionSide }).optional();
const sectionBox = z.object({ margin: sectionSides, padding: sectionSides }).optional();

const sectionStyle = z.object({
  size: z.number().min(8).max(28),
  bold: z.boolean(),
  italic: z.boolean(),
  underline: z.boolean(),
  color: z.string().regex(/^#[0-9a-fA-F]{6}$/),
  gap: z.number().min(0).max(40),
  bullet: z.enum(["dot", "number", "none"]),
  spacing: z.object({ section: sectionBox, title: sectionBox, content: sectionBox }).optional(),
});

const builtinKey = z.enum(RX_SECTION_KEYS);
const customKey = z.string().regex(CUSTOM_KEY_PATTERN);

const sectionBase = {
  visible: z.boolean(),
  column: z.enum(["left", "right"]),
  print: z.boolean().optional(),
  height: z.number().min(0).max(250).nullable().optional(),
  style: sectionStyle.optional(),
};

const medicineOptions = z.object({
  bullet: z.enum(["dot", "number", "none"]),
  showGeneric: z.boolean(),
  showForm: z.boolean(),
  generic: z.object({
    size: z.number().min(6).max(24).nullable(),
    bold: z.boolean(),
    italic: z.boolean(),
    underline: z.boolean(),
    color: z.string().regex(/^#[0-9a-fA-F]{6}$/).nullable(),
  }),
});

const layoutSection = z.union([
  z.object({ key: builtinKey, title: required(RX_CUSTOM_TITLE_MAX), ...sectionBase, medicine: medicineOptions.optional() }),
  z.object({
    key: customKey,
    title: required(RX_CUSTOM_TITLE_MAX),
    ...sectionBase,
    custom: z.object({ search: z.boolean(), duration: z.boolean(), note: z.boolean(), textarea: z.boolean().optional() }),
  }),
]);

export const rxLayoutSchema = z
  .object({
    leftWidth: z.number().min(20).max(60),
    divider: z.boolean(),
    signatureLine: z.boolean(),
    sections: z.array(layoutSection).max(RX_SECTION_KEYS.length + RX_MAX_CUSTOM_SECTIONS),
  })
  .superRefine((layout, context) => {
    const keys = layout.sections.map((section) => section.key);

    RX_SECTION_KEYS.forEach((key) => {
      if (keys.filter((item) => item === key).length !== 1) {
        context.addIssue({ code: "custom", path: ["sections"], message: `Section “${key}” must appear exactly once` });
      }
    });

    const titles = layout.sections.map((section) => section.title.trim().toLowerCase());
    layout.sections.forEach((section, index) => {
      if (!isCustomKey(section.key)) return;
      const duplicated = titles.some((title, other) => other !== index && title === titles[index]);
      if (duplicated) {
        context.addIssue({
          code: "custom",
          path: ["sections", index, "title"],
          message: duplicateTitleMessage(section.title.trim()),
        });
      }
    });

    if (new Set(keys).size !== keys.length) {
      context.addIssue({ code: "custom", path: ["sections"], message: "Section keys must be unique" });
    }
  });

const cell = z.object({
  width: z.number().min(0).max(100),
  type: z.enum(["text", "image", "barcode", "qrcode"]).optional(),
  content: z.string().max(2000).nullable().optional(),
  html: z.string().max(10_000).nullable().optional(),
  image: z.string().max(400_000).nullable().optional(),
  imageHeight: z.number().int().min(8).max(40).optional(),
  align: z.enum(["left", "center", "right"]).optional(),
});

const banner = z.string().max(4_500_000).nullable();

export const rxPrintSchema = z.object({
  paper: z.enum(RX_PAPERS),
  orientation: z.enum(["portrait", "landscape"]),
  margins: z.object({ top: margin, right: margin, bottom: margin, left: margin }),
  fontSize: z.number().min(8).max(14),
  showHeader: z.boolean(),
  headerSpace: z.number().min(0).max(120),
  footerSpace: z.number().min(0).max(120).optional(),
  headerCells: z.array(cell).max(4),
  headerBanner: banner,
  patientFields: z.array(z.enum(RX_PATIENT_FIELDS)).min(1, "Show at least one patient field"),
  patientLabels: z.record(z.string(), z.string().max(30)),
  patientWidths: z.record(z.string(), z.number().min(5).max(100)),
  patientSizes: z.record(z.string(), z.number().min(0.3).max(8)).optional(),
  patientGap: z.number().min(0).max(2).optional(),
  patientSpaceTop: z.number().min(0).max(2).optional(),
  patientSpaceBottom: z.number().min(0).max(2).optional(),
  patientSpacing: z
    .record(
      z.string(),
      z.object({
        margin: z.object({ top: patientSide, right: patientSide, bottom: patientSide, left: patientSide }),
        padding: z.object({ top: patientSide, right: patientSide, bottom: patientSide, left: patientSide }),
      }),
    )
    .optional(),
  patientSamples: z.record(z.string(), z.string().max(60)).optional(),
  genderFormat: z.enum(["full", "short"]).optional(),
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

const historyItem = z.object({
  text: line,
  note: line,
  kind: z.string().max(12).optional(),
  duration: z.string().max(60).optional(),
  frequency: z.string().max(60).optional(),
  instruction: z.string().max(100).optional(),
  status: z.string().max(8).optional(),
  date: z.string().max(10).optional(),
  result: z.string().max(60).optional(),
  unit: z.string().max(30).optional(),
  relation: z.string().max(20).optional(),
  severity: z.string().max(10).optional(),
});

const medicine = z.object({
  name: line,
  generic: line,
  note: line,
  custom: z.boolean().optional(),
  form: z.string().max(30).optional(),
  steps: z
    .array(z.object({ frequency: line, instruction: line, duration: line }))
    .max(10),
});

const customItem = z.object({ text: line, duration: line, note: line });

const breastSide = z.object({
  ...(Object.fromEntries(RX_BREAST_FLAG_KEYS.map((key) => [key, z.boolean()])) as Record<(typeof RX_BREAST_FLAG_KEYS)[number], z.ZodBoolean>),
  ...(Object.fromEntries(RX_BREAST_TEXT_KEYS.map((key) => [key, z.string().max(255)])) as Record<(typeof RX_BREAST_TEXT_KEYS)[number], z.ZodString>),
});

export const rxContentSchema = z.object({
  complaints: z.array(z.object({ text: line, duration: line, note: line })).max(100),
  history: z.object(
    Object.fromEntries(RX_HISTORY_KEYS.map((key) => [key, z.array(historyItem).max(100)])) as Record<
      (typeof RX_HISTORY_KEYS)[number],
      z.ZodArray<typeof historyItem>
    >,
  ),
  vitals: z
    .object(Object.fromEntries(RX_VITAL_KEYS.map((key) => [key, z.string().trim().max(20)])) as Record<(typeof RX_VITAL_KEYS)[number], z.ZodString>)
    .extend({ temperature_unit: z.enum(["c", "f"]), weight_unit: z.enum(["kg", "lb"]), height_unit: z.enum(["cm", "in"]) }),
  bodyMetrics: z.object({
    activity_level: z.string().max(12),
    extra_calories: z.string().max(6),
    ideal_weight_unit: z.enum(["kg", "lb"]),
    bmi: z.string().max(10),
    bmi_category: z.string().max(20),
    bsa: z.string().max(10),
    bmr: z.string().max(10),
    tdee: z.string().max(10),
    ideal_weight: z.string().max(10),
    ideal_bmi: z.string().max(10),
    target_calories: z.string().max(10),
  }),
  gynaeHistory: z.object(Object.fromEntries(RX_GYNAE_HISTORY_KEYS.map((key) => [key, z.string().max(300)])) as Record<(typeof RX_GYNAE_HISTORY_KEYS)[number], z.ZodString>),
  gynaeExam: z.object(Object.fromEntries(RX_GYNAE_EXAM_KEYS.map((key) => [key, z.string().max(500)])) as Record<(typeof RX_GYNAE_EXAM_KEYS)[number], z.ZodString>),
  breastExam: z.object({ left: breastSide, right: breastSide }),
  observations: z.array(z.object({ text: line, note: line })).max(100),
  referrals: z.array(z.object({ name: z.string().trim().max(150), note: z.string().trim().max(300) })).max(10),
  specialNote: z.string().trim().max(2000),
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
    advices: z.array(z.string().max(300)).max(10),
  }),
  custom: z.record(customKey, z.array(customItem).max(RX_MAX_CUSTOM_ITEMS)).optional(),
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
    group: z.string().trim().max(60, "Group must be 60 characters or fewer").optional(),
    content: rxContentSchema.omit({ history: true, vitals: true, bodyMetrics: true, gynaeHistory: true, gynaeExam: true, breastExam: true }),
  })
  .refine(
    ({ content }) =>
      content.medicines.length +
        content.complaints.length +
        content.examinations.length +
        content.diagnoses.length +
        content.investigations.length +
        content.advices.length +
        Object.values(content.custom ?? {}).reduce((total, list) => total + list.length, 0) >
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
