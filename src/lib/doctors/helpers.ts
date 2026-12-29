import type { Locale } from "@/i18n/config";
import { capitalize, formatTime, textLength } from "@/lib/utils";
import type { Doctor, DoctorUpdateInput, ScheduleDay } from "@/types/doctor";

export function getDoctorFullName(doctor: Pick<Doctor, "title" | "firstName" | "lastName">) {
  return [doctor.title, doctor.firstName, doctor.lastName].filter(Boolean).join(" ");
}

export function toDoctorFormValues(doctor: Doctor): DoctorUpdateInput {
  return {
    title: doctor.title,
    firstName: doctor.firstName,
    lastName: doctor.lastName,
    specialties: doctor.specialties,
    degrees: doctor.degrees,
    headline: doctor.headline,
    bio: doctor.bio,
    email: doctor.email,
    phone: doctor.phone,
    registrationNumber: doctor.registrationNumber,
    yearsOfExperience: doctor.yearsOfExperience,
    languages: doctor.languages,
    services: doctor.services,
    education: doctor.education,
    experience: doctor.experience,
    faqs: doctor.faqs,
    bn: doctor.bn,
    social: doctor.social,
    status: doctor.status,
    type: doctor.type,
  };
}

type Localizable = Pick<Doctor, "title" | "firstName" | "lastName" | "headline"> & {
  bn: { fullName: string; headline: string } | null;
};

export function getDoctorDisplay(doctor: Localizable, locale: Locale) {
  const bn = locale === "bn" ? doctor.bn : null;

  return {
    name: bn?.fullName || getDoctorFullName(doctor),
    headline: bn?.headline || doctor.headline,
  };
}

export function getDoctorContent(doctor: Doctor, locale: Locale) {
  const bn = locale === "bn" ? doctor.bn : null;

  return {
    ...getDoctorDisplay(doctor, locale),
    bio: bn?.bio || doctor.bio,
    services: bn?.services.length ? bn.services : doctor.services,
    faqs: bn?.faqs.length ? bn.faqs : doctor.faqs,
  };
}

export function getMinFee(doctor: Pick<Doctor, "chambers">) {
  const fees = doctor.chambers.flatMap((chamber) => (chamber.fee === null ? [] : [chamber.fee]));

  return fees.length > 0 ? Math.min(...fees) : null;
}

export function getProfileCompleteness(doctor: Doctor) {
  const checks = [
    { label: "Add a headline", done: doctor.headline.length > 0 },
    { label: "Write your biography", done: textLength(doctor.bio) >= 80 },
    { label: "Upload a profile photo", done: doctor.profilePhotoUrl !== null },
    { label: "Add your degrees", done: doctor.degrees.length > 0 },
    { label: "List your services", done: doctor.services.length > 0 },
    { label: "Add your education", done: doctor.education.length > 0 },
    { label: "Add your experience", done: doctor.experience.length > 0 },
    { label: "Set up at least one chamber", done: doctor.chambers.length > 0 },
  ];
  const completed = checks.filter((check) => check.done).length;

  return {
    percent: Math.round((completed / checks.length) * 100),
    missing: checks.filter((check) => !check.done).map((check) => check.label),
  };
}

interface ScheduleLabels {
  day: (day: ScheduleDay["day"]) => string;
  time: (value: string) => string;
}

const defaultLabels: ScheduleLabels = {
  day: (day) => capitalize(day).slice(0, 3),
  time: formatTime,
};

export function summarizeSchedule(schedule: ScheduleDay[], labels = defaultLabels) {
  const groups: { days: string; hours: string }[] = [];
  let start = 0;

  while (start < schedule.length) {
    const current = schedule[start];
    if (!current.isOpen) {
      start += 1;
      continue;
    }

    let end = start;
    while (
      end + 1 < schedule.length &&
      schedule[end + 1].isOpen &&
      schedule[end + 1].opensAt === current.opensAt &&
      schedule[end + 1].closesAt === current.closesAt
    ) {
      end += 1;
    }

    const first = labels.day(current.day);
    const last = labels.day(schedule[end].day);
    groups.push({
      days: end === start ? first : `${first} – ${last}`,
      hours: `${labels.time(current.opensAt)} – ${labels.time(current.closesAt)}`,
    });
    start = end + 1;
  }

  return groups;
}
