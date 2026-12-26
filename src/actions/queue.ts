import { failure } from "@/lib/actions";
import { submit } from "@/lib/api/client";
import type { ActionResult } from "@/types/api";

async function post(path: string, message: string, body?: Record<string, unknown>): Promise<ActionResult> {
  try {
    await submit(path, "POST", body);
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

export const callNext = (queuePath: string, chamberId: number, series: "regular" | "report") =>
  post(`${queuePath}/${chamberId}/next`, series === "report" ? "Next report called." : "Next patient called.", { series });

export const callPatient = (queuePath: string, chamberId: number, appointmentId: number) => post(`${queuePath}/${chamberId}/call/${appointmentId}`, "Patient called.");

export const recallCurrent = (queuePath: string, chamberId: number) => post(`${queuePath}/${chamberId}/recall`, "Called again.");

export const rotateScreenLink = (queuePath: string) => post(`${queuePath}/screen`, "New screen link made. The old link no longer works.");

export const rotateQueueLink = (queuePath: string, chamberId: number) => post(`${queuePath}/${chamberId}/token`, "New screen link made. The old link no longer works.");
