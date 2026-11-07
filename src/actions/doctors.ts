import { failure } from "@/lib/actions";
import { appLocale, submit } from "@/lib/api/client";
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

export const saveChamber = (id: number | null, input: ChamberInput) =>
  run(
    () => (id === null ? submit(routes.dashboardChambers, "POST", chamberPayload(input)) : submit(`${routes.dashboardChambers}/${id}`, "PUT", chamberPayload(input))),
    "Chamber saved successfully.",
  );

export const deleteChamber = (id: number) =>
  run(() => submit(`${routes.dashboardChambers}/${id}`, "DELETE"), "Chamber removed.");

export async function updateProfilePhoto(photo: string | null): Promise<ActionResult> {
  try {
    const form = new FormData();
    if (photo) {
      const blob = await (await fetch(photo)).blob();
      form.append("photo", blob, "photo");
    }
    const token = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]*)/)?.[1] ?? "");
    const response = await fetch(`${routes.dashboardProfile}/photo`, {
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
