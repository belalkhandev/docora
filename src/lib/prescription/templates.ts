import type { RxTemplate } from "@/types/prescription";
import { customItemCount } from "./custom-sections";

export interface TemplateGroup {
  group: string | null;
  items: RxTemplate[];
}

const byText = (a: string, b: string) => a.localeCompare(b, undefined, { sensitivity: "base", numeric: true });

export function templateGroupNames(templates: RxTemplate[]): string[] {
  const seen = new Map<string, string>();
  templates.forEach((template) => {
    const group = template.group?.trim();
    if (group && !seen.has(group.toLowerCase())) seen.set(group.toLowerCase(), group);
  });

  return [...seen.values()].sort(byText);
}

export function groupTemplates(templates: RxTemplate[]): TemplateGroup[] {
  const groups = new Map<string, TemplateGroup>();
  const ungrouped: RxTemplate[] = [];

  templates.forEach((template) => {
    const group = template.group?.trim();
    if (!group) {
      ungrouped.push(template);
      return;
    }
    const key = group.toLowerCase();
    const entry = groups.get(key) ?? { group, items: [] };
    entry.items.push(template);
    groups.set(key, entry);
  });

  const named = [...groups.values()].sort((a, b) => byText(a.group ?? "", b.group ?? ""));
  named.forEach((entry) => entry.items.sort((a, b) => byText(a.name, b.name)));
  ungrouped.sort((a, b) => byText(a.name, b.name));

  return ungrouped.length ? [...named, { group: null, items: ungrouped }] : named;
}

export function matchesTemplate(template: RxTemplate, term: string): boolean {
  if (!term) return true;

  return template.name.toLowerCase().includes(term) || (template.group ?? "").toLowerCase().includes(term);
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
