const SUPERSCRIPT = ["⁰", "¹", "²", "³", "⁴", "⁵", "⁶", "⁷", "⁸", "⁹"];
const SUBSCRIPT = ["₀", "₁", "₂", "₃", "₄", "₅", "₆", "₇", "₈", "₉"];
const BANGLA_DIGITS = ["০", "১", "২", "৩", "৪", "৫", "৬", "৭", "৮", "৯"];

const LEGACY_GLYPHS: Record<string, string> = {
  "½": "1/2",
  "¼": "1/4",
  "¾": "3/4",
  "⅓": "1/3",
  "⅔": "2/3",
  "⅛": "1/8",
};

const DECIMALS: Record<string, string> = { "5": "1/2", "25": "1/4", "75": "3/4", "125": "1/8" };

export const DOSE_FRACTIONS = ["1/8", "1/4", "1/3", "1/2", "2/3", "3/4"] as const;

const FRACTION_PATTERN = /[⁄/]/;

export const hasFraction = (value: string) => FRACTION_PATTERN.test(value);

const mapDigits = (value: string, digits: string[]) => value.replace(/\d/g, (digit) => digits[Number(digit)]);

export function formatFraction(top: string, bottom: string) {
  return `${mapDigits(top, SUPERSCRIPT)}⁄${mapDigits(bottom, SUBSCRIPT)}`;
}

export function toRaw(value: string) {
  return value
    .replace(/[০-৯]/g, (digit) => String(BANGLA_DIGITS.indexOf(digit)))
    .replace(/[½¼¾⅓⅔⅛]/g, (glyph) => LEGACY_GLYPHS[glyph])
    .replace(/([⁰¹²³⁴⁵⁶⁷⁸⁹]+)⁄([₀-₉]+)/g, (_, top: string, bottom: string) =>
      `${[...top].map((digit) => SUPERSCRIPT.indexOf(digit)).join("")}/${[...bottom].map((digit) => SUBSCRIPT.indexOf(digit)).join("")}`,
    );
}

function normalizePart(part: string) {
  const decimal = part.match(/^(\s*)(\d*)\.(\d+)(\s*)$/);
  if (decimal) {
    const [, lead, whole, digits, trail] = decimal;
    const [top, bottom] = (DECIMALS[digits] ?? "").split("/");

    return top ? `${lead}${whole && whole !== "0" ? whole : ""}${formatFraction(top, bottom)}${trail}` : part;
  }

  const spaced = part.match(/^(\s*)(\d+)[\s-]+(\d+)\/(\d+)(\s*)$/);
  const compact = part.match(/^(\s*)(\d*)(\d)\/(\d+)(\s*)$/);
  const found = spaced ?? compact;
  if (!found) return part;

  const [, lead, first, second, bottom, trail] = found;
  let whole = first;
  let top = second;

  if (!spaced && top === "0") {
    top = `${first}0`;
    whole = "";
  }

  if (Number(bottom) === 0 || Number(top) === 0) return part;

  return `${lead}${whole && whole !== "0" ? whole : ""}${formatFraction(top, bottom)}${trail}`;
}

export function normalizeFrequency(value: string) {
  return toRaw(value).split("+").map(normalizePart).join("+");
}
