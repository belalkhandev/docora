import { api, camel, snake, submit } from "@/lib/api/client";
import type { LabStatus } from "@/lib/lab";
import { failure } from "@/lib/actions";
import type { ActionResult } from "@/types/api";

export type BillItemKind = "consultation" | "lab" | "other" | "package" | "accessory";

export type BillState = "due" | "paid" | "cancelled";

export interface BillRow {
  id: number;
  number: string;
  /** On the receipt that was given without internet. */
  temporaryNumber: string | null;
  /** Not on the server yet, so the bill has no number of its own. */
  isTemporary?: boolean;
  state: BillState;
  patientName: string;
  patientPhone: string | null;
  doctorName: string | null;
  total: number;
  paid: number;
  due: number;
  createdAt: string;
}

export interface BillDetails extends BillRow {
  appointmentId: number | null;
  /** Other bills with the doctor's fee of the same appointment. */
  feeAlsoOn: string[];
  patientAge: string | null;
  patientGender: string | null;
  subtotal: number;
  discount: number;
  discountReason: string | null;
  refunded: number;
  held: number;
  createdBy: string | null;
  cancelledAt: string | null;
  cancelledBy: string | null;
  cancelReason: string | null;
  referredBy?: string | null;
  deliveryAt?: string | null;
  note?: string | null;
  items: { id: number; name: string; quantity: number; unitPrice: number; amount: number; labStatus: LabStatus | null; kind?: BillItemKind; tests?: { name: string; status: LabStatus }[] }[];
  payments: { id: number; isRefund: boolean; method: string; amount: number; reference: string | null; note: string | null; by: string | null; createdAt: string }[];
}

export interface PayMethod {
  value: string;
  label: string;
}

export interface NewBill {
  requestKey: string;
  appointmentId: number | null;
  doctorId: number | null;
  patientName: string;
  patientPhone: string | null;
  patientAge: string | null;
  patientGender: string | null;
  items: { kind: BillItemKind; name: string; quantity: number; unitPrice: number; labTestId?: number; labPackageId?: number }[];
  referredBy?: string | null;
  deliveryAt?: string | null;
  note?: string | null;
  discount: number;
  discountReason: string | null;
  payAmount: number;
  payMethod: string;
  payReference: string | null;
}

export const billStateLabel: Record<BillState, string> = { due: "Due", paid: "Paid", cancelled: "Cancelled" };
export const billStateTone = { due: "warning", paid: "success", cancelled: "neutral" } as const;

/** Sent with every change that moves money, so a repeated request is recorded once. */
export const requestKey = () => {
  const bytes = crypto.getRandomValues(new Uint8Array(16));
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, "0")).join("");
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
};

export const roundMoney = (value: number) => Math.round(value * 100) / 100;

export async function createBill(bill: NewBill): Promise<{ ok: true; id: number; message: string } | Extract<ActionResult, { ok: false }>> {
  try {
    const { id } = camel<{ id: number }>(await api("/org/bills", { method: "POST", body: snake(bill), raw: true }));
    return { ok: true, id, message: "Bill saved." };
  } catch (error) {
    return failure(error);
  }
}

export type BillChange = "payments" | "refunds" | "discount" | "cancel";

const done: Record<BillChange, string> = { payments: "Payment saved.", refunds: "Refund saved.", discount: "Discount saved.", cancel: "Bill cancelled." };

export async function changeBill(id: number, change: BillChange, body: Record<string, unknown>): Promise<ActionResult> {
  try {
    await submit(`/org/bills/${id}/${change}`, "POST", snake(body));
    return { ok: true, message: done[change] };
  } catch (error) {
    return failure(error);
  }
}
