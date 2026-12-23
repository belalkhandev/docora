import type { SheetDoctor } from "@/components/prescription/sheet";
import type { Gender } from "./appointment";
import type { Chamber } from "./doctor";

export const RX_SECTION_KEYS = [
  "complaints",
  "history",
  "examinations",
  "diagnoses",
  "investigations",
  "medicines",
  "advices",
  "followUp",
  "referred",
  "specialNote",
] as const;

export type RxBuiltinSectionKey = (typeof RX_SECTION_KEYS)[number];

export type RxCustomKey = `custom_${string}`;

export type RxSectionKey = RxBuiltinSectionKey | RxCustomKey;

export const RX_MAX_CUSTOM_SECTIONS = 30;

export const RX_MAX_CUSTOM_ITEMS = 50;

export const RX_CUSTOM_TITLE_MAX = 60;

export type RxListKey = "complaints" | "referrals" | "observations" | "examinations" | "diagnoses" | "investigations" | "advices";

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
  spacing?: RxSectionSpacing;
}

export type RxSectionPart = "section" | "title" | "content";

export type RxSpacingGroup = "margin" | "padding";

export type RxSectionSpacing = Partial<Record<RxSectionPart, Partial<Record<RxSpacingGroup, Partial<RxPatientSides>>>>>;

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
  height?: number | null;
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

export type RxCellType = "text" | "image" | "barcode" | "qrcode";

export interface RxCell {
  width: number;
  type?: RxCellType;
  content?: string | null;
  html?: string | null;
  image?: string | null;
  imageHeight?: number;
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
  phone: string | null;
  age: string | null;
  gender: Gender;
  weight: string | null;
  bloodGroup: string | null;
  dateOfBirth: string | null;
  height: string | null;
  allergies: string[];
  conditions: string[];
  email: string | null;
  city: string | null;
  address: string | null;
  guardianName: string | null;
  guardianPhone: string | null;
  notes: string | null;
}

/** Vital signs added on the patient page (`id`) or written on a saved prescription (`prescription_id`). Keys are as the server sends them. */
export interface RxVitalRecord {
  id: number | null;
  prescription_id: number | null;
  recorded_at: string;
  vitals: RxVitals;
}

export interface RxFamilyMember extends RxPatient {
  visits: number;
  lastVisit: string | null;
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

export const RX_VITAL_UNIT_KEYS = ["temperature_unit", "weight_unit", "height_unit"] as const;

export type RxVitalUnitKey = (typeof RX_VITAL_UNIT_KEYS)[number];

export type RxVitals = Record<RxVitalKey | RxVitalUnitKey, string>;

export const RX_ACTIVITY_LEVELS = ["sedentary", "light", "moderate", "very", "extra"] as const;

export type RxActivityLevel = (typeof RX_ACTIVITY_LEVELS)[number];

export interface RxBodyMetrics {
  activity_level: string;
  extra_calories: string;
  ideal_weight_unit: string;
  bmi: string;
  bmi_category: string;
  bsa: string;
  bmr: string;
  tdee: string;
  ideal_weight: string;
  ideal_bmi: string;
  target_calories: string;
}

export interface RxReferral {
  name: string;
  note: string;
}

export const RX_GYNAE_HISTORY_KEYS = [
  "cycle_type", "cycle_note", "menstrual_days", "cycle_days", "menarche_age", "menopause_age", "lmp", "lmp_note", "edd", "edd_note",
  "marital_status", "married_years", "married_months", "gravida", "para_term", "para_preterm", "abortions", "living_children",
  "last_child_age", "obstetric_note", "contraception_method", "contraception_note",
] as const;

export type RxGynaeHistory = Record<(typeof RX_GYNAE_HISTORY_KEYS)[number], string>;

export const RX_GYNAE_EXAM_KEYS = [
  "sfh", "fetal_movement", "fhs_status", "fhs_rate", "presentation", "os", "cervix", "effacement", "station", "membrane",
  "abdomen_status", "abdomen_uterus_size", "abdomen_uterus_unit", "abdomen_uterus_note", "abdomen_lump", "pv_inspection",
  "speculum_cervix", "bimanual_uterus_size", "bimanual_uterus_unit", "bimanual_uterus_note", "fornices", "cmt", "bleeding",
  "wound_status", "wound_note", "other_findings",
] as const;

export type RxGynaeExam = Record<(typeof RX_GYNAE_EXAM_KEYS)[number], string>;

export const RX_BREAST_FLAG_KEYS = [
  "lump", "lump_uoq", "lump_loq", "lump_uiq", "lump_liq", "nipple_retraction", "nipple_erosion", "nipple_crack",
  "nipple_discoloration", "node_pectoral", "node_medial", "node_lateral", "node_apical",
] as const;

export const RX_BREAST_TEXT_KEYS = [
  "lump_size", "lump_size_unit", "margin", "temperature", "skin", "consistency", "mobility", "nipple_other",
  "node_count", "node_size", "node_size_unit", "lymph_other", "note",
] as const;

export type RxBreastSide = Record<(typeof RX_BREAST_FLAG_KEYS)[number], boolean> & Record<(typeof RX_BREAST_TEXT_KEYS)[number], string>;

export interface RxBreastExam {
  left: RxBreastSide;
  right: RxBreastSide;
}

export type RxFindings = Record<string, string[]>;

export interface RxObservation {
  text: string;
  note: string;
}

export interface RxHistoryItem {
  text: string;
  note: string;
  kind?: string;
  duration?: string;
  frequency?: string;
  instruction?: string;
  status?: string;
  date?: string;
  result?: string;
  unit?: string;
  relation?: string;
  severity?: string;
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
  bodyMetrics: RxBodyMetrics;
  gynaeHistory: RxGynaeHistory;
  gynaeExam: RxGynaeExam;
  breastExam: RxBreastExam;
  observations: RxObservation[];
  examinations: RxExamination[];
  diagnoses: RxDiagnosis[];
  investigations: RxInvestigation[];
  medicines: RxMedicine[];
  advices: string[];
  followUp: RxFollowUp;
  referrals: RxReferral[];
  specialNote: string;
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
  ref: string;
  verifyUrl: string;
  locked: boolean;
}

/** One prescription with everything needed to show, print or save it as a PDF. */
export interface RxPadData {
  document: RxDocument;
  settings: RxSettings;
  chamber: Chamber | null;
  doctor: SheetDoctor;
}

export interface RxSummary {
  id: number;
  number: string | null;
  status: RxStatus;
  revision: number;
  patient: Pick<RxPatient, "id" | "name" | "code" | "phone" | "age" | "gender">;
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
  chamberId?: number;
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

export type RxTemplateContent = Omit<RxContent, "history" | "vitals" | "bodyMetrics" | "gynaeHistory" | "gynaeExam" | "breastExam">;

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
  source?: "global" | "mine" | "org";
  orgName?: string | null;
  suggestions?: RxDoseSuggestion[];
  comparable?: boolean;
  company?: string | null;
  used?: number;
}

export type RxDoseSource = "default" | "usual" | "also" | "generic" | "adult";

export interface RxDoseSuggestion {
  source: RxDoseSource;
  steps: RxMedicineStep[];
  count: number | null;
  from: string | null;
  defaultId: number | null;
  autofill: boolean;
}

export interface RxDrugAlternatives {
  items: CatalogDrug[];
  total: number;
  hasMore: boolean;
}

export interface RxMedicineMeta {
  filled?: RxMedicineStep[];
  fresh?: { defaultId: number | null; saved: string | null; comparable: boolean };
}
