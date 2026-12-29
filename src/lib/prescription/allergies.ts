import type { RxHistoryItem } from "@/types/prescription";

const MAX_ALLERGIES = 30;

export function withKnownAllergies(written: RxHistoryItem[], known: string[]): RxHistoryItem[] {
  const names = new Set(["", ...written.map((item) => item.text.trim().toLowerCase())]);
  const missing = known.filter((text) => {
    const name = text.trim().toLowerCase();
    if (names.has(name)) return false;
    names.add(name);
    return true;
  });

  return [...written, ...missing.map((text) => ({ text, note: "" }))].slice(0, MAX_ALLERGIES);
}
