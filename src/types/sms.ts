export type SmsKind = "received" | "confirmed" | "cancelled" | "rescheduled" | "reminder" | "prescription" | "follow_up";

export interface SmsMessage {
  id: number;
  to: string;
  body: string;
  kind: SmsKind;
  appointmentId: number | null;
  sentAt: string;
}

export type SmsType = "masking" | "non_masking";

export type SmsStatus = "queued" | "sent" | "failed" | "blocked";

export interface SmsAccount {
  balance: number;
  type: SmsType;
  rates: Record<SmsType, number>;
  low: boolean;
  enabled: boolean;
}

export interface SmsSwitches {
  sms_enabled: boolean;
  received_sms: boolean;
  confirmed_sms: boolean;
  rescheduled_sms: boolean;
  cancelled_sms: boolean;
  reminder_sms: boolean;
  follow_up_sms: boolean;
  prescription_sms: boolean;
  reminder_timing: "day_before" | "same_day";
  follow_up_days_before: number;
}

export interface SmsLogRow {
  id: number;
  to: string;
  kind: string;
  body: string;
  type: SmsType;
  segments: number;
  cost: number;
  status: SmsStatus;
  refunded: boolean;
  sentAt: string;
}

export interface SmsStats {
  from: string;
  to: string;
  messages: number;
  segments: number;
  cost: number;
  buckets: { date: string; messages: number; segments: number; cost: number }[];
}

export interface SmsPurchaseRow {
  id: number;
  amount: number;
  method: string;
  reference: string;
  status: "pending" | "approved" | "rejected";
  note: string | null;
  createdAt: string;
}

export interface SmsCustomTemplate {
  id: number;
  name: string;
  body: string;
}

export interface SmsSystemTemplate {
  kind: string;
  default: string;
  body: string | null;
  variables: string[];
}
