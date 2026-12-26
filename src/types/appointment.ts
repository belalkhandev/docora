export const APPOINTMENT_STATUSES = ["pending", "confirmed", "completed", "cancelled"] as const;

export type AppointmentStatus = (typeof APPOINTMENT_STATUSES)[number];

export const VISIT_TYPES = ["new", "follow_up", "report"] as const;

export type VisitType = (typeof VISIT_TYPES)[number];

export const visitTypeLabel: Record<VisitType, string> = { new: "New", follow_up: "Old / Follow-up", report: "Report" };

export const APPOINTMENT_VIEWS = ["today", "upcoming", "past", "all"] as const;

export type AppointmentView = (typeof APPOINTMENT_VIEWS)[number];

export const GENDERS = ["female", "male", "other"] as const;

export type Gender = (typeof GENDERS)[number];

export interface Appointment {
  id: number;
  reference: string;
  doctorId: number;
  chamberId: number;
  chamberName: string;
  doctorName: string | null;
  patientName: string;
  patientPhone: string;
  patientEmail: string | null;
  session: number;
  patientAge: number;
  patientAgeMonths: number;
  patientAgeDays: number;
  patientDob: string | null;
  patientGender: Gender;
  patientWeight: string;
  patientHeight: string;
  patientBloodGroup: string;
  reason: string;
  date: string;
  serial: number | null;
  serialLabel: number | string | null;
  /** Given without internet, so the server may still change it. */
  serialTemporary?: boolean;
  visitType: VisitType;
  followUpOfId: number | null;
  expectedTime: string | null;
  status: AppointmentStatus;
  createdAt: string;
}

export type AppointmentInput = Pick<
  Appointment,
  | "doctorId"
  | "chamberId"
  | "date"
  | "patientName"
  | "patientPhone"
  | "patientAge"
  | "patientAgeMonths"
  | "patientAgeDays"
  | "patientDob"
  | "patientGender"
  | "patientWeight"
  | "patientHeight"
  | "patientBloodGroup"
  | "reason"
>;

export type AppointmentFormInput = Omit<AppointmentInput, "doctorId"> & {
  status: AppointmentStatus;
  patientEmail: string | null;
  session: number | null;
  visitType: VisitType;
  followUpOfId?: number | null;
};

export interface AppointmentFilters {
  search?: string;
  chamberId?: number;
  status?: AppointmentStatus;
  visitType?: VisitType;
  from?: string;
  to?: string;
  page?: number;
}

export interface AppointmentStats {
  today: number;
  pending: number;
  upcoming: number;
  completed: number;
}

export interface DateAvailability {
  date: string;
  taken: number;
  limit: number;
  full: boolean;
}
