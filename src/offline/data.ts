// eslint-disable-next-line @typescript-eslint/no-explicit-any -- records keep the server's own shape
export type Json = Record<string, any>;

/** One patient, visit, prescription and so on, as this browser knows it. Never changed in place. */
export interface Rec {
  type: string;
  id: number;
  uuid: string;
  onlineId: number | null;
  version: number | null;
  data: Json;
  /** The server's copy, while a change made here waits. */
  base: Json | null;
  baseVersion: number | null;
  /** An old prescription of which only the summary is here. */
  partial: boolean;
  called: string | null;
  gone: boolean;
  /** The server was asked whether it knows the patient of this visit. */
  asked?: boolean;
}

/** A change that the server has not accepted yet. */
export interface Waiting {
  seq: number;
  changeId: string;
  type: string;
  uuid: string;
  operation: "upsert" | "delete";
  baseVersion: number | null;
  madeAt: string;
  data: Json;
  state: "waiting" | "conflict" | "rejected";
  /** Sent at least once, so the server may have it although no answer came. */
  tried: boolean;
  code: string | null;
  message: string | null;
  server: Json | null;
  serverVersion: number | null;
}

/** A serial given here while offline that somebody else had already. */
export interface MovedSerial {
  name: string;
  phone: string;
  date: string;
  from: string;
  to: string;
}

export interface Drug {
  id: number;
  uuid: string | null;
  brand: string;
  generic: string;
  form: string;
  strength: string;
  display_name: string;
  match_key: string;
  company: string | null;
  classes: string[];
  doctor_id: number | null;
  organization_id: number | null;
  is_active: boolean;
}

export interface Term {
  id: number;
  en: string | null;
  bn: string | null;
}

export class Refusal extends Error {
  readonly status: number;
  readonly errors: Record<string, string[]>;

  constructor(status: number, message: string, errors: Record<string, string[]> = {}) {
    super(message);
    this.status = status;
    this.errors = errors;
  }

  /** The server could not be reached. */
  get offline(): boolean {
    return this.status === 0;
  }
}

/** Ids of records made here start where the server's will never be. */
export const FIRST_LOCAL_ID = 2 ** 40;

export const isProblem = (change: Waiting) => change.state !== "waiting";

const order: Record<string, number> = { draft: 0, finalized: 1, voided: 2 };

/** The server never lets a saved prescription become a draft again, nor a cancelled one come back. */
export const canKeepMine = (change: Waiting) =>
  change.type !== "prescription" || (order[change.server?.status] ?? 0) <= (order[change.data.status] ?? 0);

export const text = (value: unknown): string => (value === null || value === undefined ? "" : String(value).trim());
export const lower = (value: unknown): string => text(value).toLowerCase();
export const blankToNull = (value: unknown): string | null => text(value) || null;

export function int(value: unknown, otherwise = 0): number {
  const number = typeof value === "boolean" ? Number.NaN : Number(value ?? Number.NaN);
  return Number.isInteger(number) && text(value) !== "" ? number : otherwise;
}

export function listOf(value: unknown): string[] {
  if (Array.isArray(value)) return value;
  return typeof value === "string" && value.startsWith("[") ? JSON.parse(value) : [];
}

export const itemsOf = (content: Json | null | undefined, key: string): Json[] =>
  Array.isArray(content?.[key]) ? content[key].filter((row: unknown) => row !== null && typeof row === "object") : [];

export const seriesOf = (visitType: unknown): "regular" | "report" => ((visitType ?? "new") === "new" ? "regular" : "report");

export const serialLabel = (visit: Json): number | string => (seriesOf(visit.visit_type) === "regular" ? visit.serial : `R-${visit.serial}`);

/** 01XXXXXXXXX, or null when it is not a mobile number of Bangladesh. */
export function mobile(input: unknown): string | null {
  let digits = text(input).replace(/\D/g, "");
  if (digits.length === 13 && digits.startsWith("880")) digits = `0${digits.slice(3)}`;
  if (digits.length === 10 && digits.startsWith("1")) digits = `0${digits}`;
  return /^01[3-9]\d{8}$/.test(digits) ? digits : null;
}

export const phonePattern = /^\+?[0-9\s-]{10,18}$/;

export function randomCode(length: number): string {
  const letters = "23456789ABCDEFGHJKMNPQRSTUVWXYZ";
  let code = "";
  while (code.length < length) {
    for (const byte of crypto.getRandomValues(new Uint8Array(length * 2))) {
      // Larger bytes would make the first letters more likely than the rest.
      if (byte < Math.floor(256 / letters.length) * letters.length && code.length < length) code += letters[byte % letters.length];
    }
  }
  return code;
}

const day = (value: string) => new Date(`${value.slice(0, 10)}T00:00:00Z`);

const lastOf = (year: number, month: number) => new Date(Date.UTC(year, month + 1, 0)).getUTCDate();

const monthsLater = (from: Date, count: number) =>
  new Date(Date.UTC(from.getUTCFullYear(), from.getUTCMonth() + count, Math.min(from.getUTCDate(), lastOf(from.getUTCFullYear(), from.getUTCMonth() + count))));

export function addDays(date: string, count: number): string {
  return new Date(day(date).getTime() + count * 86_400_000).toISOString().slice(0, 10);
}

/** The day a follow-up falls on, the server's `FollowUpDate`. */
export function followUpDay(content: Json | null | undefined, writtenOn: string | null | undefined): string | null {
  const followUp = content?.followUp;
  if (!followUp || typeof followUp !== "object") return null;
  if (followUp.mode === "date") return /^\d{4}-\d{2}-\d{2}$/.test(text(followUp.date)) ? text(followUp.date) : null;
  const count = int(followUp.value);
  if (followUp.mode !== "after" || !writtenOn || count < 1 || count > 730) return null;
  if (followUp.unit === "month") return monthsLater(day(writtenOn), count).toISOString().slice(0, 10);
  return addDays(writtenOn, count * (followUp.unit === "week" ? 7 : 1));
}

/** "5y 3m", "2m 4d" or "3d", the server's `AgeLabel`. */
export function ageLabel(birthDate: string, today: string): string {
  const born = day(birthDate);
  const now = day(today);
  if (now < born) return "0d";
  let months = (now.getUTCFullYear() - born.getUTCFullYear()) * 12 + now.getUTCMonth() - born.getUTCMonth();
  if (monthsLater(born, months) > now) months--;
  const days = Math.round((now.getTime() - monthsLater(born, months).getTime()) / 86_400_000);
  const years = Math.floor(months / 12);
  const rest = months % 12;
  if (years > 0) return rest > 0 ? `${years}y ${rest}m` : `${years}y`;
  if (rest > 0) return days > 0 ? `${rest}m ${days}d` : `${rest}m`;
  return `${days}d`;
}

/** Whole years on a day, from the birth date or the written age. */
export function yearsOn(person: Json | null | undefined, on: string): number | null {
  const birth = text(person?.date_of_birth);
  if (/^\d{4}-\d{2}-\d{2}/.test(birth)) {
    const early = on.slice(5, 10) < birth.slice(5, 10);
    return int(on.slice(0, 4)) - int(birth.slice(0, 4)) - (early ? 1 : 0);
  }
  const age = text(person?.age);
  return age === "" ? null : int(/^(\d+)\s*y/i.exec(age)?.[1]);
}

const groups = ["conditions", "medications", "investigations", "family", "lifestyle", "surgeries", "allergies"];

/** A prescription with nothing on it, the server's `RxDefaults::content()`. */
export const emptyContent = (): Json => ({
  ...Object.fromEntries(["complaints", "observations", "referrals", "examinations", "diagnoses", "investigations", "medicines", "advices"].map((key) => [key, []])),
  history: Object.fromEntries(groups.map((key) => [key, []])),
  vitals: { bp: "", pulse: "", temperature: "", spo2: "", rr: "", weight: "", height: "", rbs: "", temperature_unit: "f", weight_unit: "kg", height_unit: "cm" },
  bodyMetrics: { ideal_weight_unit: "kg" },
  gynaeHistory: {},
  gynaeExam: {},
  breastExam: { left: {}, right: {} },
  specialNote: "",
  followUp: { mode: "none", value: "", unit: "day", date: "", note: "", advices: [] },
  custom: {},
});

function filled(value: unknown): boolean {
  if (value === null || value === undefined || value === false) return false;
  if (Array.isArray(value)) return value.some(filled);
  if (typeof value === "object") return Object.entries(value).some(([key, item]) => !key.endsWith("_unit") && filled(item));
  return text(value) !== "";
}

/** Nothing written yet, the server's `RxDefaults::isBlank`. Weight and height come from the patient's record, so they alone do not count. */
export function isBlankContent(content: Json): boolean {
  const { weight, height, ...vitals } = content.vitals ?? {};
  void weight;
  void height;
  const followUp = content.followUp ?? {};
  const written = ["complaints", "history", "observations", "examinations", "diagnoses", "investigations", "medicines", "advices", "referrals", "specialNote", "custom", "gynaeHistory", "gynaeExam", "breastExam"];
  return !filled([...written.map((key) => content[key]), vitals, (followUp.mode ?? "none") !== "none" && followUp.mode, followUp.advices]);
}

export const hasVitals = (vitals: Json | null | undefined): boolean => filled(vitals ?? null);

/** The number in the place of the star, "patients/*" in "patients/12". */
export function idIn(path: string, pattern: string): number | null {
  const found = new RegExp(`^${pattern.replaceAll("*", "(\\d+)")}$`).exec(path);
  return found ? Number(found[1]) : null;
}
