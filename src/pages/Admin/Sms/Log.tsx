import { Head } from "@inertiajs/react";
import { SmsTabs } from "@/components/admin/sms-tabs";
import { cell, DataTable } from "@/components/admin/data-table";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Card } from "@/components/ui/card";
import { camel } from "@/lib/api/client";
import { formatAmount, formatDateTime } from "@/lib/admin";
import type { Paginated } from "@/types/api";
import type { SmsLogRow } from "@/types/admin";

export default function AdminSmsLog({ logs: raw }: { logs: unknown }) {
  const logs = camel<Paginated<SmsLogRow>>(raw);

  return (
    <>
      <Head title="SMS log · Admin" />
      <PageHeader title="SMS" />
      <SmsTabs />
      <Card>
        <DataTable
          headers={[{ label: "Time" }, { label: "Account" }, { label: "To" }, { label: "Kind" }, { label: "Message" }, { label: "Parts", align: "right" }, { label: "Cost", align: "right" }, { label: "Status" }]}
          minWidth={960}
          isEmpty={logs.data.length === 0}
          empty="No messages yet."
        >
          {logs.data.map((log) => (
            <tr key={log.id} className="align-top">
              <td className={`${cell} whitespace-nowrap`}>{formatDateTime(log.createdAt)}</td>
              <td className={cell}>{log.doctor}</td>
              <td className={cell}>{log.recipient}</td>
              <td className={cell}>{log.kind}</td>
              <td className={cell}>{log.body}</td>
              <td className={`${cell} text-right tabular-nums`}>{log.segments}</td>
              <td className={`${cell} text-right tabular-nums`}>
                {formatAmount(log.cost)}
                {log.refunded ? <p className="text-xs text-slate-500">refunded</p> : null}
              </td>
              <td className={cell}>
                <span className={log.status === "failed" || log.status === "blocked" ? "text-rose-700" : undefined}>{log.status}</span>
                {log.error ? <p className="text-xs text-rose-600">{log.error}</p> : null}
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination meta={logs.meta} noun="messages" hrefForPage={(page) => `/admin/sms?page=${page}`} />
      </Card>
    </>
  );
}
