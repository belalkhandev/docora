import { api, camel, snake, submit, submitForm } from "@/lib/api/client";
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

export type LabReportStatus = "draft" | "submitted" | "released";

export interface LabRow {
  id: number;
  name: string;
  status: LabStatus;
  billId: number;
  billNumber: string;
  due: number;
  patientName: string;
  patientPhone: string | null;
  doctorName: string | null;
  createdAt: string;
  readyAt: string | null;
  department?: string | null;
  isTyped?: boolean;
  reportStatus?: LabReportStatus | null;
}

export interface Option {
  value: string;
  label: string;
}

export interface Pathology {
  departments: Option[];
  tests: { id: number; code: string | null; department: string | null; sample: string | null; reportHours: number | null }[];
  accessories: { testId: number; items: { id: number; name: string; price: number }[] }[];
  packages: { id: number; name: string; price: number; tests: { id: number; name: string }[] }[];
}

export function labStage(order: Pick<LabRow, "status" | "reportStatus">): { label: string; tone: "neutral" | "warning" | "brand" | "success" } {
  if (order.status === "collected" && order.reportStatus === "submitted") return { label: "Waiting for check", tone: "brand" };
  if (order.status === "collected" && order.reportStatus === "draft") return { label: "Results started", tone: "warning" };
  if (order.status === "ready") return { label: labStatusLabel.ready, tone: "success" };
  if (order.status === "delivered") return { label: labStatusLabel.delivered, tone: "neutral" };
  return { label: labStatusLabel[order.status], tone: labStatusTone[order.status] };
}

export const labReportHref = (order: Pick<LabRow, "id" | "isTyped">) => `/org/lab/${order.id}/${order.isTyped ? "print" : "report"}`;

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

export const collectAll = (billId: number) => run(() => submit(`/org/lab/bills/${billId}/collect`, "POST"), "Samples taken.");

export type ReportStep = "draft" | "submit" | "release";

const saved: Record<ReportStep, string> = { draft: "Draft saved.", submit: "Sent for checking.", release: "Report released." };

export const saveResults = (id: number, step: ReportStep, body: Record<string, unknown>) => run(() => submit(`/org/lab/${id}/results`, "PUT", snake({ ...body, step })), saved[step]);
export const returnResults = (id: number, version: number, reason: string) => run(() => submit(`/org/lab/${id}/results/return`, "POST", { version, reason }), "Sent back to the lab.");
export const correctReport = (id: number, reason: string) => run(() => submit(`/org/lab/${id}/results/correct`, "POST", { reason }), "Open for correction.");
export const discardResults = (id: number) => run(() => submit(`/org/lab/${id}/results`, "DELETE"), "Results thrown away.");

export const saveSetup = (kind: "packages" | "accessories", id: number | null, body: Record<string, unknown>) =>
  run(() => submit(`/org/lab/setup/${kind}${id === null ? "" : `/${id}`}`, id === null ? "POST" : "PUT", snake(body)), "Saved.");

export const savePrintSettings = (body: Record<string, unknown>) => run(() => submit("/org/lab/setup/print", "PUT", snake(body)), "Saved.");

export function saveSignatory(id: number | null, values: { name: string; designation: string; qualification: string; isActive: boolean; signature: File | null; removeSignature: boolean }) {
  const body = new FormData();
  body.set("name", values.name);
  body.set("designation", values.designation);
  body.set("qualification", values.qualification);
  body.set("is_active", values.isActive ? "1" : "0");
  body.set("remove_signature", values.removeSignature ? "1" : "0");
  if (values.signature) body.set("signature", values.signature);
  return run(() => submitForm(`/org/lab/setup/signatories${id === null ? "" : `/${id}`}`, "POST", body), "Saved.");
}

export const saveFullTest = (id: number | null, body: Record<string, unknown>) =>
  run(() => api(`/org/lab/setup/tests${id === null ? "" : `/${id}`}`, { method: id === null ? "POST" : "PUT", body: snake(body), raw: true }), "Test saved.");

export async function adoptTests(tests: { key: string; price: number }[]): Promise<ActionResult> {
  try {
    const { added } = await api<{ added: number }>("/org/lab/setup/library", { method: "POST", body: { tests }, raw: true });
    return { ok: true, message: `${added} ${added === 1 ? "test" : "tests"} added.` };
  } catch (error) {
    return failure(error);
  }
}

export interface FoundPatient {
  name: string;
  phone: string | null;
  age: string | null;
  gender: string | null;
}

export const findPatients = async (term: string) => camel<FoundPatient[]>(await api("/org/bills/patients", { query: { q: term }, raw: true }));
