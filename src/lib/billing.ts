export function formatTaka(amount: number) {
  return `${amount < 0 ? "-" : ""}৳${new Intl.NumberFormat("en", { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Math.abs(amount))}`;
}

export function formatInvoiceTime(iso: string) {
  return new Date(iso).toLocaleString("en", { day: "numeric", month: "short", year: "numeric", hour: "numeric", minute: "2-digit" });
}

export const methodLabel: Record<string, string> = { eps: "Card / Mobile banking", bkash: "bKash", nagad: "Nagad", bank: "Bank transfer" };

export const methodDestination: Record<string, { label: string; howTo: string }> = {
  bkash: { label: "To this bKash number", howTo: "Open the bKash app, choose Send Money, and send the exact amount to this number." },
  nagad: { label: "To this Nagad number", howTo: "Open the Nagad app, choose Send Money, and send the exact amount to this number." },
  bank: { label: "To this account", howTo: "Transfer the exact amount from your bank app or branch to this account." },
};

export function formatDay(iso: string | null) {
  return iso ? new Date(iso).toLocaleDateString("en", { day: "numeric", month: "short", year: "numeric" }) : "";
}

export function monthsLabel(months: number) {
  return `${months} ${months === 1 ? "month" : "months"}`;
}

export function daysSince(iso: string) {
  return Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 86400000));
}

export const MAX_ATTACHMENT_BYTES = 4 * 1024 * 1024;

export function newPayment(method: string): import("@/types/billing").PaymentForm {
  return { method, reference: "", senderPhone: "", bankName: "", accountName: "", accountNo: "", attachment: null };
}

export function paymentReady(form: import("@/types/billing").PaymentForm) {
  if (form.method === "eps") return true;
  if (form.reference.trim().length < 4) return false;
  if (form.method === "bank") return Boolean(form.bankName.trim() && form.accountName.trim() && form.accountNo.trim());

  return true;
}

export function offLabel(original: number, price: number): string | null {
  if (price >= original) return null;
  if (price <= 0) return "Free";

  return `${Math.round(((original - price) / original) * 100)}% off`;
}

export function payLabel(method: string, total: number) {
  return method === "eps" ? `Pay ${formatTaka(total)} now` : `Send payment · ${formatTaka(total)}`;
}
