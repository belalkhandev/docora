const day = new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", year: "numeric" });
const short = new Intl.DateTimeFormat("en-GB", { weekday: "short", day: "numeric", month: "short" });

const parse = (value: string) => new Date(`${value}T00:00:00`);

export const formatDay = (value: string) => day.format(parse(value));

export const formatShort = (value: string) => short.format(parse(value)).replace(",", "");

export function daysFromToday(value: string): number {
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  return Math.round((parse(value).getTime() - today.getTime()) / 86_400_000);
}

export function formatTime(value: string | null): string {
  if (!value) return "";
  const [hours, minutes] = value.split(":").map(Number);
  const suffix = hours >= 12 ? "PM" : "AM";

  return `${hours % 12 === 0 ? 12 : hours % 12}:${String(minutes).padStart(2, "0")} ${suffix}`;
}

export function greeting(): string {
  const hour = new Date().getHours();

  return hour < 12 ? "Good morning" : hour < 18 ? "Good afternoon" : "Good evening";
}

export const firstName = (name: string) => name.trim().split(/\s+/)[0] ?? name;

const monthShort = new Intl.DateTimeFormat("en-GB", { month: "short" });

export const dateParts = (value: string) => ({ day: parse(value).getDate(), month: monthShort.format(parse(value)) });
