import { submit, submitForm } from "@/lib/api/client";
import { failure } from "@/lib/actions";
import type { ActionResult } from "@/types/api";

export type LabStatus = "ordered" | "collected" | "ready" | "delivered";

export const labStatusLabel: Record<LabStatus, string> = { ordered: "Ordered", collected: "Sample taken", ready: "Report ready", delivered: "Delivered" };
export const labStatusTone = { ordered: "neutral", collected: "warning", ready: "brand", delivered: "success" } as const;

export interface LabTest {
  id: number;
  name: string;
  price: number;
}

async function run(task: () => Promise<unknown>, message: string): Promise<ActionResult> {
  try {
    await task();
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

export const moveLabOrder = (id: number, status: LabStatus) => run(() => submit(`/org/lab/${id}/status`, "PATCH", { status }), "Saved.");

export function uploadLabReport(id: number, file: File) {
  const body = new FormData();
  body.set("report", file);
  return run(() => submitForm(`/org/lab/${id}/report`, "POST", body), "Report uploaded.");
}

export const saveLabTest = (id: number | null, test: { name: string; price: string; isActive: boolean }) =>
  run(() => submit(id === null ? "/org/lab/tests" : `/org/lab/tests/${id}`, id === null ? "POST" : "PUT", { name: test.name, price: test.price, is_active: test.isActive }), id === null ? "Test added." : "Test saved.");
