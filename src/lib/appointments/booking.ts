import { parseISODate, toISODate } from "@/lib/utils";
import type { Chamber, Weekday } from "@/types/doctor";

const DAY_INDEX: Weekday[] = [
  "sunday",
  "monday",
  "tuesday",
  "wednesday",
  "thursday",
  "friday",
  "saturday",
];

function toMinutes(time: string) {
  const [hours, minutes] = time.split(":").map(Number);
  return hours * 60 + minutes;
}

function toTime(minutes: number) {
  return `${String(Math.floor(minutes / 60)).padStart(2, "0")}:${String(minutes % 60).padStart(2, "0")}`;
}

function scheduleFor(chamber: Chamber, date: string) {
  return chamber.schedule.find((item) => item.day === DAY_INDEX[parseISODate(date).getDay()]);
}

export function isOpenOn(chamber: Chamber, date: string) {
  return scheduleFor(chamber, date)?.isOpen === true;
}

export function sessionsOn(chamber: Pick<Chamber, "schedule">, date: string) {
  if (!date) return [];
  const day = chamber.schedule.find((item) => item.day === DAY_INDEX[parseISODate(date).getDay()]);
  return day?.isOpen ? day.sessions : [];
}

export const MAX_ADVANCE_DAYS = 10;

export function bookableDates(chamber: Chamber, now = new Date()) {
  const dates: string[] = [];
  const today = toISODate(now);
  const minutesNow = now.getHours() * 60 + now.getMinutes();
  const cursor = new Date(now);

  const horizon = Math.min(chamber.booking.advanceDays, MAX_ADVANCE_DAYS);

  for (let offset = 0; offset <= horizon; offset += 1) {
    const date = toISODate(cursor);
    const day = scheduleFor(chamber, date);
    const stillOpen = date !== today || (day?.isOpen && minutesNow < toMinutes(day.closesAt));
    if (day?.isOpen && stillOpen) dates.push(date);
    cursor.setDate(cursor.getDate() + 1);
  }

  return dates;
}

export function expectedTime(chamber: Chamber, date: string, serial: number) {
  const day = scheduleFor(chamber, date);
  if (!day) return null;

  const latest = Math.max(toMinutes(day.opensAt), toMinutes(day.closesAt) - chamber.slotMinutes);
  return toTime(Math.min(toMinutes(day.opensAt) + (serial - 1) * chamber.slotMinutes, latest));
}
