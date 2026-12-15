import { emptyStep } from "@/lib/prescription/content";
import { normalizeFrequency } from "@/lib/prescription/fraction";
import type { RxDoseSource, RxDoseSuggestion, RxMedicineStep } from "@/types/prescription";

export const DOSE_SOURCES: Record<RxDoseSource, { label: string; tone: string }> = {
  default: { label: "★ My default", tone: "text-violet-700" },
  usual: { label: "Your usual", tone: "text-emerald-700" },
  also: { label: "Also used", tone: "text-emerald-700" },
  generic: { label: "Same generic", tone: "text-[#136AFB]" },
  adult: { label: "Adult dose · check", tone: "text-amber-700" },
};

const filledSteps = (steps: RxMedicineStep[]) => steps.filter((step) => [step.frequency, step.instruction, step.duration].some((part) => part.trim()));

export const hasDose = (steps: RxMedicineStep[]) => filledSteps(steps).length > 0;

export const doseSignature = (steps: RxMedicineStep[]) =>
  JSON.stringify(filledSteps(steps).map((step) => [step.frequency.trim(), step.instruction.trim(), step.duration.trim()]));

export const doseText = (steps: RxMedicineStep[]) =>
  steps.map((step) => [normalizeFrequency(step.frequency), step.instruction, step.duration].filter(Boolean).join(" · ")).join(" → ");

export const autofillDose = (suggestions: RxDoseSuggestion[]) => suggestions.find((item) => item.autofill);

export const doseSteps = (suggestion?: RxDoseSuggestion): RxMedicineStep[] =>
  suggestion
    ? suggestion.steps.map((step) => ({ frequency: normalizeFrequency(step.frequency), instruction: step.instruction, duration: step.duration }))
    : [emptyStep()];

export function doseNote(suggestion: RxDoseSuggestion) {
  if (suggestion.source === "default") return suggestion.from ? `saved from ${suggestion.from}` : "";
  const times = suggestion.count ? `${suggestion.count}×` : "";
  return suggestion.from && suggestion.source !== "usual" && suggestion.source !== "also"
    ? [times, suggestion.from].filter(Boolean).join(" on ")
    : times;
}

export const savedFeedback = (name: string, comparable: boolean, age: number | null) =>
  `Default dose saved for ${name}${comparable ? " and equivalent brands" : ""}${age !== null && age < 12 ? " (under 12)" : ""}.`;
