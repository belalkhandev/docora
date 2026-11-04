import type { Locale } from "./config";

const INTL_LOCALES: Record<Locale, string> = { en: "en", bn: "bn-BD" };

export function fill(template: string, values: Record<string, string | number>) {
  return template.replace(/\{(\w+)\}/g, (match, key: string) =>
    key in values ? String(values[key]) : match,
  );
}

export function label(map: Record<string, string>, key: string) {
  return map[key] ?? key;
}

export function createFormatters(locale: Locale) {
  const intl = INTL_LOCALES[locale];
  const number = new Intl.NumberFormat(intl);
  const decimal = new Intl.NumberFormat(intl, { minimumFractionDigits: 1, maximumFractionDigits: 1 });

  return {
    number: (value: number) => number.format(value),
    rating: (value: number) => decimal.format(value),
    currency: (amount: number, currency: string) =>
      new Intl.NumberFormat(intl, {
        style: "currency",
        currency,
        currencyDisplay: "narrowSymbol",
        maximumFractionDigits: 0,
      }).format(amount),
    time: (value: string) => {
      const [hours, minutes] = value.split(":").map(Number);
      return new Intl.DateTimeFormat(intl, { hour: "numeric", minute: "2-digit", hour12: true }).format(
        new Date(2000, 0, 1, hours, minutes),
      );
    },
    day: (value: string, options: Intl.DateTimeFormatOptions) =>
      new Intl.DateTimeFormat(intl, options).format(new Date(`${value}T00:00:00`)),
    date: (value: string) =>
      new Intl.DateTimeFormat(intl, { dateStyle: "medium" }).format(new Date(value)),
  };
}

export type Formatters = ReturnType<typeof createFormatters>;
