import { Head } from "@inertiajs/react";
import { reviewOrgInvoice } from "@/actions/admin";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { ReviewControls } from "@/components/admin/review-controls";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { formatDateTime, methodLabel, queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { formatTaka } from "@/lib/billing";
import { capitalize } from "@/lib/utils";
import type { Paginated } from "@/types/api";

interface OrgInvoiceRow {
  id: number;
  number: string;
  kind: "new" | "add" | "extend";
  createdAt: string;
  organizationId: number;
  organizationName: string | null;
  organizationType: string | null;
  phone: string | null;
  items: { label: string; seats: number; months: number | null; unit: number; amount: number }[];
  total: number;
  method: string;
  transactionRef: string;
  senderPhone: string | null;
  bankName: string | null;
  accountName: string | null;
  accountNo: string | null;
  status: "pending" | "paid" | "rejected";
  note: string | null;
  reviewedAt: string | null;
}

interface Props {
  invoices: unknown;
  filters: { status: string | null };
}

const tone = { pending: "warning", paid: "success", rejected: "danger" } as const;
const kindLabel = { new: "New seats", add: "Added seats", extend: "Extension" } as const;

export default function AdminOrgInvoices({ invoices: raw, filters }: Props) {
  const invoices = camel<Paginated<OrgInvoiceRow>>(raw);

  return (
    <>
      <Head title="Organization invoices · Admin" />
      <PageHeader title="Organization invoices" />
      <Card>
        <div className="space-y-3 border-b border-slate-100 p-4 sm:p-5">
          <p className="text-sm text-slate-500">Check the transaction, then approve. Approval creates, grows or extends the organization&apos;s seats straight away.</p>
          <FilterBar
            path={routes.adminOrgInvoices}
            selects={[
              {
                name: "status",
                value: filters.status,
                placeholder: "All invoices",
                options: [
                  { value: "pending", label: "Pending" },
                  { value: "paid", label: "Paid" },
                  { value: "rejected", label: "Rejected" },
                ],
              },
            ]}
          />
        </div>
        <DataTable
          headers={[{ label: "Invoice" }, { label: "Organization" }, { label: "Items" }, { label: "Total", align: "right" }, { label: "Payment" }, { label: "Status" }, { label: "Review" }]}
          minWidth={960}
          isEmpty={invoices.data.length === 0}
          empty="No invoices."
        >
          {invoices.data.map((invoice) => (
            <tr key={invoice.id} className="align-top">
              <td className={`${cell} whitespace-nowrap`}>
                <p className="font-medium text-slate-900">{invoice.number}</p>
                <p className="text-xs text-slate-500">
                  {formatDateTime(invoice.createdAt)} · {kindLabel[invoice.kind]}
                </p>
              </td>
              <td className={cell}>
                <p className="font-medium text-slate-900">{invoice.organizationName}</p>
                <p className="text-xs text-slate-500">
                  {invoice.organizationType} · {invoice.phone}
                </p>
              </td>
              <td className={cell}>
                {invoice.items.map((item, index) => (
                  <p key={index}>
                    {item.label}: {item.seats} × {formatTaka(item.unit)}
                    {item.months ? ` × ${item.months} mo` : ""}
                  </p>
                ))}
              </td>
              <td className={`${cell} text-right font-semibold tabular-nums text-slate-900`}>{formatTaka(invoice.total)}</td>
              <td className={cell}>
                {methodLabel[invoice.method] ?? invoice.method}
                <p className="font-mono text-xs text-slate-500">{invoice.transactionRef}</p>
                {invoice.senderPhone ? <p className="text-xs text-slate-500">From {invoice.senderPhone}</p> : null}
                {invoice.bankName ? (
                  <p className="text-xs text-slate-500">
                    {invoice.bankName} · {invoice.accountName} · {invoice.accountNo}
                  </p>
                ) : null}
              </td>
              <td className={cell}>
                <Badge tone={tone[invoice.status]}>{capitalize(invoice.status)}</Badge>
                {invoice.note ? <p className="mt-1 text-xs text-slate-500">{invoice.note}</p> : null}
              </td>
              <td className={cell}>
                {invoice.status === "pending" ? (
                  <ReviewControls onReview={(action, note) => reviewOrgInvoice(invoice.id, action, note)} />
                ) : (
                  <span className="text-xs text-slate-500">{invoice.reviewedAt ? formatDateTime(invoice.reviewedAt) : ""}</span>
                )}
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination meta={invoices.meta} noun="invoices" hrefForPage={(page) => `${routes.adminOrgInvoices}${queryString({ status: filters.status, page })}`} />
      </Card>
    </>
  );
}
