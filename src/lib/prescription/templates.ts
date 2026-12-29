import type { RxTemplate } from "@/types/prescription";
import { customItemCount } from "./custom-sections";
import { searchIn } from "@/lib/search";

const byText = (a: string, b: string) => a.localeCompare(b, undefined, { sensitivity: "base", numeric: true });

export function templateGroupNames(templates: RxTemplate[]): string[] {
  const seen = new Map<string, string>();
  templates.forEach((template) => {
    const group = template.group?.trim();
    if (group && !seen.has(group.toLowerCase())) seen.set(group.toLowerCase(), group);
  });

  return [...seen.values()].sort(byText);
}

export function sortTemplates(templates: RxTemplate[]): RxTemplate[] {
  return [...templates].sort((a, b) => byText(a.name, b.name));
}

export function searchTemplates(templates: RxTemplate[], term: string): RxTemplate[] {
  return searchIn(sortTemplates(templates), term, (template) => [template.name, template.group]);
}

export function templateSummary(template: RxTemplate): string {
  const { content } = template;
  const counts: [string, number][] = [
    ["complaints", content.complaints.length],
    ["findings", content.examinations.length],
    ["diagnoses", content.diagnoses.length],
    ["investigations", content.investigations.length],
    ["medicines", content.medicines.length],
    ["advices", content.advices.length],
    ["custom", customItemCount(content.custom)],
  ];

  return (
    counts
      .filter(([, count]) => count > 0)
      .map(([name, count]) => `${count} ${name}`)
      .join(" · ") || "Empty"
  );
}
