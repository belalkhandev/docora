import { routes } from "@/config/site";
import { submit } from "@/lib/api/client";
import { failure } from "@/lib/actions";
import type { ActionResult } from "@/types/api";

export async function removeDevice(id: number): Promise<ActionResult> {
  try {
    await submit(`${routes.dashboardDevices}/${id}`, "DELETE");
    return { ok: true, message: "Device removed." };
  } catch (error) {
    return failure(error);
  }
}
