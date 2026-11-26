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
