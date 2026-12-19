import { camel, snake, snakeTop } from "@/lib/api/client";
import type { Appointment } from "@/types/appointment";
import type { Assistant } from "@/types/assistant";
import type { BlogPost, BlogPostSummary } from "@/types/blog";
import type { Chamber, ChamberInput, ChamberLetterhead, Doctor, DoctorUpdateInput, Weekday } from "@/types/doctor";
import type { Review } from "@/types/review";
import type { SmsMessage } from "@/types/sms";

interface ApiChamber {
  id: number;
  name: string;
  address: string;
  phone: string | null;
  fee: number;
  slot_minutes: number;
  daily_limit: number;
  advance_days: number;
  auto_confirm: boolean;
  is_active?: boolean;
  area: { name: string; city: string } | null;
  hospital_slug: string | null;
  letterhead?: ChamberLetterhead | null;
  schedule: {
    day: Weekday;
    is_open: boolean;
    opens_at: string;
    closes_at: string;
    sessions?: { opens_at: string; closes_at: string; limit: number }[];
  }[];
}

export function mapChamber(raw: ApiChamber): Chamber {
  return {
    id: raw.id,
    name: raw.name,
    hospitalSlug: raw.hospital_slug,
    booking: { dailyLimit: raw.daily_limit, advanceDays: raw.advance_days, autoConfirm: raw.auto_confirm },
    address: raw.address,
    area: raw.area?.name ?? "",
    city: raw.area?.city ?? "",
    phone: raw.phone ?? "",
    fee: raw.fee,
    slotMinutes: raw.slot_minutes,
    schedule: raw.schedule.map((day) => ({
      day: day.day,
      isOpen: day.is_open,
      opensAt: day.opens_at,
      closesAt: day.closes_at,
      sessions: (day.sessions?.length ? day.sessions : [{ opens_at: day.opens_at, closes_at: day.closes_at, limit: raw.daily_limit }]).map(
        (session) => ({ opensAt: session.opens_at, closesAt: session.closes_at, limit: session.limit }),
      ),
    })),
    isActive: raw.is_active ?? true,
    letterhead: raw.letterhead ?? null,
  };
}

export function chamberPayload(input: ChamberInput) {
  return {
    name: input.name,
    area: input.area,
    city: input.city,
    address: input.address,
    fee: input.fee,
    slot_minutes: input.slotMinutes,
    daily_limit: input.booking.dailyLimit,
    advance_days: input.booking.advanceDays,
    auto_confirm: input.booking.autoConfirm,
    is_active: input.isActive,
    hospital: input.hospitalSlug,
    phone: input.phone,
    schedule: input.schedule.map((day) => ({
      day: day.day,
      is_open: day.isOpen,
      opens_at: day.opensAt,
      closes_at: day.closesAt,
      sessions: day.sessions.map((session) => ({ opens_at: session.opensAt, closes_at: session.closesAt, limit: session.limit })),
    })),
  };
}

interface ApiProfile {
  title: string;
  first_name: string;
  last_name: string;
  specialties: string[];
  degrees: string;
  headline: string | null;
  bio: string | null;
  email: string | null;
  phone: string | null;
  registration_number: string | null;
  years_of_experience: number;
  languages: string[];
  services: string[];
  education: Doctor["education"];
  experience: Doctor["experience"];
  faqs?: Doctor["faqs"];
  social: Doctor["social"];
  bn: { full_name: string; headline: string; bio: string; services: string[]; faqs?: Doctor["faqs"] } | null;
  profile_photo_url: string | null;
  slug: string;
  status: Doctor["status"];
  type: Doctor["type"];
}

export interface SpecialtyRef {
  slug: string;
  name: string;
}

export function mapDoctor(raw: ApiProfile, specialties: SpecialtyRef[], chambers: ApiChamber[], extra: { id?: number; rating?: number; reviewCount?: number } = {}): Doctor {
  return {
    id: extra.id ?? 0,
    slug: raw.slug,
    title: raw.title,
    firstName: raw.first_name,
    lastName: raw.last_name,
    specialties: raw.specialties.map((slug) => specialties.find((item) => item.slug === slug)?.name ?? slug),
    degrees: raw.degrees,
    headline: raw.headline ?? "",
    bio: raw.bio ?? "",
    email: raw.email ?? "",
    phone: raw.phone ?? "",
    profilePhotoUrl: raw.profile_photo_url,
    registrationNumber: raw.registration_number ?? "",
    yearsOfExperience: raw.years_of_experience,
    currency: "BDT",
    languages: raw.languages,
    services: raw.services,
    education: raw.education,
    experience: raw.experience,
    faqs: raw.faqs ?? [],
    chambers: chambers.map(mapChamber),
    bn: raw.bn ? { fullName: raw.bn.full_name, headline: raw.bn.headline, bio: raw.bn.bio ?? "", services: raw.bn.services ?? [], faqs: raw.bn.faqs ?? [] } : null,
    social: raw.social,
    rating: extra.rating ?? 0,
    reviewCount: extra.reviewCount ?? 0,
    status: raw.status,
    type: raw.type,
    createdAt: "",
    updatedAt: "",
  };
}

export function profilePayload(input: DoctorUpdateInput, specialties: SpecialtyRef[]) {
  const { bn, specialties: chosen, ...rest } = input;

  return {
    ...snakeTop(rest),
    specialties: chosen.map((name) => specialties.find((item) => item.name === name)?.slug ?? name),
    bn: bn ? { full_name: bn.fullName, headline: bn.headline, bio: bn.bio, services: bn.services, faqs: bn.faqs } : null,
  };
}

export const mapAppointment = (raw: unknown) => {
  const value = camel<Appointment & { patientWeight: string | number | null; patientHeight: string | number | null; patientBloodGroup: string | null }>(raw);

  return {
    ...value,
    patientWeight: value.patientWeight === null ? "" : String(value.patientWeight),
    patientHeight: value.patientHeight === null ? "" : String(value.patientHeight),
    patientBloodGroup: value.patientBloodGroup ?? "",
    reason: value.reason ?? "",
    doctorId: value.doctorId,
  } as Appointment;
};

export const mapAssistant = (raw: unknown) => camel<Assistant>(raw);
export const mapReview = (raw: unknown) => camel<Review>(raw);
export const mapSms = (raw: unknown) => camel<SmsMessage>(raw);
export const mapBlog = (raw: unknown) => camel<BlogPost & BlogPostSummary>(raw);

export { snake };
