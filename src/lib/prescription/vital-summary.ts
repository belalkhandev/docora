import { calculateBodyMetrics } from "@/lib/prescription/body-metrics";
import { emptyBodyMetrics, emptyVitals, vitalUnit } from "@/lib/prescription/content";
import { formatDay, toISODate } from "@/lib/utils";
import type { RxPatient, RxVitalKey, RxVitalRecord } from "@/types/prescription";

const CHART_READINGS = 5;

export interface PressureReading {
  systolic: number;
  diastolic: number;
  date: string;
}

export interface VitalSummary {
  value: string;
  unit: string;
  note: string;
}

export function shortDay(value: string) {
  const day = value.slice(0, 10);
  const sameYear = day.slice(0, 4) === String(new Date().getFullYear());

  return formatDay(day, { day: "numeric", month: "short", ...(sameYear ? {} : { year: "numeric" }) });
}

export const isToday = (value: string) => value.slice(0, 10) === toISODate(new Date());

export function vitalSummary(records: RxVitalRecord[], key: RxVitalKey, unit: string): VitalSummary | null {
  const [latest, previous] = records.filter((record) => record.vitals[key]);
  if (!latest) return null;

  const latestUnit = vitalUnit(key, latest.vitals, unit);
  const previousUnit = previous ? vitalUnit(key, previous.vitals, unit) : latestUnit;
  const before = previous ? `was ${previous.vitals[key]}${previousUnit === latestUnit ? "" : ` ${previousUnit}`} on ${shortDay(previous.recorded_at)}` : "";
  const measuredEarlier = latest !== records[0];

  return {
    value: latest.vitals[key],
    unit: latestUnit,
    note: measuredEarlier ? `measured on ${shortDay(latest.recorded_at)}` : before,
  };
}

export function pressureReadings(records: RxVitalRecord[]): PressureReading[] {
  return records
    .flatMap((record) => {
      const [systolic, diastolic] = record.vitals.bp.split("/").map(Number);
      return systolic > 0 && diastolic > 0 ? [{ systolic, diastolic, date: record.recorded_at }] : [];
    })
    .slice(0, CHART_READINGS)
    .reverse();
}

export function bmiSummary(records: RxVitalRecord[], patient: Pick<RxPatient, "weight" | "height">): VitalSummary | null {
  const weighed = records.find((record) => record.vitals.weight)?.vitals;
  const measured = records.find((record) => record.vitals.height)?.vitals;
  const vitals = {
    ...emptyVitals(),
    weight: weighed?.weight ?? patient.weight ?? "",
    weight_unit: weighed?.weight_unit ?? "kg",
    height: measured?.height ?? patient.height ?? "",
    height_unit: measured?.height_unit ?? "cm",
  };
  const { bmi } = calculateBodyMetrics(vitals, emptyBodyMetrics(), { gender: "", ageYears: null });

  return bmi ? { value: bmi, unit: "", note: `Height ${vitals.height} ${vitals.height_unit}` } : null;
}
