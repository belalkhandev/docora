import { Head } from "@inertiajs/react";
import { cell, DataTable } from "@/components/admin/data-table";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Card } from "@/components/ui/card";
import { camel } from "@/lib/api/client";
import { formatDateTime } from "@/lib/admin";
import type { Paginated } from "@/types/api";
import type { SmsLogRow } from "@/types/admin";

export default function AdminSmsLog({ logs: raw }: { logs: unknown }) {
  const logs = camel<Paginated<SmsLogRow>>(raw);

  return (
    <>
      <Head title="SMS log · Admin" />
      <PageHeader title="SMS log" />
      <Card>
        <DataTable
          headers={[{ label: "Time" }, { label: "To" }, { label: "Kind" }, { label: "Message" }, { label: "Status" }]}
          minWidth={720}
          isEmpty={logs.data.length === 0}
          empty="No messages yet."
        >
          {logs.data.map((log) => (
            <tr key={log.id} className="align-top">
              <td className={`${cell} whitespace-nowrap`}>{formatDateTime(log.createdAt)}</td>
              <td className={cell}>{log.recipient}</td>
              <td className={cell}>{log.kind}</td>
              <td className={cell}>{log.body}</td>
              <td className={cell}>
                <span className={log.status === "failed" ? "text-rose-700" : undefined}>{log.status}</span>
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
