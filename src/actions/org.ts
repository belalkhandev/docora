import { failure } from "@/lib/actions";
import { api, submit, submitForm } from "@/lib/api/client";
import type { ActionResult } from "@/types/api";

async function run(task: () => Promise<void>, message: string): Promise<ActionResult> {
  try {
    await task();
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

// Organization panel

export const inviteDoctor = (by: "phone" | "bmdc", value: string) =>
  run(() => submit("/org/doctors/invitations", "POST", { by, value }), "Invitation sent.");

export const resendInvitation = (id: number) => run(() => submit(`/org/doctors/invitations/${id}/resend`, "POST"), "Invitation sent again.");

export const cancelInvitation = (id: number) => run(() => submit(`/org/doctors/invitations/${id}`, "DELETE"), "Invitation cancelled.");

export const removeDoctor = (membershipId: number) => run(() => submit(`/org/doctors/${membershipId}`, "DELETE"), "Doctor removed.");

export interface StaffValues {
  name: string;
  email: string;
  phone: string;
  role: string;
}

export const addStaff = (values: StaffValues) => run(() => submit("/org/staff", "POST", values), "Staff member added.");

export const setStaffRole = (id: number, role: string) => run(() => submit(`/org/staff/${id}`, "PATCH", { role }), "Role updated.");

export const removeStaff = (id: number) => run(() => submit(`/org/staff/${id}`, "DELETE"), "Staff member removed.");

export interface OrgSettingsValues {
  name: string;
  nameBn: string;
  phone: string;
  email: string;
  address: string;
}

export const saveOrgSettings = (values: OrgSettingsValues) =>
  run(
    () => submit("/org/settings", "PUT", { name: values.name, name_bn: values.nameBn, phone: values.phone, email: values.email, address: values.address }),
    "Organization details saved.",
  );

export const switchOrganization = (organizationId: number) =>
  run(() => submit("/org/switch", "POST", { organization_id: organizationId }), "Switched organization.");

// Doctor side

export interface MembershipPreferences {
  showOnOrgPage: boolean;
  catalogEnabled: boolean;
}

export const acceptInvitation = (id: number, preferences: MembershipPreferences) =>
  run(
    () =>
      submit(`/dashboard/organizations/invitations/${id}/accept`, "POST", {
        show_on_org_page: preferences.showOnOrgPage,
        catalog_enabled: preferences.catalogEnabled,
        consent: true,
      }),
    "Invitation accepted.",
  );

export const declineInvitation = (id: number) => run(() => submit(`/dashboard/organizations/invitations/${id}/decline`, "POST"), "Invitation declined.");

export const saveMembershipPreferences = (organizationId: number, preferences: MembershipPreferences) =>
  run(
    () =>
      submit(`/dashboard/organizations/${organizationId}`, "PUT", {
        show_on_org_page: preferences.showOnOrgPage,
        catalog_enabled: preferences.catalogEnabled,
      }),
    "Saved.",
  );

export const leaveOrganization = (organizationId: number) => run(() => submit(`/dashboard/organizations/${organizationId}`, "DELETE"), "You left the organization.");

// Medicines

export interface MedicineValues {
  brand: string;
  generic: string;
  form: string;
  strength: string;
  pack: string;
  price: string;
  company: string;
}

export const saveMedicine = (id: number | null, values: MedicineValues) =>
  run(() => submit(id === null ? "/org/medicines" : `/org/medicines/${id}`, id === null ? "POST" : "PUT", values), id === null ? "Medicine added." : "Medicine saved.");

export const setMedicineActive = (id: number, active: boolean) =>
  run(() => submit(`/org/medicines/${id}/active`, "PATCH", { active }), active ? "Medicine switched on." : "Medicine switched off.");

export async function searchGenerics(q: string): Promise<string[]> {
  try {
    return (await api<{ data: string[] }>("/org/medicines/generics", { query: { q } })).data;
  } catch {
    return [];
  }
}

export interface ImportPreviewRow {
  line: number;
  status: "new" | "update" | "error" | "duplicate";
  errors: string[];
  brand: string;
  generic: string;
  form: string;
  strength: string;
  pack: string;
  price: string;
}

export interface ImportPreview {
  token: string | null;
  counts: { new: number; update: number; error: number; duplicate: number };
  rows: ImportPreviewRow[];
}

export async function previewImport(csv: string): Promise<{ ok: true; preview: ImportPreview } | { ok: false; message: string }> {
  try {
    return { ok: true, preview: (await api<{ data: ImportPreview }>("/org/medicines/import/preview", { method: "POST", body: { csv }, raw: true })).data };
  } catch (error) {
    const result = failure(error);
    return { ok: false, message: Object.values(result.fieldErrors)[0] ?? result.message };
  }
}

export const startImport = (token: string) => run(() => submit("/org/medicines/import", "POST", { token }), "Import started.");

// Seats and billing

export interface SeatOrder {
  kind: "new" | "add" | "extend";
  feature?: "appointments" | "prescriptions";
  seats?: number;
  months?: number;
  coversProfileFee?: boolean;
  subscriptionId?: number;
}

export interface SeatQuoteItem {
  key: string;
  label: string;
  seats: number;
  months: number | null;
  unit: number;
  amount: number;
}

function orderBody(order: SeatOrder) {
  return {
    kind: order.kind,
    feature: order.feature,
    seats: order.seats,
    months: order.months,
    covers_profile_fee: order.coversProfileFee,
    subscription_id: order.subscriptionId,
  };
}

export async function quoteSeats(order: SeatOrder): Promise<{ ok: true; items: SeatQuoteItem[]; total: number } | { ok: false; message: string }> {
  try {
    const query = Object.fromEntries(Object.entries(orderBody(order)).filter(([, value]) => value !== undefined).map(([key, value]) => [key, typeof value === "boolean" ? (value ? 1 : 0) : value]));
    const { data } = await api<{ data: { items: SeatQuoteItem[]; total: number } }>("/org/billing/quote", { query });
    return { ok: true, ...data };
  } catch (error) {
    const result = failure(error);
    return { ok: false, message: Object.values(result.fieldErrors)[0] ?? result.message };
  }
}

export interface SeatPayment {
  method: string;
  reference: string;
  senderPhone: string;
  bankName: string;
  accountName: string;
  accountNo: string;
}

export const submitSeatPayment = (order: SeatOrder, payment: SeatPayment) =>
  run(
    () =>
      submit("/org/billing", "POST", {
        ...orderBody(order),
        method: payment.method,
        transaction_ref: payment.reference,
        sender_phone: payment.senderPhone || null,
        bank_name: payment.bankName,
        account_name: payment.accountName,
        account_no: payment.accountNo,
      }),
    "Payment submitted for review.",
  );

export const assignSeat = (membershipId: number, subscriptionId: number | null) =>
  run(() => submit(`/org/doctors/${membershipId}/seat`, "PATCH", { subscription_id: subscriptionId }), subscriptionId === null ? "Seat freed." : "Seat assigned.");

// Public page

export const savePage = (values: Record<string, unknown>) => run(() => submit("/org/page", "PUT", values), "Page saved.");

export const publishPage = (publish: boolean) =>
  run(() => submit("/org/page/publish", "PATCH", { publish }), publish ? "Your page is live." : "Your page is hidden from the public.");

export function uploadPageImage(kind: "cover" | "logo" | "gallery", file: File) {
  const body = new FormData();
  body.append("image", file);

  return run(() => submitForm(`/org/page/images/${kind}`, "POST", body), "Photo saved.");
}

export const removeGalleryPhoto = (index: number) => run(() => submit(`/org/page/gallery/${index}`, "DELETE"), "Photo removed.");

// Letterhead

export interface LetterheadValues {
  enabled: boolean;
  name: string;
  subtitle: string;
  address: string;
  phone: string;
  email: string;
  show_logo: boolean;
}

export const saveLetterhead = (values: LetterheadValues) => run(() => submit("/org/settings/letterhead", "PUT", values), "Letterhead saved.");

export const saveLetterheadChambers = (organizationId: number, chamberIds: number[]) =>
  run(() => submit(`/dashboard/organizations/${organizationId}/letterhead`, "PUT", { chamber_ids: chamberIds }), "Saved.");
