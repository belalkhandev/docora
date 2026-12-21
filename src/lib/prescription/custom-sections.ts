import {
  RX_CUSTOM_TITLE_MAX,
  RX_MAX_CUSTOM_ITEMS,
  RX_MAX_CUSTOM_SECTIONS,
  type RxColumn,
  type RxContent,
  type RxCustomContent,
  type RxCustomItem,
  type RxCustomKey,
  type RxCustomOptions,
  type RxLayout,
  type RxMedicineOptions,
  type RxSectionKey,
  type RxSectionLayout,
  type RxSectionStyle,
} from "@/types/prescription";
import { DEFAULT_SECTION_STYLE } from "./defaults";
import { medicineOptions } from "./medicine-options";

export const CUSTOM_KEY_PATTERN = /^custom_[a-z0-9]{4,16}$/;
export const DEFAULT_CUSTOM_TITLE = "Custom section";
export const DEFAULT_CUSTOM_OPTIONS: RxCustomOptions = { search: true, duration: false, note: false, textarea: false };

export function isCustomKey(key: string): key is RxCustomKey {
  return CUSTOM_KEY_PATTERN.test(key);
}

export function generateCustomKey(taken: Iterable<string> = [], random: () => number = Math.random): RxCustomKey {
  const used = new Set(taken);

  for (let attempt = 0; attempt < 50; attempt += 1) {
    let id = "";
    while (id.length < 8) id += Math.floor(random() * 36 ** 4).toString(36).padStart(4, "0");
    const key: RxCustomKey = `custom_${id.slice(0, 8)}`;
    if (!used.has(key)) return key;
  }

  throw new Error("Could not generate a unique section key");
}

export function customOptions(options?: Partial<RxCustomOptions> | null): RxCustomOptions {
  if (options?.textarea) return { search: false, duration: false, note: false, textarea: true };

  return {
    search: options?.search ?? DEFAULT_CUSTOM_OPTIONS.search,
    duration: options?.duration ?? DEFAULT_CUSTOM_OPTIONS.duration,
    note: options?.note ?? DEFAULT_CUSTOM_OPTIONS.note,
    textarea: false,
  };
}

export const CUSTOM_TEXT_MAX = 2000;

const normalizeTitle = (title: string) => title.trim().toLowerCase();

export function uniqueSectionTitle(base: string, taken: Iterable<string>): string {
  const used = new Set([...taken].map(normalizeTitle));
  const name = base.trim() || DEFAULT_CUSTOM_TITLE;
  if (!used.has(normalizeTitle(name))) return name;

  for (let suffix = 2; ; suffix += 1) {
    const candidate = `${name} ${suffix}`;
    if (!used.has(normalizeTitle(candidate))) return candidate;
  }
}

export const duplicateTitleMessage = (title: string) => `A section named “${title}” already exists.`;

export function validateSectionTitles(
  sections: { key: string; title: string }[],
  fallbackTitle: (key: string) => string,
): Record<string, string> {
  const effective = sections.map((section) =>
    isCustomKey(section.key) ? section.title.trim() : section.title.trim() || fallbackTitle(section.key),
  );
  const errors: Record<string, string> = {};

  sections.forEach((section, index) => {
    if (!isCustomKey(section.key)) return;
    const title = effective[index];

    if (!title) {
      errors[section.key] = "Enter a name for this section.";
    } else if (title.length > RX_CUSTOM_TITLE_MAX) {
      errors[section.key] = `Keep the name within ${RX_CUSTOM_TITLE_MAX} characters.`;
    } else if (effective.some((other, otherIndex) => otherIndex !== index && normalizeTitle(other) === normalizeTitle(title))) {
      errors[section.key] = duplicateTitleMessage(title);
    }
  });

  return errors;
}

const text = (value: unknown) => (typeof value === "string" ? value : "");

export function normalizeCustom(value: unknown): RxCustomContent {
  if (!value || typeof value !== "object" || Array.isArray(value)) return {};

  const result: RxCustomContent = {};
  Object.entries(value).forEach(([key, list]) => {
    if (!Array.isArray(list)) return;
    result[key] = list
      .filter((item) => item && typeof item === "object")
      .slice(0, RX_MAX_CUSTOM_ITEMS)
      .map((item: Partial<RxCustomItem>) => ({ text: text(item.text), duration: text(item.duration), note: text(item.note) }));
  });

  return result;
}

export function normalizeContent(content: RxContent): RxContent {
  return { ...content, custom: normalizeCustom(content.custom) };
}

export const customItems = (content: Pick<RxContent, "custom">, key: string): RxCustomItem[] => content.custom?.[key] ?? [];

export const emptyCustomItem = (value = ""): RxCustomItem => ({ text: value, duration: "", note: "" });

export function customItemCount(custom: RxCustomContent | undefined): number {
  return Object.values(custom ?? {}).reduce(
    (total, list) => total + (Array.isArray(list) ? list.filter((item) => item?.text?.trim()).length : 0),
    0,
  );
}

const sameText = (a: string, b: string) => a.trim().toLowerCase() === b.trim().toLowerCase();

export function appendCustomItem(items: RxCustomItem[], item: RxCustomItem): RxCustomItem[] {
  const value = item.text.trim();
  if (!value || items.length >= RX_MAX_CUSTOM_ITEMS || items.some((existing) => sameText(existing.text, value))) return items;

  return [...items, { ...item, text: value }];
}

export function mergeCustom(current: RxCustomContent | undefined, incoming: RxCustomContent | undefined): RxCustomContent {
  const base = normalizeCustom(current);
  const extra = normalizeCustom(incoming);
  const result: RxCustomContent = {};

  [...new Set([...Object.keys(base), ...Object.keys(extra)])].forEach((key) => {
    const kept = (base[key] ?? []).filter((item) => item.text.trim());
    const added = (extra[key] ?? []).filter((item) => item.text.trim() && !kept.some((existing) => sameText(existing.text, item.text)));
    const list = [...kept];
    added.forEach((item) => {
      if (!list.some((existing) => sameText(existing.text, item.text))) list.push({ ...item });
    });
    result[key] = list.slice(0, RX_MAX_CUSTOM_ITEMS);
  });

  return result;
}

export function sanitizeCustom(custom: RxCustomContent | undefined, keys?: Iterable<string>): RxCustomContent {
  const allowed = keys ? new Set(keys) : null;
  const result: RxCustomContent = {};

  Object.entries(normalizeCustom(custom)).forEach(([key, list]) => {
    if (allowed && !allowed.has(key)) return;
    result[key] = list.filter((item) => item.text.trim());
  });

  return result;
}

export function contentForSave(content: RxContent, layout: Pick<RxLayout, "sections">): RxContent {
  return { ...content, custom: sanitizeCustom(content.custom, customKeysOf(layout)) };
}

export const customKeysOf = (layout: Pick<RxLayout, "sections">): RxCustomKey[] =>
  layout.sections.map((section) => section.key).filter(isCustomKey);

export function customItemParts(item: RxCustomItem, options: RxCustomOptions): { text: string; extras: string[] } {
  const extras = [options.duration ? item.duration.trim() : "", options.note ? item.note.trim() : ""].filter(Boolean);

  return { text: item.text, extras };
}

export function customSampleLines(options: RxCustomOptions): string[] {
  if (options.textarea) return ["Free text written for this section"];

  const durations = [" - 2 days", " - 1 week"];
  const notes = [" - sample note", ""];

  return ["Sample item", "Another item"].map(
    (line, index) => `${line}${options.duration ? durations[index] : ""}${options.note ? notes[index] : ""}`,
  );
}

export type EditorItemKey = RxSectionKey | "signature";

export interface EditorItem {
  key: EditorItemKey;
  column: 0 | 1;
  visible: boolean;
  title: string;
  print: boolean;
  height: number | null;
  style: RxSectionStyle;
  custom?: RxCustomOptions;
  medicine?: RxMedicineOptions;
}

export function layoutToItems(layout: RxLayout, showSignature: boolean): EditorItem[] {
  const sections = [...layout.sections].sort((a, b) =>
    a.column === b.column ? 0 : a.column === "left" ? -1 : 1,
  );
  const items: EditorItem[] = sections.map((section) => ({
    key: section.key,
    column: section.column === "left" ? 0 : 1,
    visible: section.visible,
    title: section.title,
    print: section.print !== false,
    height: section.height || null,
    style: { ...DEFAULT_SECTION_STYLE, ...section.style },
    ...(isCustomKey(section.key) ? { custom: customOptions(section.custom) } : {}),
    ...(section.key === "medicines" ? { medicine: medicineOptions(section.medicine) } : {}),
  }));
  items.push({
    key: "signature",
    column: 1,
    visible: showSignature,
    title: "Signature",
    print: true,
    height: null,
    style: DEFAULT_SECTION_STYLE,
  });

  return items;
}

export function itemsToSections(items: EditorItem[], fallbackTitle: (key: string) => string): RxSectionLayout[] {
  const body = items.filter((item) => item.key !== "signature");

  return [...body.filter((item) => item.column === 0), ...body.filter((item) => item.column === 1)].map((item) => {
    const key = item.key as RxSectionKey;
    const custom = isCustomKey(key);

    return {
      key,
      title: custom ? item.title.trim() : item.title.trim() || fallbackTitle(key),
      visible: item.visible,
      column: (item.column === 0 ? "left" : "right") as RxColumn,
      print: item.print,
      height: item.height,
      style: item.style,
      ...(custom ? { custom: customOptions(item.custom) } : {}),
      ...(key === "medicines" ? { medicine: medicineOptions(item.medicine) } : {}),
    };
  });
}

export function countCustomItems(items: EditorItem[]): number {
  return items.filter((item) => isCustomKey(item.key)).length;
}

export function canAddCustomSection(items: EditorItem[]): boolean {
  return countCustomItems(items) < RX_MAX_CUSTOM_SECTIONS;
}

export function createCustomItem(
  items: EditorItem[],
  column: 0 | 1,
  fallbackTitle: (key: string) => string,
  random: () => number = Math.random,
): EditorItem {
  const titles = items.map((item) =>
    isCustomKey(item.key) ? item.title : item.title.trim() || fallbackTitle(item.key),
  );

  return {
    key: generateCustomKey(items.map((item) => item.key), random),
    column,
    visible: true,
    title: uniqueSectionTitle(DEFAULT_CUSTOM_TITLE, titles),
    print: true,
    height: null,
    style: { ...DEFAULT_SECTION_STYLE },
    custom: { ...DEFAULT_CUSTOM_OPTIONS },
  };
}

export function insertBeforeSignature(items: EditorItem[], item: EditorItem): EditorItem[] {
  const index = items.findIndex((existing) => existing.key === "signature");

  return index === -1 ? [...items, item] : [...items.slice(0, index), item, ...items.slice(index)];
}
