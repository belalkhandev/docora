import { Link, router } from "@inertiajs/react";
import { Printer } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { buttonStyles } from "@/components/ui/button";
import { td, th } from "@/components/org/pathology-ui";
import { routes } from "@/config/site";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { billStateLabel, billStateTone, type BillRow } from "@/lib/bills";

const chip = "rounded-md bg-brand-50 px-2 py-1 font-mono text-xs font-semibold text-brand-700";
const dueTone = (due: number) => (due > 0 ? "font-semibold text-rose-600!" : "text-slate-500!");

export function PathologyBillList({ bills, empty }: { bills: BillRow[]; empty: string }) {
  if (bills.length === 0) return <p className="px-6 py-14 text-center text-sm text-slate-500">{empty}</p>;

  const print = (bill: BillRow) => (
    <a href={routes.orgBillReceipt(bill.id, "a4")} target="_blank" rel="noreferrer" title="Print" aria-label={`Print ${bill.number}`} onClick={(event) => event.stopPropagation()} className={buttonStyles({ variant: "ghost", size: "icon" })}>
      <Printer className="h-4 w-4" />
    </a>
  );

  return (
    <>
      <ul className="divide-y divide-slate-100 md:hidden">
        {bills.map((bill) => (
          <li key={bill.id} className="p-4">
            <div className="flex items-center justify-between gap-3">
              <Link href={routes.orgBill(bill.id)} className={chip}>
                {bill.number}
              </Link>
              <Badge tone={billStateTone[bill.state]}>{billStateLabel[bill.state]}</Badge>
            </div>
            <div className="mt-2 flex items-end justify-between gap-3">
              <Link href={routes.orgBill(bill.id)} className="min-w-0">
                <span className="block font-medium text-slate-900">{bill.patientName}</span>
                <span className="block text-xs text-slate-500">{[bill.patientPhone, formatInvoiceTime(bill.createdAt)].filter(Boolean).join(" · ")}</span>
              </Link>
              {print(bill)}
            </div>
            <dl className="mt-3 grid grid-cols-3 gap-2 text-sm tabular-nums">
              <div>
                <dt className="text-xs text-slate-500">Total</dt>
                <dd className="font-semibold text-slate-900">{formatTaka(bill.total)}</dd>
              </div>
              <div>
                <dt className="text-xs text-slate-500">Paid</dt>
                <dd className="text-emerald-700">{formatTaka(bill.paid)}</dd>
              </div>
              <div>
                <dt className="text-xs text-slate-500">Due</dt>
                <dd className={dueTone(bill.due)}>{formatTaka(bill.due)}</dd>
              </div>
            </dl>
          </li>
        ))}
      </ul>
      <div className="hidden overflow-x-auto md:block">
        <table className="w-full min-w-[860px]">
          <thead className="border-b border-slate-200 bg-slate-50">
            <tr>
              <th className={th}>Bill no.</th>
              <th className={th}>Patient</th>
              <th className={th}>Contact</th>
              <th className={th}>Date</th>
              <th className={`${th} text-right`}>Total</th>
              <th className={`${th} text-right`}>Paid</th>
              <th className={`${th} text-right`}>Due</th>
              <th className={th}>Status</th>
              <th className="w-14">
                <span className="sr-only">Print</span>
              </th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {bills.map((bill) => (
              <tr key={bill.id} className="cursor-pointer hover:bg-brand-50/40" onClick={() => router.visit(routes.orgBill(bill.id))}>
                <td className={td}>
                  <Link href={routes.orgBill(bill.id)} onClick={(event) => event.stopPropagation()} className={chip}>
                    {bill.number}
                  </Link>
                  {bill.temporaryNumber ? <span className="mt-1 block text-xs text-slate-500">Receipt {bill.temporaryNumber}</span> : null}
                </td>
                <td className={`${td} font-medium text-slate-900`}>{bill.patientName}</td>
                <td className={td}>{bill.patientPhone ?? "—"}</td>
                <td className={`${td} whitespace-nowrap`}>{formatInvoiceTime(bill.createdAt)}</td>
                <td className={`${td} text-right font-semibold tabular-nums text-slate-900`}>{formatTaka(bill.total)}</td>
                <td className={`${td} text-right tabular-nums text-emerald-700!`}>{formatTaka(bill.paid)}</td>
                <td className={`${td} text-right tabular-nums ${dueTone(bill.due)}`}>{formatTaka(bill.due)}</td>
                <td className={td}>
                  <Badge tone={billStateTone[bill.state]}>{billStateLabel[bill.state]}</Badge>
                </td>
                <td className="pr-3 text-right">{print(bill)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
