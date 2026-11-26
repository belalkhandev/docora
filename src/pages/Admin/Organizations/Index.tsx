import { Head } from "@inertiajs/react";
import Link from "next/link";
import { ExternalLink, Link2, LogIn, Plus } from "lucide-react";
import { useTransition } from "react";
import { impersonateUser, linkOrganizationHospital, setOrganizationStatus, unpublishOrganizationPage } from "@/actions/admin";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";
import type { Paginated } from "@/types/api";
import type { AdminOrganizationRow, OrganizationStatus } from "@/types/admin";

interface Props {
  organizations: unknown;
  filters: { search: string | null; status: string | null; type: string | null };
  types: { value: string; label: string }[];
}

const statuses = [
  { value: "pending", label: "Pending" },
  { value: "active", label: "Active" },
  { value: "suspended", label: "Suspended" },
];

const tone: Record<OrganizationStatus, "warning" | "success" | "danger"> = { pending: "warning", active: "success", suspended: "danger" };

export default function AdminOrganizations({ organizations: raw, filters, types }: Props) {
  const organizations = camel<Paginated<AdminOrganizationRow>>(raw);
  const [isPending, startTransition] = useTransition();

  function setStatus(organization: AdminOrganizationRow, status: "active" | "suspended") {
    if (status === "suspended" && !window.confirm(`Suspend ${organization.name}? Its staff lose access to the panel.`)) return;
    startTransition(async () => {
      await toastAction(setOrganizationStatus(organization.id, status), "Saving…");
    });
  }

  function unpublish(organization: AdminOrganizationRow) {
    const reason = window.prompt(`Why are you taking down the page of ${organization.name}? The owner gets this by SMS.`);
    if (!reason?.trim()) return;
    startTransition(async () => {
      await toastAction(unpublishOrganizationPage(organization.id, reason.trim()), "Unpublishing…");
    });
  }

  function linkHospital(organization: AdminOrganizationRow) {
    const slug = window.prompt("Public hospital page to link (its slug, e.g. square-hospital). Leave empty to remove the link.", organization.hospital ?? "");
    if (slug === null) return;
    startTransition(async () => {
      await toastAction(linkOrganizationHospital(organization.id, slug.trim() || null), "Saving…");
    });
  }

  function signInAs(userId: number) {
    startTransition(async () => {
      const result = await toastAction(impersonateUser(userId), "Signing in as the owner…");
      if (result.ok) window.location.assign(routes.org);
    });
  }

  return (
    <>
      <Head title="Organizations · Admin" />
      <PageHeader
        title="Organizations"
        actions={
          <Link href={`${routes.adminOrganizations}/new`} className={buttonStyles({ size: "sm" })}>
            <Plus className="h-4 w-4" />
            Add organization
          </Link>
        }
      />
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar
            path={routes.adminOrganizations}
            search={{ value: filters.search, placeholder: "Name or phone" }}
            selects={[
              { name: "status", value: filters.status, placeholder: "All statuses", options: statuses },
              { name: "type", value: filters.type, placeholder: "All types", options: types },
            ]}
          />
        </div>
        <DataTable
          headers={[{ label: "Organization" }, { label: "Type" }, { label: "Owner" }, { label: "Status" }, { label: "Page" }, { label: "", align: "right" }]}
          isEmpty={organizations.data.length === 0}
          empty="No organizations yet."
        >
          {organizations.data.map((organization) => (
            <tr key={organization.id}>
              <td className={`${cell} font-medium text-slate-900`}>
                {organization.name}
                <div className="text-xs font-normal text-slate-500">{organization.phone}</div>
              </td>
              <td className={cell}>{organization.typeLabel}</td>
              <td className={cell}>
                {organization.owner ? (
                  <>
                    {organization.owner.name}
                    <div className="text-xs text-slate-500">{organization.owner.email}</div>
                  </>
                ) : (
                  <span className="text-slate-400">No owner</span>
                )}
              </td>
              <td className={cell}>
                <Badge tone={tone[organization.status]}>{capitalize(organization.status)}</Badge>
              </td>
              <td className={cell}>
                {organization.pagePublished ? (
                  <div className="flex items-center gap-1">
                    <a href={`/organizations/${organization.slug}`} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-brand-700 hover:underline">
                      Live <ExternalLink className="h-3.5 w-3.5" />
                    </a>
                    <Button size="sm" variant="ghost" disabled={isPending} onClick={() => unpublish(organization)}>
                      Unpublish
                    </Button>
                  </div>
                ) : (
                  <span className="text-slate-400">Draft</span>
                )}
                {organization.hospital ? <div className="text-xs text-slate-500">Linked to {organization.hospital}</div> : null}
              </td>
              <td className={cell}>
                <div className="flex justify-end gap-1">
                  <Button size="icon" variant="ghost" aria-label={`Link ${organization.name} to a hospital page`} disabled={isPending} onClick={() => linkHospital(organization)}>
                    <Link2 className="h-4 w-4" />
                  </Button>
                  {organization.status !== "active" ? (
                    <Button size="sm" disabled={isPending} onClick={() => setStatus(organization, "active")}>
                      {organization.status === "pending" ? "Approve" : "Reactivate"}
                    </Button>
                  ) : (
                    <Button size="sm" variant="danger" disabled={isPending} onClick={() => setStatus(organization, "suspended")}>
                      Suspend
                    </Button>
                  )}
                  {organization.owner && organization.status !== "suspended" ? (
                    <Button size="icon" variant="ghost" aria-label={`Sign in as ${organization.owner.name}`} disabled={isPending} onClick={() => signInAs(organization.owner!.id)}>
                      <LogIn className="h-4 w-4" />
                    </Button>
                  ) : null}
                </div>
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination
          meta={organizations.meta}
          noun="organizations"
          hrefForPage={(page) => `${routes.adminOrganizations}${queryString({ search: filters.search, status: filters.status, type: filters.type, page })}`}
        />
      </Card>
    </>
  );
}
