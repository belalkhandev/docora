export function formatTaka(amount: number) {
  return `৳${new Intl.NumberFormat("en", { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(amount)}`;
}

export function formatInvoiceTime(iso: string) {
  return new Date(iso).toLocaleString("en", { day: "numeric", month: "short", year: "numeric", hour: "numeric", minute: "2-digit" });
}
