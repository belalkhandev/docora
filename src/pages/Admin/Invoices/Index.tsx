import { Head } from "@inertiajs/react";
import Link from "next/link";
import { reviewInvoice } from "@/actions/admin";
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
import type { AdminInvoice } from "@/types/admin";

interface Props {
  invoices: unknown;
  filters: { status: string | null };
}

const tone = { pending: "warning", paid: "success", approved: "success", rejected: "danger" } as const;

export default function AdminInvoices({ invoices: raw, filters }: Props) {
  const invoices = camel<Paginated<AdminInvoice>>(raw);

  return (
    <>
      <Head title="Doctor invoices · Admin" />
      <PageHeader title="Doctor invoices" />
      <Card>
        <div className="space-y-3 border-b border-slate-100 p-4 sm:p-5">
          <p className="text-sm text-slate-500">
            Check the transaction, approve the payment, then open the doctor to verify the BMDC details and publish.
          </p>
          <FilterBar
            path="/admin/invoices"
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
          headers={[{ label: "Invoice" }, { label: "Doctor" }, { label: "Items" }, { label: "Total", align: "right" }, { label: "Payment" }, { label: "Status" }, { label: "Review" }]}
          minWidth={960}
          isEmpty={invoices.data.length === 0}
          empty="No invoices."
        >
          {invoices.data.map((invoice) => (
            <tr key={invoice.id} className="align-top">
              <td className={`${cell} whitespace-nowrap`}>
                <p className="font-medium text-slate-900">{invoice.number}</p>
                <p className="text-xs text-slate-500">
                  {formatDateTime(invoice.createdAt)} · {capitalize(invoice.kind)}
                </p>
              </td>
              <td className={cell}>
                <Link href={routes.adminDoctorEdit(invoice.doctorId)} className="font-medium text-brand-700 hover:underline">
                  {invoice.doctorName}
                </Link>
                <p className="text-xs text-slate-500">
                  BMDC {invoice.registrationNumber || "—"} · {invoice.phone} · {capitalize(invoice.doctorStatus ?? "")}
                </p>
              </td>
              <td className={cell}>
                {invoice.items.map((item, index) => (
                  <p key={index}>
                    {item.label}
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
                {invoice.hasAttachment ? (
                  <a href={`/admin/invoices/${invoice.id}/attachment`} target="_blank" rel="noreferrer" className="text-xs font-medium text-brand-700 hover:underline">
                    View receipt
                  </a>
                ) : null}
              </td>
              <td className={cell}>
                <Badge tone={tone[invoice.status]}>{capitalize(invoice.status)}</Badge>
                {invoice.note ? <p className="mt-1 text-xs text-slate-500">{invoice.note}</p> : null}
              </td>
              <td className={cell}>
                {invoice.status === "pending" ? (
                  <ReviewControls onReview={(action, note) => reviewInvoice(invoice.id, action, note)} />
                ) : (
                  <span className="text-xs text-slate-500">{invoice.reviewedAt ? formatDateTime(invoice.reviewedAt) : ""}</span>
                )}
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination
          meta={invoices.meta}
          noun="invoices"
          hrefForPage={(page) => `/admin/invoices${queryString({ status: filters.status, page })}`}
        />
      </Card>
    </>
  );
}
