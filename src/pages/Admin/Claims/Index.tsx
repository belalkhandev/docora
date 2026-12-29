import { Head } from "@inertiajs/react";
import Link from "next/link";
import { useTransition } from "react";
import { reviewClaim, setClaimsEnabled } from "@/actions/admin";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { ReviewControls } from "@/components/admin/review-controls";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Card, CardBody } from "@/components/ui/card";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { formatDateTime, queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";
import type { AdminClaim } from "@/types/admin";
import type { Paginated } from "@/types/api";

interface Props {
  requests: unknown;
  filters: { status: string | null; kind: string | null };
  enabled: boolean;
}

const tone = { pending: "warning", approved: "success", rejected: "danger" } as const;

const kinds = {
  claim: { label: "Claim", approve: "Approve" },
  correction: { label: "Correction", approve: "Mark as done" },
  removal: { label: "Removal", approve: "Remove profile" },
} as const;

export default function AdminClaims({ requests: raw, filters, enabled }: Props) {
  const requests = camel<Paginated<AdminClaim>>(raw);
  const [saving, startSaving] = useTransition();

  return (
    <>
      <Head title="Profile claims · Admin" />
      <PageHeader title="Profile claims" />
      <Card className="mb-5">
        <CardBody className="flex items-start justify-between gap-4">
          <div>
            <p className="text-sm font-semibold text-slate-900">Let doctors claim an imported profile</p>
            <p className="mt-0.5 text-sm text-slate-500">
              {enabled
                ? "Every imported profile shows a claim link. Doctors prove who they are and you decide here."
                : "The claim link and page are hidden. Requests that already came in can still be reviewed."}
            </p>
          </div>
          <Switch
            checked={enabled}
            disabled={saving}
            label="Let doctors claim an imported profile"
            onChange={(next) => startSaving(async () => void (await toastAction(setClaimsEnabled(next), "Saving…")))}
          />
        </CardBody>
      </Card>
      <Card>
        <div className="space-y-3 border-b border-slate-100 p-4 sm:p-5">
          <p className="text-sm text-slate-500">
            Check the BMDC number and the certificate before you approve a claim. The doctor then gets an SMS to set a password. For a correction, change the profile first.
          </p>
          <FilterBar
            path={routes.adminClaims}
            selects={[
              {
                name: "kind",
                value: filters.kind,
                placeholder: "All requests",
                options: Object.entries(kinds).map(([value, kind]) => ({ value, label: kind.label })),
              },
              {
                name: "status",
                value: filters.status,
                placeholder: "All statuses",
                options: Object.keys(tone).map((value) => ({ value, label: capitalize(value) })),
              },
            ]}
          />
        </div>
        <DataTable
          headers={[{ label: "Request" }, { label: "Profile" }, { label: "From" }, { label: "Details" }, { label: "Status" }, { label: "Review" }]}
          minWidth={960}
          isEmpty={requests.data.length === 0}
          empty="No requests."
        >
          {requests.data.map((request) => (
            <tr key={request.id} className="align-top">
              <td className={`${cell} whitespace-nowrap`}>
                <p className="font-medium text-slate-900">{kinds[request.kind].label}</p>
                <p className="text-xs text-slate-500">{formatDateTime(request.createdAt)}</p>
              </td>
              <td className={cell}>
                {request.doctorId ? (
                  <Link href={routes.adminDoctorEdit(request.doctorId)} className="font-medium text-brand-700 hover:underline">
                    {request.doctorName}
                  </Link>
                ) : (
                  <span className="font-medium text-slate-900">{request.doctorName}</span>
                )}
                <p className="text-xs text-slate-500">{request.doctorId ? `BMDC ${request.doctorRegistrationNumber || "not known"}` : "Profile removed"}</p>
              </td>
              <td className={cell}>
                <p className="text-slate-900">{request.name}</p>
                <p className="text-xs text-slate-500">{request.phone}</p>
                {request.email ? <p className="text-xs text-slate-500">{request.email}</p> : null}
              </td>
              <td className={cell}>
                {request.registrationNumber ? <p>BMDC {request.registrationNumber}</p> : null}
                {request.hasCertificate ? (
                  <a href={`${routes.adminClaims}/${request.id}/certificate`} target="_blank" rel="noreferrer" className="text-xs font-medium text-brand-700 hover:underline">
                    View certificate
                  </a>
                ) : null}
                {request.message ? <p className="max-w-xs whitespace-pre-line break-words">{request.message}</p> : null}
              </td>
              <td className={cell}>
                <Badge tone={tone[request.status]}>{capitalize(request.status)}</Badge>
                {request.note ? <p className="mt-1 text-xs text-slate-500">{request.note}</p> : null}
              </td>
              <td className={cell}>
                {request.status === "pending" ? (
                  <ReviewControls
                    approveLabel={kinds[request.kind].approve}
                    confirmApproval={
                      request.kind === "removal"
                        ? { title: "Remove this profile?", description: `The profile and photo of ${request.doctorName} will be deleted. This cannot be undone.` }
                        : undefined
                    }
                    onReview={(action, note) => reviewClaim(request.id, action, note)}
                  />
                ) : (
                  <span className="text-xs text-slate-500">{request.reviewedAt ? formatDateTime(request.reviewedAt) : ""}</span>
                )}
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination meta={requests.meta} noun="requests" hrefForPage={(page) => `${routes.adminClaims}${queryString({ ...filters, page })}`} />
      </Card>
    </>
  );
}
