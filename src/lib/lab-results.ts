export type ResultFlag = "normal" | "low" | "high" | "abnormal";

export interface ResultRow {
  kind: "number" | "choice" | "text";
  low: number | null;
  high: number | null;
  normalText: string | null;
  usualReference: string | null;
}

const RESULT = /^([<>]?)\s*(-?\d[\d,]*(?:\.\d+)?)$/;
const NUMBER = "(-?\\d[\\d,]*(?:\\.\\d+)?)";
const BETWEEN = new RegExp(`^${NUMBER}\\s*(?:-|–|to)\\s*${NUMBER}$`);
const BELOW = new RegExp(`^<\\s*${NUMBER}$`);
const ABOVE = new RegExp(`^>\\s*${NUMBER}$`);

const toNumber = (text: string) => Number(text.replaceAll(",", ""));

export const isNumberResult = (value: string) => RESULT.test(value.trim());

function limitsIn(reference: string): [number | null, number | null] {
  const between = BETWEEN.exec(reference);
  if (between) return [toNumber(between[1]), toNumber(between[2])];
  const below = BELOW.exec(reference);
  if (below) return [null, toNumber(below[1])];
  const above = ABOVE.exec(reference);
  return [above ? toNumber(above[1]) : null, null];
}

export function flagFor(row: ResultRow, given: string, reference: string): ResultFlag | null {
  const value = given.trim();
  const range = reference.trim();
  const isUsual = range === (row.usualReference ?? "");
  if (value === "") return null;

  if (row.kind !== "number") {
    const normal = (isUsual ? row.normalText : range)?.trim();
    if (!normal) return null;
    return value.toLowerCase() === normal.toLowerCase() ? "normal" : "abnormal";
  }

  const [low, high] = isUsual ? [row.low, row.high] : limitsIn(range);
  const parts = RESULT.exec(value);
  if (!parts || (low === null && high === null)) return null;
  const number = toNumber(parts[2]);

  if (parts[1] === "<") {
    if (low !== null && low > 0 && number <= low) return "low";
    return (low === null || low <= 0) && high !== null && number <= high ? "normal" : null;
  }
  if (parts[1] === ">") {
    if (high !== null && number >= high) return "high";
    return high === null && low !== null && number >= low ? "normal" : null;
  }
  if (low !== null && number < low) return "low";
  return high !== null && number > high ? "high" : "normal";
}
