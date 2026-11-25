import type { BillingProduct, DiscountKind, PriceQuote } from "@/types/admin";

export const productLabels: Record<BillingProduct, string> = {
  profile: "Doctor profile",
  appointments: "Appointments",
  prescriptions: "Prescriptions + Appointments",
};

export const termLabels: Record<string, string> = {
  lifetime: "One time, for life",
  yearly: "Every year",
  monthly: "Per month",
};

export const discountLabels: Record<DiscountKind, string> = {
  percent: "Percent off",
  fixed: "Fixed amount off",
  free: "Free",
};

export const formatBdt = (amount: number) => `BDT ${amount.toLocaleString("en-US", { maximumFractionDigits: 2 })}`;

export const toPickerValue = (iso: string | null | undefined) => (iso ? iso.slice(0, 16).replace("T", " ") : "");

export function describeDiscount(type: DiscountKind | null | undefined, value: number | string | null | undefined) {
  if (type === "free") return "Free";
  if (type === "percent") return `${value}% off`;
  if (type === "fixed") return `${formatBdt(Number(value))} off`;
  return "No discount";
}

export function quoteSummary(quote: PriceQuote | undefined) {
  if (!quote) return "";
  if (quote.source === "none") return `Doctors pay ${formatBdt(quote.final)} now.`;
  const from = quote.source === "campaign" ? `campaign “${quote.label}”` : "standing discount";
  return `Doctors pay ${quote.isFree ? "nothing" : formatBdt(quote.final)} now (${from}, saves ${formatBdt(quote.saved)}).`;
}
