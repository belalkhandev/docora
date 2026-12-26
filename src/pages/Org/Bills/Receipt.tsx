import { Head } from "@inertiajs/react";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { Button, buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime } from "@/lib/billing";
import type { BillDetails } from "@/lib/bills";
import { capitalize, cn } from "@/lib/utils";

interface Props {
  bill: unknown;
  letterhead: { name: string; subtitle: string; address: string; phone: string; logo: string | null };
  narrow: boolean;
}

const taka = (amount: number) => new Intl.NumberFormat("en", { minimumFractionDigits: amount % 1 === 0 ? 0 : 2, maximumFractionDigits: 2 }).format(amount);

/** The money receipt without internet, as the server's `receipt.blade.php` prints it. */
export default function OrgBillReceipt({ bill: rawBill, letterhead, narrow }: Props) {
  const bill = camel<BillDetails>(rawBill);
  const paper = useRef<HTMLElement>(null);
  const [length, setLength] = useState(200);

  useEffect(() => {
    // Paper on a roll has no fixed length, and browsers need one: make the page as long as the receipt.
    if (paper.current) setLength(Math.max(81, Math.ceil((paper.current.offsetHeight * 25.4) / 96) + 8));
  }, []);

  const about = (
    [
      ["Bill no.", bill.number],
      ["Temporary no.", bill.temporaryNumber],
      ["Date", formatInvoiceTime(bill.createdAt)],
      ["Patient", bill.patientName],
      ["Phone", bill.patientPhone],
      ["Age", [bill.patientAge, bill.patientGender ? capitalize(bill.patientGender) : null].filter(Boolean).join(", ")],
      ["Doctor", bill.doctorName],
    ] as [string, string | null][]
  ).filter(([, value]) => value);
  const sums = (
    [
      ["Subtotal", bill.subtotal, bill.discount > 0],
      ["Discount", -bill.discount, bill.discount > 0],
      ["Total", bill.total, true],
      ["Paid", bill.paid, true],
      ["Refunded", bill.refunded, bill.refunded > 0],
      ["Due", bill.due, true],
    ] as [string, number, boolean][]
  ).filter(([, , shown]) => shown);

  return (
    <div className="min-h-screen bg-slate-100 pb-8 text-black">
      <Head title={`${bill.number} · ${letterhead.name}`} />
      <style>{`@page { size: ${narrow ? `80mm ${length}mm` : "A5"}; margin: ${narrow ? "3mm" : "10mm"}; }`}</style>
      <div className="flex justify-center gap-2 p-4 print:hidden">
        <Button onClick={() => window.print()}>Print</Button>
        <a href={routes.orgBillReceipt(bill.id, narrow ? "a5" : "80mm")} className={buttonStyles({ variant: "secondary" })}>
          {narrow ? "A5 paper" : "80 mm paper"}
        </a>
      </div>
      <main ref={paper} className={cn("rx-print mx-auto bg-white p-4 leading-[1.45] shadow print:p-0", narrow ? "w-[74mm] text-[11px]" : "w-[128mm] text-[12.5px] print:w-full")}>
        <header className="border-b border-black pb-2 text-center">
          {letterhead.logo ? <img src={letterhead.logo} alt="" className={cn("mx-auto mb-1 w-auto object-contain", narrow ? "h-9" : "h-12")} /> : null}
          <p className={cn("font-bold leading-tight", narrow ? "text-base" : "text-xl")}>{letterhead.name}</p>
          {[letterhead.subtitle, letterhead.address, letterhead.phone].filter(Boolean).map((line) => (
            <p key={line}>{line}</p>
          ))}
        </header>
        <p className="py-2 text-center font-bold">{bill.state === "cancelled" ? "CANCELLED BILL" : bill.isTemporary ? "TEMPORARY RECEIPT" : "MONEY RECEIPT"}</p>
        <dl className={narrow ? "" : "grid grid-cols-2 gap-x-6"}>
          {about.map(([label, value]) => (
            <div key={label} className="flex gap-1.5">
              <dt className="shrink-0">{label}:</dt>
              <dd className="font-semibold">{value}</dd>
            </div>
          ))}
        </dl>
        <table className="mt-2 w-full border-collapse">
          <thead>
            <tr className="border-y border-black text-left">
              <th className="py-1 pr-2">Item</th>
              <th className="px-1 py-1 text-right">Qty</th>
              <th className="py-1 pl-2 text-right">Taka</th>
            </tr>
          </thead>
          <tbody>
            {bill.items.map((item) => (
              <tr key={item.id} className="align-top">
                <td className="py-0.5 pr-2">{item.name}</td>
                <td className="px-1 py-0.5 text-right tabular-nums">{item.quantity}</td>
                <td className="py-0.5 pl-2 text-right tabular-nums">{taka(item.amount)}</td>
              </tr>
            ))}
          </tbody>
          <tfoot className="border-t border-black">
            {sums.map(([label, amount]) => (
              <tr key={label} className={cn(["Total", "Due"].includes(label) && "font-bold")}>
                <td colSpan={2} className="py-0.5 pr-2 text-right">
                  {label}
                </td>
                <td className="py-0.5 pl-2 text-right tabular-nums">{taka(amount)}</td>
              </tr>
            ))}
          </tfoot>
        </table>
        {bill.payments.length > 0 ? (
          <div className="mt-2 border-t border-dashed border-black pt-1">
            {bill.payments.map((payment) => (
              <p key={payment.id} className="flex justify-between gap-2">
                <span>
                  {payment.isRefund ? "Refund" : "Payment"}, {payment.method}
                  {payment.reference ? ` ${payment.reference}` : ""}
                </span>
                <span className="tabular-nums">{taka(payment.amount)}</span>
              </p>
            ))}
          </div>
        ) : null}
        <footer className="mt-3 flex justify-between gap-2 border-t border-black pt-1">
          <span>Prepared by {bill.createdBy ?? "staff"}</span>
          <span>Powered by Docora</span>
        </footer>
      </main>
    </div>
  );
}

OrgBillReceipt.layout = (page: ReactNode) => page;
