import { Head, Link, router } from "@inertiajs/react";
import { Banknote, Plus } from "lucide-react";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { PageHeader } from "@/components/layout/page-header";
import { PathologyBillList } from "@/components/org/pathology-bill-list";
import { Badge } from "@/components/ui/badge";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Pager } from "@/components/ui/pager";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { billStateLabel, billStateTone, type BillRow } from "@/lib/bills";
import type { PaginationMeta } from "@/types/api";

interface Props {
  bills: unknown;
  pagination: unknown;
  filters: { search: string | null; state: string | null };
  pathology?: boolean;
}

export default function OrgBills({ bills: rawBills, pagination, filters, pathology = false }: Props) {
  const bills = camel<BillRow[]>(rawBills);
  const empty = filters.search || filters.state ? "No bills match your filters." : "No bills yet. Make one here, or from an appointment.";

  return (
    <>
      <Head title="Patient bills · Docora" />
      <PageHeader
        title="Patient bills"
        actions={
          <div className="flex items-center gap-2">
            <Link href={routes.orgDayClosing} className={buttonStyles({ variant: "secondary" })}>
              <Banknote className="h-4 w-4" />
              Day closing
            </Link>
            <Link href={routes.orgBillNew} className={buttonStyles()}>
              <Plus className="h-4 w-4" />
              New bill
            </Link>
          </div>
        }
      />
      <Card>
        <div className="border-b border-slate-100 p-4">
          <FilterBar
            path={routes.orgBills}
            search={{ value: filters.search, placeholder: "Search by patient, phone or bill number" }}
            selects={[{ name: "state", value: filters.state, placeholder: "All bills", options: Object.entries(billStateLabel).map(([value, label]) => ({ value, label })) }]}
          />
        </div>
        {pathology ? (
          <PathologyBillList bills={bills} empty={empty} />
        ) : (
          <DataTable
            headers={[{ label: "Bill" }, { label: "Patient" }, { label: "Doctor" }, { label: "Total", align: "right" }, { label: "Due", align: "right" }, { label: "Status" }]}
            minWidth={760}
            isEmpty={bills.length === 0}
            empty={empty}
          >
            {bills.map((bill) => (
              <tr key={bill.id} className="cursor-pointer hover:bg-slate-50" onClick={() => router.visit(routes.orgBill(bill.id))}>
                <td className={cell}>
                  <Link href={routes.orgBill(bill.id)} onClick={(event) => event.stopPropagation()} className="font-medium text-brand-700 hover:underline">
                    {bill.number}
                  </Link>
                  {bill.isTemporary ? <span className="block text-xs font-medium text-amber-700">Temporary number</span> : null}
                  {bill.temporaryNumber ? <span className="block text-xs text-slate-500">Receipt {bill.temporaryNumber}</span> : null}
                  <span className="block text-xs text-slate-500">{formatInvoiceTime(bill.createdAt)}</span>
                </td>
                <td className={cell}>
                  <span className="font-medium text-slate-900">{bill.patientName}</span>
                  <span className="block text-xs text-slate-500">{bill.patientPhone ?? ""}</span>
                </td>
                <td className={cell}>{bill.doctorName ?? "—"}</td>
                <td className={`${cell} text-right tabular-nums text-slate-900`}>{formatTaka(bill.total)}</td>
                <td className={`${cell} text-right tabular-nums ${bill.due > 0 ? "font-semibold text-amber-700" : ""}`}>{formatTaka(bill.due)}</td>
                <td className={cell}>
                  <Badge tone={billStateTone[bill.state]}>{billStateLabel[bill.state]}</Badge>
                </td>
              </tr>
            ))}
          </DataTable>
        )}
        <Pager meta={camel<PaginationMeta>(pagination)} noun="bills" className="border-t border-slate-100 px-5 py-3.5" hrefForPage={(page) => `${routes.orgBills}${queryString({ ...filters, page })}`} />
      </Card>
    </>
  );
}
