type Value = string | null | undefined;

const plain = (value: Value): string => (value ?? "").trim().toLowerCase().normalize("NFC");

export function matchRank(term: string, values: Value[]): number | null {
  const wanted = plain(term);
  const texts = values.map(plain);
  if (wanted === "" || texts.includes(wanted)) return 0;
  if (texts.some((text) => text.startsWith(wanted))) return 1;
  return texts.some((text) => text.includes(wanted)) ? 2 : null;
}

export function bestMatchFirst<T>(items: readonly T[], term: string, valuesOf: (item: T) => Value[]): T[] {
  const rank = new Map(items.map((item) => [item, matchRank(term, valuesOf(item)) ?? 3]));
  return [...items].sort((a, b) => rank.get(a)! - rank.get(b)!);
}

export function searchIn<T>(items: readonly T[], term: string, valuesOf: (item: T) => Value[]): T[] {
  return bestMatchFirst(
    items.filter((item) => matchRank(term, valuesOf(item)) !== null),
    term,
    valuesOf,
  );
}
