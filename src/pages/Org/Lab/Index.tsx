import { Head, Link } from "@inertiajs/react";
import { FileText, ListChecks, LoaderCircle, Pencil, Undo2, Upload } from "lucide-react";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { PageHeader } from "@/components/layout/page-header";
import { useLabActions } from "@/components/org/report-upload";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Pager } from "@/components/ui/pager";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { labReportHref, labStage, labStatusLabel, labStatusTone, moveLabOrder, type LabRow, type LabStatus, type Option } from "@/lib/lab";
import { cn } from "@/lib/utils";
import type { PaginationMeta } from "@/types/api";

interface Props {
  orders: unknown;
  pagination: unknown;
  filters: { search: string | null; status: string | null; department?: string | null };
  pathology?: { counts: Record<string, number>; departments: Option[] } | null;
  canPrice: boolean;
  canBill: boolean;
}

const steps = [
  { status: "ordered", label: "Samples to take" },
  { status: "collected", label: "Results to enter" },
  { status: "submitted", label: "Waiting for check" },
  { status: "ready", label: "Ready to deliver" },
];

const back: Partial<Record<LabStatus, LabStatus>> = { collected: "ordered", delivered: "ready" };

export default function OrgLab({ orders: rawOrders, pagination, filters, pathology = null, canPrice, canBill }: Props) {
  const orders = camel<LabRow[]>(rawOrders);
  const { busy, act, choose, fileInput } = useLabActions();

  return (
    <>
      <Head title="Lab · Docora" />
      <PageHeader
        title="Lab"
        actions={
          canPrice ? (
            <Link href={routes.orgLabTests} className={buttonStyles({ variant: "secondary" })}>
              <ListChecks className="h-4 w-4" />
              Tests and prices
            </Link>
          ) : null
        }
      />
      {fileInput}
      {pathology ? (
        <nav aria-label="Work to do" className="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
          {steps.map((step) => {
            const isOn = filters.status === step.status;
            return (
              <Link
                key={step.status}
                href={`${routes.orgLab}${queryString({ ...filters, status: isOn ? null : step.status })}`}
                aria-current={isOn ? "true" : undefined}
                className={cn("rounded-2xl p-4 ring-1 transition-colors", isOn ? "bg-brand-50 ring-brand-500" : "bg-white ring-slate-200/70 hover:ring-brand-300")}
              >
                <span className="block text-2xl font-semibold tabular-nums text-slate-900">{pathology.counts[step.status] ?? 0}</span>
                <span className="mt-0.5 block text-sm text-slate-600">{step.label}</span>
              </Link>
            );
          })}
        </nav>
      ) : null}
      <Card>
        <div className="border-b border-slate-100 p-4">
          <FilterBar
            path={routes.orgLab}
            search={{ value: filters.search, placeholder: "Search by patient, phone, bill or test" }}
            selects={[
              {
                name: "status",
                value: filters.status,
                placeholder: "Not delivered yet",
                options: [...Object.entries(labStatusLabel).map(([value, label]) => ({ value, label })), ...(pathology ? [{ value: "submitted", label: "Waiting for check" }] : []), { value: "all", label: "All tests" }],
              },
              ...(pathology ? [{ name: "department", value: filters.department ?? null, placeholder: "All departments", options: pathology.departments }] : []),
            ]}
          />
        </div>
        <DataTable
          headers={[{ label: "Test" }, { label: "Patient" }, { label: "Doctor" }, { label: "Status" }, { label: "", align: "right" }]}
          minWidth={860}
          isEmpty={orders.length === 0}
          empty={filters.search || filters.status || filters.department ? "No tests match your filters." : "No tests waiting. Tests come here when they are on a patient bill."}
        >
          {orders.map((order) => {
            const working = busy === order.id;
            const isTyped = Boolean(pathology && order.isTyped);
            const previous = order.status === "collected" && order.reportStatus ? undefined : back[order.status];
            const stage = labStage(order);
            return (
              <tr key={order.id}>
                <td className={cell}>
                  <span className="font-medium text-slate-900">{order.name}</span>
                  <span className="block text-xs text-slate-500">
                    {pathology ? (
                      <Link href={routes.orgLabBill(order.billId)} className="text-brand-700 hover:underline">
                        {order.billNumber}
                      </Link>
                    ) : canBill ? (
                      <Link href={routes.orgBill(order.billId)} className="text-brand-700 hover:underline">
                        {order.billNumber}
                      </Link>
                    ) : (
                      order.billNumber
                    )}
                    {" · "}
                    {formatInvoiceTime(order.createdAt)}
                    {pathology && order.department ? ` · ${order.department}` : ""}
                  </span>
                </td>
                <td className={cell}>
                  <span className="font-medium text-slate-900">{order.patientName}</span>
                  <span className="block text-xs text-slate-500">{order.patientPhone ?? "No phone"}</span>
                </td>
                <td className={cell}>{order.doctorName ?? "—"}</td>
                <td className={cell}>
                  {pathology ? <Badge tone={stage.tone}>{stage.label}</Badge> : <Badge tone={labStatusTone[order.status]}>{labStatusLabel[order.status]}</Badge>}
                  {order.due > 0 ? <span className="mt-1 block text-xs font-medium text-amber-700">Bill due {formatTaka(order.due)}</span> : null}
                </td>
                <td className={cell}>
                  <div className="flex items-center justify-end gap-1">
                    {working ? <LoaderCircle className="mr-1 h-4 w-4 animate-spin text-slate-400" /> : null}
                    {order.status === "ordered" ? (
                      <Button size="sm" disabled={working} onClick={() => act(order.id, moveLabOrder(order.id, "collected"), "Saving…")}>
                        Sample taken
                      </Button>
                    ) : null}
                    {isTyped && order.status === "collected" ? (
                      <>
                        <Link href={routes.orgLabResults(order.id)} className={buttonStyles({ size: "sm" })}>
                          <Pencil className="h-3.5 w-3.5" />
                          {order.reportStatus === "submitted" ? "Check results" : order.reportStatus === "draft" ? "Continue" : "Enter results"}
                        </Link>
                        {order.reportStatus ? null : (
                          <Button size="icon" variant="ghost" disabled={working} title="Upload a file instead" aria-label={`Upload the ${order.name} report of ${order.patientName} as a file`} onClick={() => choose(order.id)}>
                            <Upload className="h-4 w-4" />
                          </Button>
                        )}
                      </>
                    ) : null}
                    {!isTyped && order.status === "collected" ? (
                      <Button size="sm" disabled={working} onClick={() => choose(order.id)}>
                        <Upload className="h-3.5 w-3.5" />
                        Upload report
                      </Button>
                    ) : null}
                    {order.status === "ready" ? (
                      <Button size="sm" disabled={working} onClick={() => act(order.id, moveLabOrder(order.id, "delivered"), "Saving…")}>
                        Mark delivered
                      </Button>
                    ) : null}
                    {order.status === "ready" || order.status === "delivered" ? (
                      <>
                        <a href={labReportHref(order)} target="_blank" rel="noreferrer" className={buttonStyles({ variant: "secondary", size: "sm" })}>
                          <FileText className="h-3.5 w-3.5" />
                          Open
                        </a>
                        {order.isTyped ? null : (
                          <Button size="icon" variant="ghost" disabled={working} title="Replace report" aria-label={`Replace the ${order.name} report of ${order.patientName}`} onClick={() => choose(order.id)}>
                            <Upload className="h-4 w-4" />
                          </Button>
                        )}
                      </>
                    ) : null}
                    {previous ? (
                      <Button size="icon" variant="ghost" disabled={working} title={`Back to ${labStatusLabel[previous].toLowerCase()}`} aria-label={`Put ${order.name} of ${order.patientName} back to ${labStatusLabel[previous].toLowerCase()}`} onClick={() => act(order.id, moveLabOrder(order.id, previous), "Saving…")}>
                        <Undo2 className="h-4 w-4" />
                      </Button>
                    ) : null}
                  </div>
                </td>
              </tr>
            );
          })}
        </DataTable>
        <Pager meta={camel<PaginationMeta>(pagination)} noun="tests" className="border-t border-slate-100 px-5 py-3.5" hrefForPage={(page) => `${routes.orgLab}${queryString({ ...filters, page })}`} />
      </Card>
    </>
  );
}
