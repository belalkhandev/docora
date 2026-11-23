import type { Gender } from "./appointment";

export const RX_SECTION_KEYS = [
  "complaints",
  "history",
  "examinations",
  "diagnoses",
  "investigations",
  "medicines",
  "advices",
  "followUp",
] as const;

export type RxBuiltinSectionKey = (typeof RX_SECTION_KEYS)[number];

export type RxCustomKey = `custom_${string}`;

export type RxSectionKey = RxBuiltinSectionKey | RxCustomKey;

export const RX_MAX_CUSTOM_SECTIONS = 30;

export const RX_MAX_CUSTOM_ITEMS = 50;

export const RX_CUSTOM_TITLE_MAX = 60;

export type RxListKey = "complaints" | "examinations" | "diagnoses" | "investigations" | "advices";

export type RxColumn = "left" | "right";

export type RxBullet = "dot" | "number" | "none";

export interface RxSectionStyle {
  size: number;
  bold: boolean;
  italic: boolean;
  underline: boolean;
  color: string;
  gap: number;
  bullet: RxBullet;
}

export interface RxCustomOptions {
  search: boolean;
  duration: boolean;
  note: boolean;
  textarea: boolean;
}

export interface RxGenericStyle {
  size: number | null;
  bold: boolean;
  italic: boolean;
  underline: boolean;
  color: string | null;
}

export interface RxMedicineOptions {
  bullet: RxBullet;
  showGeneric: boolean;
  showForm: boolean;
  generic: RxGenericStyle;
}

export interface RxSectionLayout {
  key: RxSectionKey;
  title: string;
  visible: boolean;
  column: RxColumn;
  print?: boolean;
  style?: RxSectionStyle;
  custom?: RxCustomOptions;
  medicine?: RxMedicineOptions;
}

export interface RxLayout {
  sections: RxSectionLayout[];
  leftWidth: number;
  divider: boolean;
  signatureLine: boolean;
}

export const RX_PAPERS = ["A4", "A5", "Letter", "Half Letter", "Legal", "B5", "A6", "Executive"] as const;

export type RxPaper = (typeof RX_PAPERS)[number];

export const RX_PATIENT_FIELDS = [
  "name",
  "age",
  "gender",
  "weight",
  "code",
  "phone",
  "bloodGroup",
  "date",
  "number",
] as const;

export type RxPatientField = (typeof RX_PATIENT_FIELDS)[number];

export interface RxPatientSides {
  top: number;
  right: number;
  bottom: number;
  left: number;
}

export interface RxPatientSpacing {
  margin: RxPatientSides;
  padding: RxPatientSides;
}

export type RxGenderFormat = "full" | "short";

export type RxCellType = "text" | "image" | "barcode";

export interface RxCell {
  width: number;
  type?: RxCellType;
  content?: string | null;
  align?: "left" | "center" | "right";
}

export interface RxPrintLayout {
  paper: RxPaper;
  orientation: "portrait" | "landscape";
  margins: { top: number; right: number; bottom: number; left: number };
  fontSize: number;
  showHeader: boolean;
  headerSpace: number;
  footerSpace?: number;
  headerCells: RxCell[];
  headerBanner: string | null;
  patientFields: RxPatientField[];
  patientLabels: Partial<Record<RxPatientField, string>>;
  patientWidths: Partial<Record<RxPatientField, number>>;
  patientSizes?: Partial<Record<RxPatientField, number>>;
  patientGap?: number;
  patientSpaceTop?: number;
  patientSpaceBottom?: number;
  patientSpacing?: Partial<Record<RxPatientField, RxPatientSpacing>>;
  patientSamples?: Partial<Record<RxPatientField, string>>;
  genderFormat?: RxGenderFormat;
  showFooter: boolean;
  footerCells: RxCell[];
  footerBanner: string | null;
  footerText: string;
  showSignature: boolean;
}

export const RX_PRESET_KEYS = [
  "complaints",
  "examinations",
  "diagnoses",
  "investigations",
  "advices",
  "medicines",
  "doses",
  "durations",
  "instructions",
] as const;

export type RxPresetKey = (typeof RX_PRESET_KEYS)[number];

export type RxPresets = Record<RxPresetKey, string[]>;

export interface RxPatient {
  id: number;
  code: string;
  name: string;
  phone: string;
  age: string;
  gender: Gender;
  weight: string;
  bloodGroup: string;
  dateOfBirth: string | null;
  height: string;
  allergies: string[];
  conditions: string[];
  email: string;
  city: string;
  address: string;
  guardianName: string;
  guardianPhone: string;
  notes: string;
}

export interface RxComplaint {
  text: string;
  duration: string;
  note: string;
}

export interface RxExamination {
  text: string;
  value: string;
}

export const RX_CERTAINTIES = ["confirmed", "suspected", "provisional"] as const;

export type RxCertainty = (typeof RX_CERTAINTIES)[number];

export interface RxDiagnosis {
  text: string;
  certainty: RxCertainty;
}

export interface RxInvestigation {
  text: string;
  instruction: string;
}

export interface RxMedicineStep {
  frequency: string;
  instruction: string;
  duration: string;
}

export interface RxMedicine {
  name: string;
  generic: string;
  form?: string;
  steps: RxMedicineStep[];
  note: string;
  custom?: boolean;
}

export const RX_FOLLOW_UP_MODES = ["none", "after", "date", "as_needed"] as const;

export type RxFollowUpMode = (typeof RX_FOLLOW_UP_MODES)[number];

export interface RxFollowUp {
  mode: RxFollowUpMode;
  value: string;
  unit: "day" | "week" | "month";
  date: string;
  advices: string[];
}

export const RX_VITAL_KEYS = ["bp", "pulse", "temperature", "spo2", "rr", "weight", "height", "rbs"] as const;

export type RxVitalKey = (typeof RX_VITAL_KEYS)[number];

export type RxVitals = Record<RxVitalKey, string>;

export interface RxHistoryItem {
  text: string;
  note: string;
}

export const RX_HISTORY_KEYS = ["conditions", "medications", "investigations", "family", "lifestyle", "surgeries", "allergies"] as const;

export type RxHistoryKey = (typeof RX_HISTORY_KEYS)[number];

export type RxHistory = Record<RxHistoryKey, RxHistoryItem[]>;

export interface RxCustomItem {
  text: string;
  duration: string;
  note: string;
}

export type RxCustomContent = Record<string, RxCustomItem[]>;

export interface RxCustomSuggestion {
  text: string;
  duration: string;
  note: string;
  uses: number;
}

export interface RxContent {
  complaints: RxComplaint[];
  history: RxHistory;
  vitals: RxVitals;
  examinations: RxExamination[];
  diagnoses: RxDiagnosis[];
  investigations: RxInvestigation[];
  medicines: RxMedicine[];
  advices: string[];
  followUp: RxFollowUp;
  custom?: RxCustomContent;
}

export type RxStatus = "draft" | "finalized" | "voided";

export interface RxDocument {
  id: number;
  number: string | null;
  status: RxStatus;
  revision: number;
  lockVersion: number;
  patient: RxPatient;
  appointmentId: number | null;
  chamberId: number | null;
  date: string;
  content: RxContent;
  createdAt: string;
  finalizedAt: string | null;
  voidReason: string | null;
  amendsId: number | null;
  followUpOfId: number | null;
  locked: boolean;
}

export interface RxSummary {
  id: number;
  number: string | null;
  status: RxStatus;
  revision: number;
  patient: Pick<RxPatient, "name" | "code" | "phone" | "age" | "gender">;
  diagnoses: string[];
  date: string;
  chamberName: string | null;
  createdAt: string;
  finalizedAt: string | null;
  followUpDate: string | null;
  followUpOfId: number | null;
  followUpOfNumber: string | null;
  followUpId: number | null;
}

export interface RxListParams {
  search?: string;
  status?: RxStatus;
  from?: string;
  to?: string;
  page?: number;
  perPage?: number;
}

export interface RxOverview {
  drafts: number;
  finalizedToday: number;
  finalizedThisMonth: number;
  voided: number;
}

export interface RxSettings {
  layout: RxLayout;
  print: RxPrintLayout;
  presets: RxPresets;
}

export type RxTemplateContent = Omit<RxContent, "history" | "vitals">;

export interface RxTemplate {
  id: number;
  name: string;
  group: string | null;
  content: RxTemplateContent;
}

export interface RxAlert {
  id: string;
  message: string;
}

export interface CatalogDrug {
  brand: string;
  generic: string;
  form: string;
  strength: string;
  classes: string[];
  suggestion?: { frequency: string; instruction: string; duration: string } | null;
}
