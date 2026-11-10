export type BillingStage = "profile" | "payment" | "verifying" | "review" | "suspended" | "active";

export interface BillingFeatureState {
  active: boolean;
  until: string | null;
}

export interface BillingAccess {
  stage: BillingStage;
  profilePaid: boolean;
  features: Record<"appointments" | "prescriptions", BillingFeatureState>;
}

export interface BillingPrices {
  profile: number;
  appointments: number;
  prescriptions: number;
  maxMonths: number;
}

export interface BillingInvoiceItem {
  key: string;
  label: string;
  months: number | null;
  amount: number;
}

export interface BillingInvoice {
  id: number;
  number: string;
  status: "pending" | "paid" | "rejected";
  total: number;
  method: string;
  reference: string;
  note: string | null;
  items: BillingInvoiceItem[];
  createdAt: string;
}
