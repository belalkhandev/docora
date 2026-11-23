import { toISODate } from "@/lib/utils";
import {
  RX_HISTORY_KEYS,
  RX_VITAL_KEYS,
  type RxContent,
  type RxFollowUp,
  type RxTemplateContent,
  type RxHistory,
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
  return { bp: "", pulse: "", temperature: "", spo2: "", rr: "", weight: "", height: "", rbs: "" };
}

export function emptyFollowUp(): RxFollowUp {
  return { mode: "none", value: "", unit: "week", date: "", advices: [] };
}

export function emptyContent(): RxContent {
  return {
    complaints: [],
    history: emptyHistory(),
    vitals: emptyVitals(),
    examinations: [],
    diagnoses: [],
    investigations: [],
    medicines: [],
    advices: [],
    followUp: emptyFollowUp(),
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
  { key: "pulse", label: "Pulse", unit: "/min" },
  { key: "temperature", label: "Temp", unit: "°F" },
  { key: "spo2", label: "SpO2", unit: "%" },
  { key: "rr", label: "RR", unit: "/min" },
  { key: "weight", label: "Weight", unit: "kg" },
  { key: "height", label: "Height", unit: "cm" },
  { key: "rbs", label: "RBS", unit: "mmol/L" },
];

export const HISTORY_TABS: { key: RxHistoryKey; label: string; prefix: string; notePlaceholder: string; printed?: boolean }[] = [
  { key: "conditions", label: "Disease", prefix: "Disease", notePlaceholder: "Note, e.g. on insulin" },
  { key: "medications", label: "Medication", prefix: "On", notePlaceholder: "Dose, e.g. 1+0+1" },
  { key: "investigations", label: "Investigations", prefix: "Investigation", notePlaceholder: "Result or date" },
  { key: "family", label: "Family", prefix: "Family", notePlaceholder: "Relation, e.g. father" },
  { key: "lifestyle", label: "Lifestyle", prefix: "Lifestyle", notePlaceholder: "Detail, e.g. 10 cigarettes a day" },
  { key: "surgeries", label: "Surgical", prefix: "Surgery", notePlaceholder: "Year or note" },
  { key: "allergies", label: "Allergy", prefix: "Allergy", notePlaceholder: "Reaction, e.g. skin rash", printed: false },
];

export function vitalLines(vitals: RxVitals) {
  return VITAL_FIELDS.filter((field) => vitals[field.key].trim()).map(
    (field) => `${field.label}: ${vitals[field.key].trim()} ${field.unit}`,
  );
}

export function historyGroups(history: RxHistory) {
  return HISTORY_TABS.filter((tab) => tab.printed !== false)
    .map((tab) => ({
      key: tab.key,
      label: tab.label,
      items: (history[tab.key] ?? []).filter((item) => item.text.trim()),
    }))
    .filter((group) => group.items.length > 0);
}

export function followUpText(followUp: RxFollowUp) {
  if (followUp.mode === "as_needed") return "As needed";
  if (followUp.mode === "after" && followUp.value) {
    const count = Number(followUp.value);
    return `After ${followUp.value} ${followUp.unit}${count === 1 ? "" : "s"}`;
  }
  if (followUp.mode === "date" && followUp.date) {
    return `On ${new Intl.DateTimeFormat("en", { dateStyle: "medium" }).format(new Date(`${followUp.date}T00:00:00`))}`;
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
      content.medicines.length +
      content.advices.length ===
      0 &&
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
        name: "Tab. Amdocal 5 mg",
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
    diagnoses: mergeByText(content.diagnoses, template.diagnoses),
    investigations: mergeByText(content.investigations, template.investigations),
    medicines: mergeMedicines(content.medicines, template.medicines),
    advices: [
      ...advices,
      ...template.advices.filter((item) => item.trim() && !advices.some((existing) => sameText(existing, item))),
    ],
    followUp: content.followUp.mode === "none" ? structuredClone(template.followUp) : content.followUp,
    custom: mergeCustom(content.custom, customKeys ? sanitizeCustom(template.custom, customKeys) : template.custom),
  };
}

export function replaceWithTemplate(content: RxContent, template: RxTemplateContent, customKeys?: Iterable<string>): RxContent {
  return {
    ...emptyContent(),
    ...structuredClone(template),
    history: content.history,
    vitals: content.vitals,
    custom: mergeCustom({}, customKeys ? sanitizeCustom(template.custom, customKeys) : template.custom),
  };
}
