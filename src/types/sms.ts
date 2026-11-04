export type SmsKind = "received" | "confirmed" | "cancelled" | "rescheduled";

export interface SmsMessage {
  id: number;
  to: string;
  body: string;
  kind: SmsKind;
  appointmentId: number | null;
  sentAt: string;
}
