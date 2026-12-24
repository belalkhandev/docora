export function queryString(params: Record<string, string | number | null | undefined>) {
  const query = new URLSearchParams();

  Object.entries(params).forEach(([key, value]) => {
    if (value !== null && value !== undefined && value !== "") query.set(key, String(value));
  });

  const text = query.toString();
  return text ? `?${text}` : "";
}

export function formatDateTime(iso: string) {
  return new Date(iso).toLocaleString("en", { day: "numeric", month: "short", year: "numeric", hour: "numeric", minute: "2-digit" });
}

export function formatAmount(amount: number) {
  return new Intl.NumberFormat("en", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount);
}

export const methodLabel: Record<string, string> = { eps: "EPS", bkash: "bKash", nagad: "Nagad", bank: "Bank transfer" };
