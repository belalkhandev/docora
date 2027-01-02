import { Head, Link, usePage } from "@inertiajs/react";
import { useTransition } from "react";
import { switchOrganization } from "@/actions/org";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Select } from "@/components/ui/field";
import { routes } from "@/config/site";
import type { OrgPanel } from "@/layouts/org-layout";
import { toastAction } from "@/lib/toast";

interface Props {
  organization: { name: string; type: string; status: "pending" | "active" | "suspended"; verified: boolean; capabilities: string[] };
  role: string;
  stats: { doctors: number; invitations: number; staff: number; seats: number; seatsUsed: number; nextEnd: string | null };
  activity: { id: number; action: string; at: string | null }[];
}

const actionLabels: Record<string, string> = {
  "organization.created": "Organization created",
  "organization.applied": "Application submitted",
  "organization.status": "Status changed by Docora",
  "organization.updated": "Organization details updated",
  "invitation.sent": "Doctor invited",
  "invitation.resent": "Invitation sent again",
  "invitation.cancelled": "Invitation cancelled",
  "invitation.declined": "Invitation declined",
  "doctor.joined": "Doctor joined",
  "doctor.added": "Doctor added",
  "doctor.left": "Doctor left",
  "doctor.removed": "Doctor removed",
  "doctor.preferences": "Doctor changed their settings",
  "staff.added": "Staff member added",
  "staff.role": "Staff access changed",
  "staff.removed": "Staff member removed",
  "medicine.added": "Medicine added",
  "medicine.updated": "Medicine edited",
  "medicine.deleted": "Medicine deleted",
  "catalog.added": "Clinical list item added",
  "catalog.updated": "Clinical list item edited",
  "catalog.deleted": "Clinical list item deleted",
  "appointment.booked": "Appointment taken",
  "appointment.updated": "Appointment edited",
  "appointment.status": "Appointment status changed",
  "chamber.added": "Chamber added for a doctor",
  "chamber.updated": "Chamber of a doctor edited",
  "chamber.deleted": "Chamber of a doctor deleted",
  "medicine.activated": "Medicine switched on",
  "medicine.deactivated": "Medicine switched off",
  "medicines.imported": "Medicines imported",
  "bill.created": "Patient bill made",
  "bill.paid": "Patient payment taken",
  "bill.refunded": "Money refunded to a patient",
  "bill.discounted": "Discount given on a patient bill",
  "bill.cancelled": "Patient bill cancelled",
  "lab.status": "Lab test moved on",
  "lab.report_added": "Lab report uploaded",
  "lab.report_replaced": "Lab report replaced",
  "lab.report_submitted": "Lab results sent for checking",
  "lab.report_returned": "Lab results sent back to the lab",
  "lab.report_released": "Lab report released",
  "lab.report_corrected": "Lab report opened for correction",
  "lab.report_discarded": "Typed lab results thrown away",
  "lab.accessory_saved": "Lab accessory saved",
  "lab.package_saved": "Test package saved",
  "lab.signatory_saved": "Report signature saved",
  "lab.print_settings": "Report printing changed",
  "lab.test_added": "Lab test added",
  "lab.test_updated": "Lab test edited",
  "billing.submitted": "Payment submitted",
  "billing.paid_online": "Payment received online",
  "billing.approved": "Payment approved by Docora",
  "billing.rejected": "Payment rejected by Docora",
  "seat.assigned": "Seat given to a doctor",
  "seat.freed": "Seat freed",
  "page.updated": "Public page edited",
  "page.published": "Public page published",
  "page.unpublished": "Public page hidden",
  "page.moderated": "Public page taken down by Docora",
  "organization.letterhead": "Letterhead updated",
  "doctor.letterhead": "A doctor changed where your letterhead prints",
};

const dateTime = new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", hour: "numeric", minute: "2-digit" });

export default function OrgOverview({ organization, stats, activity }: Props) {
  const panel = usePage<{ panel: OrgPanel | null }>().props.panel;
  const organizations = panel?.organizations ?? [];
  const [isPending, startTransition] = useTransition();

  function change(id: number) {
    startTransition(async () => {
      const result = await toastAction(switchOrganization(id), "Switching…");
      if (result.ok) window.location.assign(routes.org);
    });
  }

  const tiles = [
    { label: "Doctors", value: stats.doctors, href: routes.orgDoctors },
    { label: "Open invitations", value: stats.invitations, href: routes.orgDoctors },
    {
      label: stats.nextEnd ? `Seats used · renew by ${new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short" }).format(new Date(stats.nextEnd))}` : "Seats used",
      value: `${stats.seatsUsed} / ${stats.seats}`,
      href: panel?.organization.permissions.includes("billing.manage") && panel.organization.capabilities.includes("seats") ? routes.orgBilling : null,
    },
    { label: "Staff", value: stats.staff, href: panel?.organization.permissions.includes("staff.manage") ? routes.orgStaff : null },
  ];

  return (
    <>
      <Head title={`${organization.name} · Docora`} />
      <PageHeader
        title={organization.name}
        lead={organization.type}
        actions={
          organizations.length > 1 ? (
            <Select aria-label="Switch organization" value={organizations.find((item) => item.current)?.id ?? ""} disabled={isPending} onChange={(event) => change(Number(event.target.value))}>
              {organizations.map((item) => (
                <option key={item.id} value={item.id}>
                  {item.name}
                </option>
              ))}
            </Select>
          ) : null
        }
      />
      <div className="space-y-4">
        {organization.status === "pending" ? (
          <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Docora is checking your documents. You can look around now; inviting doctors opens once your account is approved.
          </div>
        ) : null}
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {tiles.map((tile) => {
            const body = (
              <>
                <p className="text-sm text-slate-500">{tile.label}</p>
                <p className="mt-1 text-3xl font-semibold tabular-nums text-slate-900">{tile.value}</p>
              </>
            );
            return tile.href ? (
              <Link key={tile.label} href={tile.href} className="rounded-xl border border-slate-200 bg-white p-5 transition-colors hover:border-brand-300">
                {body}
              </Link>
            ) : (
              <div key={tile.label} className="rounded-xl border border-slate-200 bg-white p-5">
                {body}
              </div>
            );
          })}
        </div>
        <Card>
          <CardHeader
            title="Recent activity"
            action={<Badge tone={organization.status === "active" ? "success" : "warning"}>{organization.status === "active" ? "Verified" : organization.status === "pending" ? "Pending review" : "Suspended"}</Badge>}
          />
          <CardBody>
            {activity.length === 0 ? (
              <p className="text-sm text-slate-500">Nothing yet.</p>
            ) : (
              <ul className="divide-y divide-slate-100">
                {activity.map((entry) => (
                  <li key={entry.id} className="flex items-center justify-between gap-4 py-2.5 text-sm">
                    <span className="text-slate-700">{actionLabels[entry.action] ?? entry.action}</span>
                    <span className="shrink-0 text-slate-500">{entry.at ? dateTime.format(new Date(entry.at)) : ""}</span>
                  </li>
                ))}
              </ul>
            )}
          </CardBody>
        </Card>
      </div>
    </>
  );
}
