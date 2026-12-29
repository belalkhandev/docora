import type { Coordinates } from "@/lib/geo";

export const DOCTOR_STATUSES = ["published", "pending", "draft", "suspended"] as const;

export type DoctorStatus = (typeof DOCTOR_STATUSES)[number];

export const DOCTOR_TYPES = ["medical", "dental"] as const;

export type DoctorType = (typeof DOCTOR_TYPES)[number];

export const WEEKDAYS = [
  "saturday",
  "sunday",
  "monday",
  "tuesday",
  "wednesday",
  "thursday",
  "friday",
] as const;

export type Weekday = (typeof WEEKDAYS)[number];

export const SLOT_DURATIONS = [10, 15, 20, 30] as const;

export interface Education {
  degree: string;
  institution: string;
  country: string;
  year: number;
}

export interface Experience {
  role: string;
  organization: string;
  startYear: number;
  endYear: number | null;
}

export interface ScheduleSession {
  opensAt: string;
  closesAt: string;
  limit: number;
}

export const MAX_SESSIONS = 3;

export const MAX_SPECIALTIES = 5;

export interface ScheduleDay {
  day: Weekday;
  isOpen: boolean;
  opensAt: string;
  closesAt: string;
  sessions: ScheduleSession[];
}

export interface BookingSettings {
  dailyLimit: number;
  advanceDays: number;
  autoConfirm: boolean;
}

export const DEFAULT_BOOKING: BookingSettings = {
  dailyLimit: 40,
  advanceDays: 10,
  autoConfirm: false,
};

export interface Chamber {
  id: number;
  name: string;
  hospitalSlug: string | null;
  booking: BookingSettings;
  address: string;
  area: string;
  city: string;
  phone: string;
  fee: number | null;
  slotMinutes: number;
  schedule: ScheduleDay[];
  isActive: boolean;
  hoursNote?: string | null;
  /** An organization letterhead the doctor chose for this chamber's prescriptions. */
  letterhead?: ChamberLetterhead | null;
}

export interface ChamberLetterhead {
  name: string;
  subtitle: string;
  address: string;
  phone: string;
  email: string;
  logo: string | null;
}

export type ChamberInput = Omit<Chamber, "id" | "letterhead" | "hoursNote">;

export interface SocialLinks {
  facebook: string;
  youtube: string;
  website: string;
  linkedin: string;
}

export const EMPTY_SOCIAL: SocialLinks = { facebook: "", youtube: "", website: "", linkedin: "" };

export interface Faq {
  question: string;
  answer: string;
}

export interface DoctorLocalized {
  fullName: string;
  headline: string;
  bio: string;
  services: string[];
  faqs: Faq[];
}

export interface Doctor {
  id: number;
  slug: string;
  title: string;
  firstName: string;
  lastName: string;
  specialties: string[];
  degrees: string;
  headline: string;
  bio: string;
  email: string;
  phone: string;
  profilePhotoUrl: string | null;
  registrationNumber: string;
  yearsOfExperience: number;
  currency: string;
  languages: string[];
  services: string[];
  education: Education[];
  experience: Experience[];
  faqs: Faq[];
  chambers: Chamber[];
  bn: DoctorLocalized | null;
  social: SocialLinks;
  rating: number;
  reviewCount: number;
  status: DoctorStatus;
  type: DoctorType;
  createdAt: string;
  updatedAt: string;
}

export type DoctorSummary = Pick<
  Doctor,
  | "id"
  | "slug"
  | "title"
  | "firstName"
  | "lastName"
  | "degrees"
  | "headline"
  | "email"
  | "profilePhotoUrl"
  | "status"
  | "type"
  | "rating"
  | "reviewCount"
  | "yearsOfExperience"
  | "currency"
  | "createdAt"
  | "social"
> & {
  specialty: string;
  areas: string[];
  city: string;
  minFee: number | null;
  /** Only in the admin panel. */
  isListed?: boolean;
  isUnclaimed?: boolean;
  distanceKm: number | null;
  visits: Pick<ScheduleDay, "day" | "opensAt" | "closesAt">[];
  bn: Pick<DoctorLocalized, "fullName" | "headline"> | null;
};

export interface DoctorListParams {
  search?: string;
  specialty?: string;
  area?: string;
  status?: DoctorStatus | "unclaimed";
  near?: Coordinates;
  page?: number;
  perPage?: number;
}

export interface DoctorStats {
  total: number;
  published: number;
  pending: number;
  draft: number;
  suspended: number;
}

export interface SpecialtyOption {
  name: string;
  doctorCount: number;
}

export interface AreaOption {
  name: string;
  city: string;
  doctorCount: number;
}

export type DoctorUpdateInput = Pick<
  Doctor,
  | "title"
  | "firstName"
  | "lastName"
  | "specialties"
  | "degrees"
  | "headline"
  | "bio"
  | "email"
  | "phone"
  | "registrationNumber"
  | "yearsOfExperience"
  | "languages"
  | "services"
  | "education"
  | "experience"
  | "faqs"
  | "bn"
  | "social"
> & {
  status?: DoctorStatus;
  type?: DoctorType;
};
