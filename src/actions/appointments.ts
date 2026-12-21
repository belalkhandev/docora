import { failure } from "@/lib/actions";
import { submit } from "@/lib/api/client";
import { routes } from "@/config/site";
import { snake } from "@/lib/api/client";
import type { ActionResult } from "@/types/api";
import type { AppointmentFormInput, AppointmentStatus } from "@/types/appointment";

export async function updateAppointmentStatus(id: number, status: AppointmentStatus, basePath: string = routes.dashboardAppointments): Promise<ActionResult> {
  try {
    await submit(`${basePath}/${id}/status`, "PATCH", { status });
    return { ok: true, message: `Appointment ${status}.` };
  } catch (error) {
    return failure(error);
  }
}

export async function saveAppointment(id: number | null, input: AppointmentFormInput, basePath: string = routes.dashboardAppointments): Promise<ActionResult> {
  try {
    await (id === null
      ? submit(basePath, "POST", snake(input))
      : submit(`${basePath}/${id}`, "PUT", snake(input)));
    return { ok: true, message: id === null ? "Appointment added." : "Appointment updated." };
  } catch (error) {
    return failure(error);
  }
}
