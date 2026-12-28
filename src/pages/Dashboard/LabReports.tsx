import { Head, router } from "@inertiajs/react";
import { FileText } from "lucide-react";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Pager } from "@/components/ui/pager";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime } from "@/lib/billing";
import type { PaginationMeta } from "@/types/api";

interface Report {
  id: number;
  name: string;
  patientName: string;
  patientPhone: string | null;
  organization: string;
  readyAt: string;
  seen: boolean;
}

export default function LabReports({ reports: rawReports, pagination, filters }: { reports: unknown; pagination: unknown; filters: { search: string | null } }) {
  const reports = camel<Report[]>(rawReports);

  return (
    <>
      <Head title="Lab reports · Docora" />
      <PageHeader title="Lab reports" />
      <Card>
        <div className="border-b border-slate-100 p-4">
          <FilterBar path={routes.dashboardLabReports} search={{ value: filters.search, placeholder: "Search by patient, phone or test" }} />
        </div>
        <DataTable headers={[{ label: "Test" }, { label: "Patient" }, { label: "Organization" }, { label: "Ready" }, { label: "", align: "right" }]} minWidth={720} isEmpty={reports.length === 0} empty={filters.search ? "No reports match your search." : "No reports yet. They appear here when an organization uploads one for your patient."}>
          {reports.map((report) => (
            <tr key={report.id}>
              <td className={cell}>
                <span className="flex items-center gap-2 font-medium text-slate-900">
                  {report.name}
                  {report.seen ? null : <Badge tone="brand">New</Badge>}
                </span>
              </td>
              <td className={cell}>
                <span className="font-medium text-slate-900">{report.patientName}</span>
                <span className="block text-xs text-slate-500">{report.patientPhone ?? ""}</span>
              </td>
              <td className={cell}>{report.organization}</td>
              <td className={cell}>{formatInvoiceTime(report.readyAt)}</td>
              <td className={`${cell} text-right`}>
                <a
                  href={`${routes.dashboardLabReports}/${report.id}`}
                  target="_blank"
                  rel="noreferrer"
                  className={buttonStyles({ variant: "secondary", size: "sm" })}
                  onClick={() => {
                    if (!report.seen) window.addEventListener("focus", () => router.reload(), { once: true });
                  }}
                >
                  <FileText className="h-3.5 w-3.5" />
                  Open
                </a>
              </td>
            </tr>
          ))}
        </DataTable>
        <Pager meta={camel<PaginationMeta>(pagination)} noun="reports" className="border-t border-slate-100 px-5 py-3.5" hrefForPage={(page) => `${routes.dashboardLabReports}${queryString({ ...filters, page })}`} />
      </Card>
    </>
  );
}
