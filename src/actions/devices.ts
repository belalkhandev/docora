import { submit } from "@/lib/api/client";
import { failure } from "@/lib/actions";
import type { ActionResult } from "@/types/api";

export async function removeDevice(id: number, basePath: string): Promise<ActionResult> {
  try {
    await submit(`${basePath}/${id}`, "DELETE");
    return { ok: true, message: "Device removed." };
  } catch (error) {
    return failure(error);
  }
}
