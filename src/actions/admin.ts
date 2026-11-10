import { failure } from "@/lib/actions";
import { submit } from "@/lib/api/client";
import type { ActionResult } from "@/types/api";

async function run(task: () => Promise<void>, message: string): Promise<ActionResult> {
  try {
    await task();
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

export const reviewInvoice = (id: number, action: "approve" | "reject", note: string) =>
  run(() => submit(`/admin/invoices/${id}`, "PATCH", { action, note }), action === "approve" ? "Payment approved." : "Payment rejected.");

export const reviewSmsPurchase = (id: number, action: "approve" | "reject", note: string) =>
  run(() => submit(`/admin/sms/purchases/${id}`, "PATCH", { action, note }), action === "approve" ? "Purchase approved." : "Purchase rejected.");

export const adjustSmsBalance = (doctorId: number, amount: number, note: string) =>
  run(() => submit("/admin/sms/credit", "POST", { doctor_id: doctorId, amount, note }), "Balance adjusted.");

export const saveSmsPricing = (values: { rateNonMasking: string; rateMasking: string; minPurchase: string; paymentNote: string }) =>
  run(
    () =>
      submit("/admin/sms/settings", "PUT", {
        rate_non_masking: values.rateNonMasking,
        rate_masking: values.rateMasking,
        min_purchase: values.minPurchase,
        payment_note: values.paymentNote,
      }),
    "SMS pricing saved.",
  );

export const approveDoctor = (id: number) =>
  run(() => submit(`/admin/doctors/${id}/status`, "PATCH", { status: "published" }), "Doctor approved and published.");

export const setUserActive = (id: number, active: boolean) =>
  run(() => submit(`/admin/users/${id}`, "PATCH", { active }), active ? "User activated." : "User deactivated.");

export const setReviewVisible = (id: number, visible: boolean) =>
  run(() => submit(`/admin/reviews/${id}`, "PATCH", { visible }), visible ? "Review is visible." : "Review hidden.");

export const setArticleStatus = (id: number, status: "draft" | "published") =>
  run(() => submit(`/admin/articles/${id}`, "PATCH", { status }), status === "published" ? "Article published." : "Article unpublished.");

export const saveSpecialty = (id: number | null, name: string, nameBn: string) =>
  run(
    () => (id === null ? submit("/admin/specialties", "POST", { name, name_bn: nameBn }) : submit(`/admin/specialties/${id}`, "PUT", { name, name_bn: nameBn })),
    id === null ? "Specialty added." : "Specialty updated.",
  );

export const deleteSpecialty = (id: number) => run(() => submit(`/admin/specialties/${id}`, "DELETE"), "Specialty deleted.");

export const deleteHospital = (id: number) => run(() => submit(`/admin/hospitals/${id}`, "DELETE"), "Hospital deleted.");

export interface HospitalValues {
  name: string;
  nameBn: string;
  ownership: string;
  area: string;
  phone: string;
  emergencyPhone: string;
  website: string;
  established: string;
  beds: string;
  address: string;
  about: string;
  aboutBn: string;
  departments: string;
  featured: boolean;
}

export const saveHospital = (id: number | null, values: HospitalValues) => {
  const body = {
    name: values.name,
    name_bn: values.nameBn || null,
    ownership: values.ownership,
    area: values.area,
    phone: values.phone,
    emergency_phone: values.emergencyPhone || null,
    website: values.website || null,
    established: values.established || null,
    beds: values.beds || null,
    address: values.address,
    about: values.about,
    about_bn: values.aboutBn || null,
    departments: values.departments,
    featured: values.featured,
  };

  return run(
    () => (id === null ? submit("/admin/hospitals", "POST", body) : submit(`/admin/hospitals/${id}`, "PUT", body)),
    id === null ? "Hospital created." : "Hospital updated.",
  );
};

export interface AiSettingsInput {
  enabled: boolean;
  textEnabled: boolean;
  voiceEnabled: boolean;
  voice: string;
  assistantName: string;
  textModel: string;
  liveModel: string;
  maxResults: string;
  greetingEn: string;
  greetingBn: string;
}

export const saveAiSettings = (values: AiSettingsInput) =>
  run(
    () =>
      submit("/admin/ai", "PUT", {
        enabled: values.enabled,
        text_enabled: values.textEnabled,
        voice_enabled: values.voiceEnabled,
        voice: values.voice,
        assistant_name: values.assistantName,
        text_model: values.textModel,
        live_model: values.liveModel,
        max_results: values.maxResults,
        greeting_en: values.greetingEn,
        greeting_bn: values.greetingBn,
      }),
    "AI assistant settings saved.",
  );
