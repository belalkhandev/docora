import { Head, Link } from "@inertiajs/react";
import { FileText, ListChecks, LoaderCircle, Undo2, Upload } from "lucide-react";
import { useRef, useState } from "react";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Pager } from "@/components/ui/pager";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { labStatusLabel, labStatusTone, moveLabOrder, uploadLabReport, type LabStatus } from "@/lib/lab";
import { toastAction } from "@/lib/toast";
import type { ActionResult, PaginationMeta } from "@/types/api";

interface LabRow {
  id: number;
  name: string;
  status: LabStatus;
  billId: number;
  billNumber: string;
  due: number;
  patientName: string;
  patientPhone: string | null;
  doctorName: string | null;
  createdAt: string;
  readyAt: string | null;
}

interface Props {
  orders: unknown;
  pagination: unknown;
  filters: { search: string | null; status: string | null };
  canPrice: boolean;
  canBill: boolean;
}

const back: Partial<Record<LabStatus, LabStatus>> = { collected: "ordered", delivered: "ready" };

export default function OrgLab({ orders: rawOrders, pagination, filters, canPrice, canBill }: Props) {
  const orders = camel<LabRow[]>(rawOrders);
  const [busy, setBusy] = useState<number | null>(null);
  const picker = useRef<HTMLInputElement>(null);
  const uploadFor = useRef<number | null>(null);

  async function act(id: number, task: Promise<ActionResult>, loading: string) {
    setBusy(id);
    try {
      await toastAction(task, loading);
    } finally {
      setBusy(null);
    }
  }

  function choose(id: number) {
    uploadFor.current = id;
    picker.current?.click();
  }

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
      <input
        ref={picker}
        type="file"
        accept="application/pdf,image/jpeg,image/png,image/webp"
        className="hidden"
        aria-label="Report file"
        onChange={(event) => {
          const file = event.target.files?.[0];
          const id = uploadFor.current;
          event.target.value = "";
          if (file && id !== null) void act(id, uploadLabReport(id, file), "Uploading…");
        }}
      />
      <Card>
        <div className="border-b border-slate-100 p-4">
          <FilterBar
            path={routes.orgLab}
            search={{ value: filters.search, placeholder: "Search by patient, phone, bill or test" }}
            selects={[{ name: "status", value: filters.status, placeholder: "Not delivered yet", options: [...Object.entries(labStatusLabel).map(([value, label]) => ({ value, label })), { value: "all", label: "All tests" }] }]}
          />
        </div>
        <DataTable
          headers={[{ label: "Test" }, { label: "Patient" }, { label: "Doctor" }, { label: "Status" }, { label: "", align: "right" }]}
          minWidth={860}
          isEmpty={orders.length === 0}
          empty={filters.search || filters.status ? "No tests match your filters." : "No tests waiting. Tests come here when they are on a patient bill."}
        >
          {orders.map((order) => {
            const working = busy === order.id;
            const previous = back[order.status];
            return (
              <tr key={order.id}>
                <td className={cell}>
                  <span className="font-medium text-slate-900">{order.name}</span>
                  <span className="block text-xs text-slate-500">
                    {canBill ? (
                      <Link href={routes.orgBill(order.billId)} className="text-brand-700 hover:underline">
                        {order.billNumber}
                      </Link>
                    ) : (
                      order.billNumber
                    )}
                    {" · "}
                    {formatInvoiceTime(order.createdAt)}
                  </span>
                </td>
                <td className={cell}>
                  <span className="font-medium text-slate-900">{order.patientName}</span>
                  <span className="block text-xs text-slate-500">{order.patientPhone ?? "No phone"}</span>
                </td>
                <td className={cell}>{order.doctorName ?? "—"}</td>
                <td className={cell}>
                  <Badge tone={labStatusTone[order.status]}>{labStatusLabel[order.status]}</Badge>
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
                    {order.status === "collected" ? (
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
                        <a href={routes.orgLabReport(order.id)} target="_blank" rel="noreferrer" className={buttonStyles({ variant: "secondary", size: "sm" })}>
                          <FileText className="h-3.5 w-3.5" />
                          Open
                        </a>
                        <Button size="icon" variant="ghost" disabled={working} title="Replace report" aria-label={`Replace the ${order.name} report of ${order.patientName}`} onClick={() => choose(order.id)}>
                          <Upload className="h-4 w-4" />
                        </Button>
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
