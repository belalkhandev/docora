export type SmsKind = "received" | "confirmed" | "cancelled" | "rescheduled" | "follow_up";

export interface SmsMessage {
  id: number;
  to: string;
  body: string;
  kind: SmsKind;
  appointmentId: number | null;
  sentAt: string;
}
