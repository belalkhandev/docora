import { Badge } from "@/components/ui/badge";
import { Card, CardHeader } from "@/components/ui/card";
import { formatInvoiceTime, formatTaka, methodLabel } from "@/lib/billing";
import type { BillingInvoice } from "@/types/billing";

const tone = { pending: "warning", paid: "success", rejected: "danger" } as const;
const label = { pending: "Waiting for review", paid: "Paid", rejected: "Rejected" } as const;
const head = "px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500";

function itemText(invoice: BillingInvoice) {
  return invoice.items.map((item) => (item.months ? `${item.label} × ${item.months} ${item.months === 1 ? "month" : "months"}` : item.label)).join(", ");
}

export function InvoicesTable({ invoices }: { invoices: BillingInvoice[] }) {
  return (
    <Card className="overflow-hidden">
      <CardHeader title="Invoices" description="Every payment you sent and what our team decided." />
      {invoices.length === 0 ? (
        <p className="px-6 py-10 text-center text-sm text-slate-500">No invoices yet.</p>
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[760px] border-collapse">
            <thead className="bg-slate-50">
              <tr>
                <th className={head}>Invoice</th>
                <th className={head}>Items</th>
                <th className={head}>Payment</th>
                <th className={`${head} text-right`}>Total</th>
                <th className={head}>Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {invoices.map((invoice) => (
                <tr key={invoice.id} className="align-top">
                  <td className="px-5 py-4">
                    <p className="text-sm font-bold text-slate-900">{invoice.number}</p>
                    <p className="text-xs text-slate-500">{formatInvoiceTime(invoice.createdAt)}</p>
                  </td>
                  <td className="px-5 py-4 text-sm text-slate-700">{itemText(invoice)}</td>
                  <td className="px-5 py-4 text-sm text-slate-700">
                    {methodLabel[invoice.method] ?? invoice.method}
                    <p className="font-mono text-xs text-slate-500">{invoice.reference}</p>
                  </td>
                  <td className="px-5 py-4 text-right text-sm font-bold tabular-nums text-slate-900">{formatTaka(invoice.total)}</td>
                  <td className="px-5 py-4">
                    <Badge tone={tone[invoice.status]}>{label[invoice.status]}</Badge>
                    {invoice.note ? <p className="mt-1.5 text-xs text-slate-500">{invoice.note}</p> : null}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </Card>
  );
}
