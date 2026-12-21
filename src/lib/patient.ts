import { toISODate } from "@/lib/utils";

export const DOB_FROM_YEAR = new Date().getFullYear() - 120;
export const BLOOD_GROUPS = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"] as const;

export interface AgeParts {
  years: number;
  months: number;
  days: number;
}

export function ageFromDob(dob: string, today = new Date()): AgeParts | null {
  const [year, month, day] = dob.split("-").map(Number);
  if (!year || !month || !day) return null;

  const birth = new Date(year, month - 1, day);
  if (Number.isNaN(birth.getTime()) || birth > today) return null;

  let years = today.getFullYear() - birth.getFullYear();
  let months = today.getMonth() - birth.getMonth();
  let days = today.getDate() - birth.getDate();

  if (days < 0) {
    months -= 1;
    days += new Date(today.getFullYear(), today.getMonth(), 0).getDate();
  }
  if (months < 0) {
    years -= 1;
    months += 12;
  }

  return { years, months, days };
}

export function dobFromAge({ years, months, days }: AgeParts, today = new Date()) {
  const dob = new Date(today.getFullYear() - years, today.getMonth() - months, today.getDate() - days);
  return toISODate(dob);
}

export function formatAge({ years, months, days }: AgeParts) {
  if (years > 0) return months > 0 ? `${years}y ${months}m` : `${years}y`;
  if (months > 0) return days > 0 ? `${months}m ${days}d` : `${months}m`;
  return `${days}d`;
}
