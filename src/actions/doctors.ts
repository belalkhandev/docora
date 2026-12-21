import { failure } from "@/lib/actions";
import { appLocale, submit, submitForm } from "@/lib/api/client";
import { routes } from "@/config/site";
import type { ActionResult } from "@/types/api";
import { chamberPayload, profilePayload, type SpecialtyRef } from "@/lib/map";
import type { ChamberInput, DoctorUpdateInput } from "@/types/doctor";

async function run(task: () => Promise<void>, message: string): Promise<ActionResult> {
  try {
    await task();
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

export const updateMyProfile = (input: DoctorUpdateInput, specialties: SpecialtyRef[]) =>
  run(() => submit(routes.dashboardProfile, "PUT", profilePayload(input, specialties)), "Profile saved successfully.");

export const saveChamber = (id: number | null, input: ChamberInput, basePath: string = routes.dashboardChambers) =>
  run(
    () => (id === null ? submit(basePath, "POST", chamberPayload(input)) : submit(`${basePath}/${id}`, "PUT", chamberPayload(input))),
    "Chamber saved successfully.",
  );

export const setChamberActive = (id: number, active: boolean, basePath: string = routes.dashboardChambers) =>
  run(() => submit(`${basePath}/${id}/active`, "PATCH", { active }), active ? "Chamber switched on." : "Chamber switched off.");

export interface DoctorSettingsInput {
  accepts_appointments: boolean;
  appointment_email: boolean;
  follow_up_email: boolean;
  follow_up_days_before: number;
}

export const saveDoctorSettings = (settings: DoctorSettingsInput, message = "Settings saved.") =>
  run(() => submit(routes.dashboardSettings, "PUT", { ...settings }), message);

export const deleteChamber = (id: number, basePath: string = routes.dashboardChambers) =>
  run(() => submit(`${basePath}/${id}`, "DELETE"), "Chamber removed.");

export async function uploadSignature(file: File): Promise<ActionResult> {
  try {
    const form = new FormData();
    form.append("signature", file);
    await submitForm(`${routes.dashboardProfile}/signature`, "POST", form);
    return { ok: true, message: "Signature saved." };
  } catch (error) {
    return failure(error);
  }
}

export async function removeSignature(): Promise<ActionResult> {
  try {
    await submit(`${routes.dashboardProfile}/signature`, "DELETE");
    return { ok: true, message: "Signature removed." };
  } catch (error) {
    return failure(error);
  }
}

export async function updateProfilePhoto(photo: string | null, endpoint: string = `${routes.dashboardProfile}/photo`): Promise<ActionResult> {
  try {
    const form = new FormData();
    if (photo) {
      const blob = await (await fetch(photo)).blob();
      form.append("photo", blob, "photo");
    }
    const token = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]*)/)?.[1] ?? "");
    const response = await fetch(endpoint, {
      method: "POST",
      body: form,
      redirect: "manual",
      headers: { Accept: "application/json", "Accept-Language": appLocale(), "X-XSRF-TOKEN": token },
    });
    if (!response.ok && response.type !== "opaqueredirect") {
      const payload = await response.json().catch(() => null);
      return { ok: false, message: payload?.message ?? "Photo upload failed.", fieldErrors: { photo: payload?.message ?? "Photo upload failed." } };
    }
    return { ok: true, message: photo === null ? "Photo removed." : "Photo updated." };
  } catch (error) {
    return failure(error);
  }
}

export const updateDoctorAsAdmin = (id: number, input: DoctorUpdateInput, specialties: SpecialtyRef[]) =>
  run(() => submit(`${routes.adminDoctors}/${id}`, "PUT", profilePayload(input, specialties)), "Profile saved successfully.");
