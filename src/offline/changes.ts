import { canKeepMine, itemsOf, text, type Json, type Waiting } from "./data.ts";
import { idOf } from "./desk.ts";
import type { Records } from "./records.ts";

/** A change that was not sent yet, in the words of the website. */
export interface ChangeRow {
  seq: number;
  type: string;
  uuid: string;
  title: string;
  state: Waiting["state"];
  message: string | null;
  canRetry: boolean;
  canKeepMine: boolean;
  /** The server has no copy when the record was deleted there. */
  hasServerCopy: boolean;
  /** Where the person can correct it. */
  href: string | null;
  /** What differs between this browser and the server. */
  parts: { label: string; mine: string; theirs: string }[];
}

const KINDS: Record<string, string> = {
  patient: "Patient",
  appointment: "Visit",
  prescription: "Prescription",
  vital: "Vitals",
  dosage_default: "Default dose",
  rx_template: "Template",
  rx_setting: "Prescription settings",
  patient_bill: "Bill",
};

const PATIENT: Record<string, string> = {
  name: "Name",
  phone: "Phone",
  age: "Age",
  date_of_birth: "Date of birth",
  gender: "Gender",
  weight: "Weight",
  height: "Height",
  blood_group: "Blood group",
  allergies: "Allergies",
  conditions: "Conditions",
  email: "Email",
  city: "City",
  address: "Address",
  guardian_name: "Guardian",
  guardian_phone: "Guardian phone",
  notes: "Notes",
};

const VISIT: Record<string, string> = { patient_name: "Name", patient_phone: "Phone", date: "Date", status: "Status", visit_type: "Visit type", reason: "Reason" };

const SECTIONS: Record<string, string> = {
  complaints: "Complaints",
  examinations: "Examination",
  diagnoses: "Diagnosis",
  investigations: "Investigations",
  advices: "Advice",
  specialNote: "Special note",
};

const list = (value: unknown): string => (Array.isArray(value) ? value.map(text).filter(Boolean).join(", ") : text(value));
const pairs = (data: Json, labels: Record<string, string>) => Object.entries(labels).map(([key, label]): [string, string] => [label, list(data[key])]);
const step = (row: Json) => [row.frequency, row.instruction, row.duration].map(text).filter(Boolean).join(", ");

function medicines(content: Json): string {
  return itemsOf(content, "medicines")
    .map((row) => [text(row.name), ...(row.steps ?? []).map((dose: Json) => `   ${step(dose)}`)].join("\n"))
    .join("\n");
}

/** The words of any part of a prescription, whatever its shape is. */
function words(value: unknown, key = ""): string {
  if (value === null || value === undefined || typeof value === "boolean" || /^(id|uuid|key|lang|language)$/i.test(key)) return "";
  if (Array.isArray(value)) return value.map((item) => words(item)).filter(Boolean).join("\n");
  if (typeof value === "object") {
    return Object.entries(value)
      .map(([name, item]) => words(item, name))
      .filter(Boolean)
      .join(" ");
  }
  return text(value);
}

function parts(type: string, data: Json): [string, string][] {
  const content: Json = data.content ?? {};
  switch (type) {
    case "patient":
      return pairs(data, PATIENT);
    case "appointment":
      return pairs(data, VISIT);
    case "prescription": {
      const shown = new Set([...Object.keys(SECTIONS), "medicines", "followUp"]);
      return [
        ["Status", text(data.status)],
        ["Date", text(data.date)],
        ...Object.entries(SECTIONS).map(([key, label]): [string, string] => [label, words(content[key])]),
        ["Medicines", medicines(content)],
        ["Follow-up", words(content.followUp)],
        ["Other parts", Object.keys(content).filter((key) => !shown.has(key)).map((key) => words(content[key])).filter(Boolean).join("\n")],
      ];
    }
    case "vital":
      return [["Vitals", Object.entries(data.vitals ?? {}).filter(([, value]) => text(value)).map(([key, value]) => `${key}: ${text(value)}`).join(", ")]];
    case "dosage_default":
      return [["Medicine", text(data.medicine_name)], ["Dose", (data.steps ?? []).map(step).join("\n")]];
    case "rx_template":
      return [["Name", text(data.name)], ["Group", text(data.group)], ["Medicines", medicines(content)], ["Advice", words(content.advices)]];
    default:
      return [];
  }
}

function title(records: Records, change: Waiting): string {
  const { data, type } = change;
  const kind = KINDS[type] ?? type;
  const about = data.patient_name ?? data.medicine_name ?? data.name ?? records.byUuid("patient", data.patient_uuid)?.data.name;
  return [change.operation === "delete" ? `Removed ${kind.toLowerCase()}` : kind, about, type === "prescription" ? data.number : null, type === "appointment" ? data.date : null, type === "patient_bill" ? `${data.temporary_number} · ${data.paid} taka taken` : null].map(text).filter(Boolean).join(" · ");
}

function place(records: Records, change: Waiting, home: string): string | null {
  const id = idOf(records.byUuid(change.type, change.uuid));
  if (id === null) return null;
  if (change.type === "patient") return `/dashboard/prescriptions/patients/${id}`;
  if (change.type === "prescription") return `/dashboard/prescriptions/write/${id}`;
  if (change.type === "appointment") return `${home}/appointments/${id}/edit`;
  return null;
}

/** One row for each record, with its newest change. */
export function changeRows(records: Records, home = "/dashboard"): ChangeRow[] {
  const latest = new Map<string, Waiting>();
  for (const change of records.waiting()) {
    const key = `${change.type} ${change.uuid}`;
    const known = latest.get(key);
    // A record the server refused is shown with what it refused.
    if (!known || known.state === "waiting") latest.set(key, change);
  }
  return [...latest.values()].map((change) => {
    const theirs = new Map(change.server ? parts(change.type, change.server) : []);
    return {
      seq: change.seq,
      type: change.type,
      uuid: change.uuid,
      title: title(records, change),
      state: change.state,
      message: change.message,
      canRetry: ["subscription_required", "invalid", "not_allowed", "missing"].includes(change.code ?? ""),
      canKeepMine: canKeepMine(change),
      hasServerCopy: change.server !== null,
      href: change.code === "invalid" ? place(records, change, home) : null,
      parts:
        change.state === "conflict"
          ? parts(change.type, change.data)
              .map(([label, mine]) => ({ label, mine, theirs: theirs.get(label) ?? "" }))
              .filter((part) => part.mine !== part.theirs)
          : [],
    };
  });
}
