export type BillingStage = "profile" | "payment" | "verifying" | "review" | "suspended" | "active";

export type BillingFeatureKey = "appointments" | "prescriptions";

export type BillingFeaturePhase = "none" | "active" | "ending" | "grace" | "locked";

export interface BillingFeatureState {
  state: BillingFeaturePhase;
  active: boolean;
  renewable: boolean;
  until: string | null;
  daysLeft: number | null;
  opensOn: string | null;
  graceEndsOn: string | null;
  /** Organization name when one of its seats gives the later date; null when the doctor pays. */
  paidBy?: string | null;
}

export type BillingTrialStatus = "none" | "pending" | "running" | "ended";

export interface BillingTrial {
  eligible: boolean;
  days: number;
  status: BillingTrialStatus;
  endsAt: string | null;
  daysLeft: number | null;
  feeOwed: boolean;
}

export interface BillingAccess {
  stage: BillingStage;
  profilePaid: boolean;
  trial: BillingTrial;
  features: Record<BillingFeatureKey, BillingFeatureState>;
}

export interface BillingPrices {
  profile: number;
  profileTerm: "lifetime" | "yearly";
  original: { profile: number; appointments: number; prescriptions: number };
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
  senderPhone: string | null;
  bankName: string | null;
  accountName: string | null;
  accountNo: string | null;
  hasAttachment: boolean;
  createdAt: string;
}

export interface PaymentForm {
  method: string;
  reference: string;
  senderPhone: string;
  bankName: string;
  accountName: string;
  accountNo: string;
  attachment: File | null;
}
