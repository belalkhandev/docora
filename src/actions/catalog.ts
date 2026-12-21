import { failure } from "@/lib/actions";
import { api, submit } from "@/lib/api/client";
import type { ActionResult } from "@/types/api";

export type CatalogArea = "admin" | "org";

export interface MedicineValues {
  brand: string;
  generic: string;
  form: string;
  strength: string;
  pack: string;
  price: string;
  company: string;
}

export interface GenericValues {
  name: string;
  classes: string[];
  sections: Record<string, string>;
}

async function run(task: () => Promise<void>, message: string): Promise<ActionResult> {
  try {
    await task();
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

export const saveTerm = (area: CatalogArea, kind: string, id: number | null, values: { en: string; bn: string }) =>
  run(() => submit(id === null ? `/${area}/catalog/${kind}` : `/${area}/catalog/${kind}/${id}`, id === null ? "POST" : "PUT", values), id === null ? "Item added." : "Item saved.");

export const deleteTerm = (area: CatalogArea, kind: string, id: number) => run(() => submit(`/${area}/catalog/${kind}/${id}`, "DELETE"), "Item deleted.");

export const openTermToEveryone = (kind: string, id: number) => run(() => submit(`/admin/catalog/${kind}/${id}/everyone`, "POST"), "Available to every doctor now.");

export const saveMedicine = (area: CatalogArea, id: number | null, values: MedicineValues) =>
  run(() => submit(id === null ? `/${area}/medicines` : `/${area}/medicines/${id}`, id === null ? "POST" : "PUT", values), id === null ? "Medicine added." : "Medicine saved.");

export const setMedicineActive = (area: CatalogArea, id: number, active: boolean) =>
  run(() => submit(`/${area}/medicines/${id}/active`, "PATCH", { active }), active ? "Medicine switched on." : "Medicine switched off.");

export const deleteMedicine = (area: CatalogArea, id: number) => run(() => submit(`/${area}/medicines/${id}`, "DELETE"), "Medicine deleted.");

export const openMedicineToEveryone = (id: number, values: MedicineValues) => run(() => submit(`/admin/medicines/${id}/everyone`, "POST", values), "Available to every doctor now.");

export async function searchGenerics(area: CatalogArea, q: string): Promise<string[]> {
  try {
    return (await api<{ data: string[] }>(`/${area}/medicines/generics`, { query: { q } })).data;
  } catch {
    return [];
  }
}

export const saveGeneric = (id: number | null, values: GenericValues) =>
  run(() => submit(id === null ? "/admin/generics" : `/admin/generics/${id}`, id === null ? "POST" : "PUT", values), id === null ? "Generic added." : "Generic saved.");

export const deleteGeneric = (id: number) => run(() => submit(`/admin/generics/${id}`, "DELETE"), "Generic deleted.");
