import { capitalize, toISODate } from "@/lib/utils";
import {
  RX_BREAST_FLAG_KEYS,
  RX_BREAST_TEXT_KEYS,
  RX_GYNAE_EXAM_KEYS,
  RX_GYNAE_HISTORY_KEYS,
  RX_HISTORY_KEYS,
  RX_VITAL_KEYS,
  type RxBodyMetrics,
  type RxBreastExam,
  type RxBreastSide,
  type RxGynaeExam,
  type RxGynaeHistory,
  type RxContent,
  type RxFollowUp,
  type RxTemplateContent,
  type RxHistory,
  type RxHistoryItem,
  type RxHistoryKey,
  type RxMedicine,
  type RxMedicineStep,
  type RxPatient,
  type CatalogDrug,
  type RxVitalKey,
  type RxVitals,
} from "@/types/prescription";
import { customItemCount, mergeCustom, sanitizeCustom } from "./custom-sections";

export function emptyHistory(): RxHistory {
  return { conditions: [], medications: [], investigations: [], family: [], lifestyle: [], surgeries: [], allergies: [] };
}

export function emptyVitals(): RxVitals {
  return {
    bp: "",
    pulse: "",
    temperature: "",
    spo2: "",
    rr: "",
    weight: "",
    height: "",
    rbs: "",
    temperature_unit: "f",
    weight_unit: "kg",
    height_unit: "cm",
  };
}

export function emptyBodyMetrics(): RxBodyMetrics {
  return {
    activity_level: "",
    extra_calories: "",
    ideal_weight_unit: "kg",
    bmi: "",
    bmi_category: "",
    bsa: "",
    bmr: "",
    tdee: "",
    ideal_weight: "",
    ideal_bmi: "",
    target_calories: "",
  };
}

const blankRecord = <K extends string>(keys: readonly K[]) => Object.fromEntries(keys.map((key) => [key, ""])) as Record<K, string>;

export const emptyGynaeHistory = (): RxGynaeHistory => blankRecord(RX_GYNAE_HISTORY_KEYS);

export const emptyGynaeExam = (): RxGynaeExam => blankRecord(RX_GYNAE_EXAM_KEYS);

export function emptyBreastSide(): RxBreastSide {
  return {
    ...(Object.fromEntries(RX_BREAST_FLAG_KEYS.map((key) => [key, false])) as Pick<RxBreastSide, (typeof RX_BREAST_FLAG_KEYS)[number]>),
    ...blankRecord(RX_BREAST_TEXT_KEYS),
  };
}

export const emptyBreastExam = (): RxBreastExam => ({ left: emptyBreastSide(), right: emptyBreastSide() });

export function completeContent(content: RxContent): RxContent {
  const base = emptyContent();
  const fill = <T extends object>(blank: T, value: Partial<T> | null | undefined): T => ({ ...blank, ...(value && !Array.isArray(value) ? value : {}) });

  return {
    ...content,
    vitals: fill(base.vitals, content.vitals),
    bodyMetrics: fill(base.bodyMetrics, content.bodyMetrics),
    gynaeHistory: fill(base.gynaeHistory, content.gynaeHistory),
    gynaeExam: fill(base.gynaeExam, content.gynaeExam),
    breastExam: {
      left: fill(base.breastExam.left, content.breastExam?.left),
      right: fill(base.breastExam.right, content.breastExam?.right),
    },
  };
}

export function emptyFollowUp(): RxFollowUp {
  return { mode: "none", value: "", unit: "week", date: "", advices: [] };
}

export function emptyContent(): RxContent {
  return {
    complaints: [],
    history: emptyHistory(),
    vitals: emptyVitals(),
    bodyMetrics: emptyBodyMetrics(),
    gynaeHistory: emptyGynaeHistory(),
    gynaeExam: emptyGynaeExam(),
    breastExam: emptyBreastExam(),
    observations: [],
    examinations: [],
    diagnoses: [],
    investigations: [],
    medicines: [],
    advices: [],
    followUp: emptyFollowUp(),
    referrals: [],
    specialNote: "",
    custom: {},
  };
}

export function emptyStep(instruction = ""): RxMedicineStep {
  return { frequency: "", instruction, duration: "" };
}

export function emptyMedicine(): RxMedicine {
  return { name: "", generic: "", steps: [emptyStep()], note: "" };
}

export const VITAL_FIELDS: { key: RxVitalKey; label: string; unit: string }[] = [
  { key: "bp", label: "BP", unit: "mmHg" },
  { key: "pulse", label: "Heart rate", unit: "bpm" },
  { key: "temperature", label: "Temp", unit: "°F" },
  { key: "spo2", label: "SpO2", unit: "%" },
  { key: "rr", label: "RR", unit: "/min" },
  { key: "weight", label: "Weight", unit: "kg" },
  { key: "height", label: "Height", unit: "cm" },
  { key: "rbs", label: "RBS", unit: "mmol/L" },
];

export interface HistoryExtra {
  key: keyof Omit<RxHistoryItem, "text" | "note">;
  type: "text" | "date" | "select";
  placeholder: string;
  width: string;
  options?: { value: string; label: string }[];
}

const RELATIONS = ["father", "mother", "sibling", "grandparent", "child", "other"].map((value) => ({ value, label: capitalize(value) }));
const SEVERITIES = ["mild", "moderate", "severe"].map((value) => ({ value, label: capitalize(value) }));

export const HISTORY_TABS: {
  key: RxHistoryKey;
  label: string;
  prefix: string;
  notePlaceholder: string;
  printed?: boolean;
  extras: HistoryExtra[];
}[] = [
  {
    key: "conditions",
    label: "Disease",
    prefix: "Disease",
    notePlaceholder: "Note, e.g. on insulin",
    extras: [
      { key: "kind", type: "select", placeholder: "Type", width: "w-32", options: [{ value: "past", label: "Past" }, { value: "comorbidity", label: "Comorbidity" }] },
      { key: "duration", type: "text", placeholder: "Since, e.g. 5 years", width: "w-36" },
    ],
  },
  {
    key: "medications",
    label: "Medication",
    prefix: "On",
    notePlaceholder: "Note",
    extras: [
      { key: "frequency", type: "text", placeholder: "1+0+1", width: "w-24" },
      { key: "duration", type: "text", placeholder: "Duration", width: "w-28" },
      { key: "status", type: "select", placeholder: "Status", width: "w-28", options: [{ value: "current", label: "Current" }, { value: "past", label: "Past" }] },
    ],
  },
  {
    key: "investigations",
    label: "Investigations",
    prefix: "Investigation",
    notePlaceholder: "Note",
    extras: [
      { key: "date", type: "date", placeholder: "Date", width: "w-36" },
      { key: "result", type: "text", placeholder: "Result", width: "w-24" },
      { key: "unit", type: "text", placeholder: "Unit", width: "w-20" },
    ],
  },
  {
    key: "family",
    label: "Family",
    prefix: "Family",
    notePlaceholder: "Note",
    extras: [{ key: "relation", type: "select", placeholder: "Relation", width: "w-32", options: RELATIONS }],
  },
  {
    key: "lifestyle",
    label: "Lifestyle",
    prefix: "Lifestyle",
    notePlaceholder: "Detail, e.g. 10 cigarettes a day",
    extras: [{ key: "duration", type: "text", placeholder: "For, e.g. 3 years", width: "w-36" }],
  },
  {
    key: "surgeries",
    label: "Surgical",
    prefix: "Surgery",
    notePlaceholder: "Note",
    extras: [{ key: "date", type: "date", placeholder: "Date", width: "w-36" }],
  },
  {
    key: "allergies",
    label: "Allergy",
    prefix: "Allergy",
    notePlaceholder: "Reaction, e.g. skin rash",
    printed: false,
    extras: [{ key: "severity", type: "select", placeholder: "Severity", width: "w-32", options: SEVERITIES }],
  },
];

export function vitalUnit(key: RxVitalKey, vitals: RxVitals, fallback: string) {
  if (key === "temperature") return vitals.temperature_unit === "c" ? "°C" : "°F";
  if (key === "weight") return vitals.weight_unit;
  if (key === "height") return vitals.height_unit;
  return fallback;
}

export function vitalLines(vitals: RxVitals) {
  return VITAL_FIELDS.filter((field) => vitals[field.key].trim()).map(
    (field) => `${field.label}: ${vitals[field.key].trim()} ${vitalUnit(field.key, vitals, field.unit)}`,
  );
}

export function bodyMetricLines(metrics: RxBodyMetrics) {
  const lines: [string, string, string][] = [
    ["BMI", metrics.bmi ? `${metrics.bmi}${metrics.bmi_category ? ` (${metrics.bmi_category})` : ""}` : "", ""],
    ["BSA", metrics.bsa, "m²"],
    ["BMR", metrics.bmr, "kcal"],
    ["TDEE", metrics.tdee, "kcal"],
    ["Ideal weight", metrics.ideal_weight, metrics.ideal_weight_unit],
    ["Ideal BMI", metrics.ideal_bmi, ""],
    ["Target daily calories", metrics.target_calories, "kcal"],
  ];

  return lines.filter(([, value]) => value).map(([label, value, unit]) => `${label}: ${value}${unit ? ` ${unit}` : ""}`);
}

export function historyDetail(tab: RxHistoryKey, item: RxHistoryItem) {
  const extras = HISTORY_TABS.find((definition) => definition.key === tab)?.extras ?? [];
  const parts = extras
    .map((extra) => {
      const value = (item[extra.key] ?? "").trim();
      if (!value) return "";
      if (extra.type === "date") return new Intl.DateTimeFormat("en", { dateStyle: "medium" }).format(new Date(`${value}T00:00:00`));
      if (extra.type === "select") return extra.options?.find((option) => option.value === value)?.label ?? value;
      return value;
    })
    .filter(Boolean);

  return parts.join(", ");
}

export function historyGroups(history: RxHistory) {
  return HISTORY_TABS.filter((tab) => tab.printed !== false)
    .map((tab) => ({
      key: tab.key,
      label: tab.label,
      items: (history[tab.key] ?? []).filter((item) => item.text.trim()).map((item) => ({ ...item, detail: historyDetail(tab.key, item) })),
    }))
    .filter((group) => group.items.length > 0);
}

type FollowUpUnit = RxFollowUp["unit"];

const MONTH_NAMES = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
const DAY_MS = 86_400_000;

/** A `YYYY-MM-DD` date as midnight UTC, so adding days never trips over daylight saving. */
function parseDay(value: string | null | undefined): Date | null {
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? "");
  if (!match) return null;
  const day = new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])));

  return Number.isNaN(day.getTime()) ? null : day;
}

/** 05 Dec, 2026 */
function formatDay(day: Date) {
  return `${String(day.getUTCDate()).padStart(2, "0")} ${MONTH_NAMES[day.getUTCMonth()]}, ${day.getUTCFullYear()}`;
}

/** Adds a period; a month lands on the same day of the month, or its last day (31 Jan + 1 month = 28 Feb). */
function addPeriod(from: Date, count: number, unit: FollowUpUnit) {
  if (unit === "month") {
    const year = from.getUTCFullYear();
    const month = from.getUTCMonth() + count;
    const lastDay = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();

    return new Date(Date.UTC(year, month, Math.min(from.getUTCDate(), lastDay)));
  }

  return new Date(from.getTime() + count * (unit === "week" ? 7 : 1) * DAY_MS);
}

/** The period from one date to a later one, in the largest whole unit: months, then weeks, then days. */
function periodBetween(from: Date, to: Date): { count: number; unit: FollowUpUnit } | null {
  const days = Math.round((to.getTime() - from.getTime()) / DAY_MS);
  if (days <= 0) return null;

  const months = (to.getUTCFullYear() - from.getUTCFullYear()) * 12 + to.getUTCMonth() - from.getUTCMonth();
  if (months > 0 && addPeriod(from, months, "month").getTime() === to.getTime()) return { count: months, unit: "month" };
  if (days % 7 === 0) return { count: days / 7, unit: "week" };

  return { count: days, unit: "day" };
}

/** After 7 Days */
function afterLabel(count: number | string, unit: FollowUpUnit) {
  const name = unit.charAt(0).toUpperCase() + unit.slice(1);

  return `After ${count} ${name}${Number(count) === 1 ? "" : "s"}`;
}

/**
 * The follow-up as written on the prescription. Given the prescription date, both ways of choosing it
 * read the same: "After 7 Days (05 Dec, 2026)". A chosen date is turned into the period that leads to it.
 */
export function followUpText(followUp: RxFollowUp, prescribedOn?: string | null) {
  const from = parseDay(prescribedOn);

  if (followUp.mode === "as_needed") return "As needed";
  if (followUp.mode === "after" && followUp.value) {
    const label = afterLabel(followUp.value, followUp.unit);
    const count = Number(followUp.value);
    if (!from || !Number.isInteger(count) || count <= 0) return label;

    return `${label} (${formatDay(addPeriod(from, count, followUp.unit))})`;
  }
  if (followUp.mode === "date") {
    const on = parseDay(followUp.date);
    if (!on) return "";
    const period = from ? periodBetween(from, on) : null;

    return period ? `${afterLabel(period.count, period.unit)} (${formatDay(on)})` : `On ${formatDay(on)}`;
  }

  return "";
}

export function stepText(step: RxMedicineStep) {
  return [step.frequency, step.instruction, step.duration].filter(Boolean).join(" - ");
}

export function isContentEmpty(content: RxContent) {
  const hasHistory = RX_HISTORY_KEYS.some((key) => (content.history[key] ?? []).length > 0);
  const hasVitals = RX_VITAL_KEYS.some((key) => content.vitals[key].trim());

  return (
    !hasHistory &&
    !hasVitals &&
    content.complaints.length +
      content.examinations.length +
      content.diagnoses.length +
      content.investigations.length +
      content.observations.length +
      content.medicines.length +
      content.referrals.length +
      content.advices.length ===
      0 &&
    !content.specialNote.trim() &&
    customItemCount(content.custom) === 0 &&
    !followUpText(content.followUp)
  );
}

export function samplePatient(): RxPatient {
  return {
    id: 0,
    code: "PT-000001",
    name: "Abdul Karim",
    phone: "01912 300000",
    age: "54",
    gender: "male",
    weight: "72",
    bloodGroup: "B+",
    dateOfBirth: null,
    height: "",
    allergies: [],
    conditions: [],
    email: "",
    city: "",
    address: "",
    guardianName: "",
    guardianPhone: "",
    notes: "",
  };
}

export function sampleContent(): RxContent {
  return {
    ...emptyContent(),
    complaints: [
      { text: "Chest tightness on exertion", duration: "2 weeks", note: "" },
      { text: "Occasional palpitation", duration: "", note: "at night" },
    ],
    history: {
      ...emptyHistory(),
      conditions: [{ text: "Hypertension", note: "since 2019" }],
    },
    vitals: { ...emptyVitals(), bp: "150/95", pulse: "86" },
    examinations: [{ text: "Heart: S1 S2 normal", value: "" }],
    diagnoses: [
      { text: "Hypertension", certainty: "confirmed" },
      { text: "Ischaemic heart disease", certainty: "suspected" },
    ],
    investigations: [
      { text: "ECG", instruction: "" },
      { text: "Echocardiogram", instruction: "" },
      { text: "Lipid profile", instruction: "12 hours fasting" },
    ],
    medicines: [
      {
        name: "Tablet Amdocal 5 mg",
        generic: "Amlodipine",
        note: "",
        steps: [{ frequency: "1+0+0", instruction: "After meal", duration: "1 month" }],
      },
      {
        name: "Tab. Atova 10 mg",
        generic: "Atorvastatin",
        note: "",
        steps: [{ frequency: "0+0+1", instruction: "At bedtime", duration: "1 month" }],
      },
    ],
    advices: ["Take less salt and oily food", "Walk for 30 minutes every day"],
    followUp: { mode: "after", value: "1", unit: "month", date: "", advices: ["with reports"] },
  };
}

export function today() {
  return toISODate(new Date());
}

export function drugTitle(drug: CatalogDrug) {
  return `${drug.form} ${drug.brand} ${drug.strength}`;
}

const sameText = (a: string, b: string) => a.trim().toLowerCase() === b.trim().toLowerCase();

function mergeByText<T extends { text: string }>(current: T[], incoming: T[]) {
  const kept = current.filter((item) => item.text.trim());
  const added = incoming.filter((item) => item.text.trim() && !kept.some((existing) => sameText(existing.text, item.text)));

  return [...kept, ...added.map((item) => structuredClone(item))];
}

function mergeMedicines(current: RxContent["medicines"], incoming: RxContent["medicines"]) {
  const kept = current.filter((item) => item.name.trim());
  const added = incoming.filter((item) => item.name.trim() && !kept.some((existing) => sameText(existing.name, item.name)));

  return [...kept, ...added.map((item) => structuredClone(item))];
}

export function contentItemCount(content: RxTemplateContent | RxContent) {
  return (
    content.complaints.length +
    content.examinations.length +
    content.observations.length +
    content.referrals.length +
    content.diagnoses.length +
    content.investigations.length +
    content.advices.length +
    content.medicines.filter((item) => item.name.trim()).length +
    customItemCount(content.custom)
  );
}

export function mergeTemplate(content: RxContent, template: RxTemplateContent, customKeys?: Iterable<string>): RxContent {
  const advices = content.advices.filter((item) => item.trim());

  return {
    ...content,
    complaints: mergeByText(content.complaints, template.complaints),
    examinations: mergeByText(content.examinations, template.examinations),
    observations: mergeByText(content.observations, template.observations),
    diagnoses: mergeByText(content.diagnoses, template.diagnoses),
    investigations: mergeByText(content.investigations, template.investigations),
    medicines: mergeMedicines(content.medicines, template.medicines),
    advices: [
      ...advices,
      ...template.advices.filter((item) => item.trim() && !advices.some((existing) => sameText(existing, item))),
    ],
    followUp: content.followUp.mode === "none" ? structuredClone(template.followUp) : content.followUp,
    referrals: content.referrals.length > 0 ? content.referrals : structuredClone(template.referrals),
    specialNote: content.specialNote.trim() ? content.specialNote : template.specialNote,
    custom: mergeCustom(content.custom, customKeys ? sanitizeCustom(template.custom, customKeys) : template.custom),
  };
}

export function replaceWithTemplate(content: RxContent, template: RxTemplateContent, customKeys?: Iterable<string>): RxContent {
  return {
    ...emptyContent(),
    ...structuredClone(template),
    history: content.history,
    vitals: content.vitals,
    bodyMetrics: content.bodyMetrics,
    gynaeHistory: content.gynaeHistory,
    gynaeExam: content.gynaeExam,
    breastExam: content.breastExam,
    custom: mergeCustom({}, customKeys ? sanitizeCustom(template.custom, customKeys) : template.custom),
  };
}

const label = (value: string) => (value ? value.charAt(0).toUpperCase() + value.slice(1) : "");
const joined = (parts: (string | false | undefined)[]) => parts.filter(Boolean).join(", ");
const shortDate = (value: string) =>
  /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Intl.DateTimeFormat("en", { dateStyle: "medium" }).format(new Date(`${value}T00:00:00`)) : value;
const withNote = (text: string, note: string) => (text && note ? `${text} (${note})` : text || note);

export function gynaeHistoryLines(history: RxGynaeHistory) {
  const h = history;
  const obstetric = h.gravida || h.para_term || h.abortions || h.living_children
    ? `G${h.gravida || 0} P${h.para_term || 0}+${h.para_preterm || 0} A${h.abortions || 0} L${h.living_children || 0}`
    : "";
  const married = joined([h.married_years && `${h.married_years}y`, h.married_months && `${h.married_months}m`]);

  return [
    withNote(joined([label(h.cycle_type), h.menstrual_days && `MP ${h.menstrual_days} days`, h.cycle_days && `MC ${h.cycle_days} days`, h.menarche_age && `Menarche ${h.menarche_age}y`, h.menopause_age && `Menopause ${h.menopause_age}y`]), h.cycle_note),
    joined([h.lmp && `LMP: ${withNote(shortDate(h.lmp), h.lmp_note)}`, h.edd && `EDD: ${withNote(shortDate(h.edd), h.edd_note)}`]),
    withNote(joined([label(h.marital_status), married && `married for ${married}`, obstetric, h.last_child_age && `last child ${h.last_child_age}`]), h.obstetric_note),
    withNote(h.contraception_method ? `Contraception: ${label(h.contraception_method.replace("btl", "tubal ligation").replace("iud", "IUD"))}` : "", h.contraception_note),
  ].filter(Boolean);
}

export function gynaeExamLines(exam: RxGynaeExam) {
  const e = exam;
  const uterus = (size: string, unit: string, note: string) => (size ? withNote(`Uterus ${size} ${unit === "week" ? "weeks" : unit || ""}`.trim(), note) : note && `Uterus: ${note}`);

  return [
    joined([e.sfh && `SFH ${e.sfh} cm`, e.fetal_movement && `FM ${e.fetal_movement}`, e.fhs_status && `FHS ${e.fhs_status}${e.fhs_rate ? ` ${e.fhs_rate} bpm` : ""}`, e.presentation && `Presentation ${e.presentation}`]),
    joined([e.os && `OS ${e.os}`, e.cervix && `Cervix ${e.cervix}`, e.effacement && `Effacement ${e.effacement}`, e.station && `Station ${e.station}`, e.membrane && `Membrane ${e.membrane}`]),
    joined([e.abdomen_status && `Abdomen ${e.abdomen_status === "nad" ? "NAD" : "abnormal"}`, uterus(e.abdomen_uterus_size, e.abdomen_uterus_unit, e.abdomen_uterus_note), e.abdomen_lump && `Lump ${e.abdomen_lump}`]),
    joined([e.pv_inspection && `PV inspection ${e.pv_inspection}`, e.speculum_cervix && `Speculum cervix ${e.speculum_cervix}`]),
    joined([uterus(e.bimanual_uterus_size, e.bimanual_uterus_unit, e.bimanual_uterus_note), e.fornices && `Fornices ${e.fornices}`, e.cmt && `CMT ${e.cmt}`, e.bleeding && `Bleeding ${e.bleeding}`]),
    withNote(e.wound_status ? `Abdominal wound ${e.wound_status}` : "", e.wound_note),
    e.other_findings,
  ].filter(Boolean);
}

export function breastExamLines(exam: RxBreastExam) {
  const lines = (side: RxBreastSide, name: string) => {
    const quadrants = (["uoq", "uiq", "loq", "liq"] as const).filter((key) => side[`lump_${key}`]).map((key) => key.toUpperCase());
    const lump = side.lump
      ? joined([`Lump${quadrants.length ? ` (${quadrants.join("/")})` : ""}`, side.lump_size && `${side.lump_size} ${side.lump_size_unit}`.trim(), side.margin, side.temperature, side.skin, side.consistency, side.mobility])
      : "";
    const nipple = joined([side.nipple_retraction && "retraction", side.nipple_erosion && "erosion", side.nipple_crack && "crack", side.nipple_discoloration && "discoloration", side.nipple_other]);
    const nodes = joined([side.node_pectoral && "pectoral", side.node_medial && "medial", side.node_lateral && "lateral", side.node_apical && "apical", side.node_count && `${side.node_count} nodes`, side.node_size && `${side.node_size} ${side.node_size_unit}`.trim(), side.lymph_other]);
    const text = [lump, nipple && `Nipple: ${nipple}`, nodes && `Axilla: ${nodes}`, side.note].filter(Boolean).join("; ");

    return text ? `${name}: ${text}` : "";
  };

  return [lines(exam.left, "Left breast"), lines(exam.right, "Right breast")].filter(Boolean);
}
