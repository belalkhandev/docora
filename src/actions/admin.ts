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

export const reviewClaim = (id: number, action: "approve" | "reject", note: string) =>
  run(() => submit(`/admin/claims/${id}`, "PATCH", { action, note }), action === "approve" ? "Request accepted." : "Request rejected.");

export const setClaimsEnabled = (enabled: boolean) =>
  run(() => submit("/admin/claims/settings", "PUT", { enabled }), enabled ? "Doctors can now claim their profile." : "Claiming is switched off.");

export const reviewSmsPurchase = (id: number, action: "approve" | "reject", note: string) =>
  run(() => submit(`/admin/sms/purchases/${id}`, "PATCH", { action, note }), action === "approve" ? "Purchase approved." : "Purchase rejected.");

export const adjustSmsBalance = (owner: "doctor" | "organization", id: number, amount: number, note: string) =>
  run(() => submit("/admin/sms/credit", "POST", { [`${owner}_id`]: id, amount, note }), "Balance adjusted.");

export const saveSmsPricing = (values: { rateNonMasking: string; rateMasking: string; minPurchase: string; paymentNote: string; bookingOtpRequired: boolean }) =>
  run(
    () =>
      submit("/admin/sms/settings", "PUT", {
        rate_non_masking: values.rateNonMasking,
        rate_masking: values.rateMasking,
        min_purchase: values.minPurchase,
        payment_note: values.paymentNote,
        booking_otp_required: values.bookingOtpRequired,
      }),
    "SMS settings saved.",
  );

export interface PricingForm {
  amount: string;
  term: string;
  discountType: string;
  discountValue: string;
  discountStartsAt: string;
  discountEndsAt: string;
}

export const savePricing = (forms: Record<string, PricingForm>) =>
  run(
    () =>
      submit("/admin/pricing", "PUT", {
        prices: Object.fromEntries(
          Object.entries(forms).map(([product, form]) => [
            product,
            {
              amount: form.amount,
              term: form.term,
              discount_type: form.discountType || null,
              discount_value: form.discountType === "free" || !form.discountType ? null : form.discountValue,
              discount_starts_at: form.discountType ? form.discountStartsAt || null : null,
              discount_ends_at: form.discountType ? form.discountEndsAt || null : null,
            },
          ]),
        ),
      }),
    "Pricing saved.",
  );

export interface CampaignForm {
  name: string;
  description: string;
  startsAt: string;
  endsAt: string;
  isActive: boolean;
  items: { product: string; type: string; value: string }[];
}

export const saveCampaign = (id: number | null, form: CampaignForm) => {
  const body = {
    name: form.name,
    description: form.description || null,
    starts_at: form.startsAt,
    ends_at: form.endsAt,
    is_active: form.isActive,
    items: form.items.map((item) => ({ product: item.product, type: item.type, value: item.type === "free" ? null : item.value })),
  };

  return run(() => (id === null ? submit("/admin/campaigns", "POST", body) : submit(`/admin/campaigns/${id}`, "PUT", body)), id === null ? "Campaign created." : "Campaign updated.");
};

export const setCampaignActive = (id: number, active: boolean) =>
  run(() => submit(`/admin/campaigns/${id}/active`, "PATCH", { active }), active ? "Campaign resumed." : "Campaign paused.");

export const deleteCampaign = (id: number) => run(() => submit(`/admin/campaigns/${id}`, "DELETE"), "Campaign deleted.");

export const approveDoctor = (id: number) =>
  run(() => submit(`/admin/doctors/${id}/status`, "PATCH", { status: "published" }), "Doctor approved and published.");

export const setDoctorListed = (id: number, listed: boolean) =>
  run(() => submit(`/admin/doctors/${id}/listed`, "PATCH", { listed }), listed ? "Shown in the public list." : "Hidden from the public list.");

export const impersonateUser = (id: number) =>
  run(() => submit(`/admin/users/${id}/impersonate`, "POST"), "Signed in as this user.");

export const stopImpersonating = () => run(() => submit("/admin/impersonate/stop", "POST"), "Back to your account.");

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

export interface OrganizationValues {
  type: string;
  name: string;
  nameBn: string;
  phone: string;
  email: string;
  address: string;
  tradeLicenseNo: string;
  dgdaLicenseNo: string;
  ownerName: string;
  ownerEmail: string;
  ownerPhone: string;
  verified: boolean;
}

export const createOrganization = (values: OrganizationValues) =>
  run(
    () =>
      submit("/admin/organizations", "POST", {
        type: values.type,
        name: values.name,
        name_bn: values.nameBn || null,
        phone: values.phone,
        email: values.email || null,
        address: values.address || null,
        trade_license_no: values.tradeLicenseNo || null,
        dgda_license_no: values.dgdaLicenseNo || null,
        owner_name: values.ownerName,
        owner_email: values.ownerEmail,
        owner_phone: values.ownerPhone,
        verified: values.verified,
      }),
    "Organization created. The owner gets their login by SMS.",
  );

export const setOrganizationStatus = (id: number, status: "active" | "suspended") =>
  run(() => submit(`/admin/organizations/${id}/status`, "PATCH", { status }), status === "active" ? "Organization approved." : "Organization suspended.");

export const reviewOrgInvoice = (id: number, action: "approve" | "reject", note: string) =>
  run(() => submit(`/admin/org-invoices/${id}`, "PATCH", { action, note }), action === "approve" ? "Payment approved. The seats are active." : "Payment rejected.");

export const saveOrgPricing = (tiers: Record<string, { minSeats: number; pricePerSeat: number }[]>) =>
  run(
    () =>
      submit("/admin/org-pricing", "PUT", {
        tiers: Object.fromEntries(Object.entries(tiers).map(([product, rows]) => [product, rows.map((row) => ({ min_seats: row.minSeats, price_per_seat: row.pricePerSeat }))])),
      }),
    "Seat prices saved.",
  );

export const unpublishOrganizationPage = (id: number, reason: string) =>
  run(() => submit(`/admin/organizations/${id}/unpublish`, "PATCH", { reason }), "Page unpublished.");

export const linkOrganizationHospital = (id: number, hospital: string | null) =>
  run(() => submit(`/admin/organizations/${id}/hospital`, "PATCH", { hospital }), hospital ? "Hospital linked." : "Link removed.");
