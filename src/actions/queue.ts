import { failure } from "@/lib/actions";
import { submit } from "@/lib/api/client";
import { routes } from "@/config/site";
import type { ActionResult } from "@/types/api";

async function post(path: string, message: string): Promise<ActionResult> {
  try {
    await submit(path, "POST");
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

export const callNext = (chamberId: number) => post(routes.dashboardQueueAction(chamberId, "next"), "Next patient called.");

export const callPatient = (chamberId: number, appointmentId: number) =>
  post(routes.dashboardQueueAction(chamberId, `call/${appointmentId}`), "Patient called.");

export const recallCurrent = (chamberId: number) => post(routes.dashboardQueueAction(chamberId, "recall"), "Called again.");

export const rotateQueueLink = (chamberId: number) =>
  post(routes.dashboardQueueAction(chamberId, "token"), "New screen link made. The old link no longer works.");
