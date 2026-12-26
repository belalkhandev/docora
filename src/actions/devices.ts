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

export async function letDeviceBook(id: number, basePath: string, takesBookings: boolean): Promise<ActionResult> {
  try {
    await submit(`${basePath}/${id}/bookings`, "PATCH", { takes_bookings: takesBookings });
    return { ok: true, message: takesBookings ? "This computer takes appointments without internet." : "This computer no longer takes appointments without internet." };
  } catch (error) {
    return failure(error);
  }
}
