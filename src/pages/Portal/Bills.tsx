import { Link } from "@inertiajs/react";
import { ChevronRight, ReceiptText } from "lucide-react";
import { useState } from "react";
import { DateTile, EmptyState, PageHeader, PersonTabs, PortalLayout, cardClass } from "@/components/portal/portal-layout";
import { Badge } from "@/components/ui/badge";
import { camel } from "@/lib/api/client";
import { formatTaka } from "@/lib/billing";
import { billStateLabel, billStateTone, type BillRow } from "@/lib/bills";
import { firstName } from "@/lib/portal";
import { cn, toISODate } from "@/lib/utils";

export default function Bills({ phone, bills: rawBills }: { phone: string; bills: unknown }) {
  const bills = camel<(BillRow & { place: string })[]>(rawBills);
  const [who, setWho] = useState("all");
  const names = [...new Set(bills.map((bill) => bill.patientName))];
  const multiple = names.length > 1;
  const rows = bills.filter((bill) => who === "all" || bill.patientName === who);
  const due = rows.reduce((sum, bill) => sum + bill.due, 0);

  return (
    <PortalLayout title="Bills" phone={phone} active="bills">
      <PageHeader title="Bills" description={due > 0 ? `${formatTaka(due)} still due` : `${rows.length} ${rows.length === 1 ? "bill" : "bills"} from your hospitals and labs`}>
        {multiple ? <PersonTabs options={[{ key: "all", label: "Everyone" }, ...names.map((name) => ({ key: name, label: firstName(name) }))]} value={who} onChange={setWho} /> : null}
      </PageHeader>
      <div className={cn(cardClass, "mt-7 overflow-hidden")}>
        {rows.length === 0 ? <EmptyState icon={ReceiptText} title="No bills yet" text="Bills made with your mobile number appear here." /> : null}
        <ul className="divide-y divide-slate-100">
          {rows.map((bill) => (
            <li key={bill.id}>
              <Link href={`/patient/bills/${bill.id}`} className="group flex items-center gap-4 px-4 py-4 transition-colors hover:bg-slate-50 md:px-6">
                <DateTile value={toISODate(new Date(bill.createdAt))} />
                <span className="min-w-0 flex-1">
                  <span className="block font-medium">{bill.place}</span>
                  <span className="mt-0.5 block truncate text-sm text-slate-500">{[multiple ? `For ${firstName(bill.patientName)}` : "", bill.number].filter(Boolean).join(" · ")}</span>
                </span>
                <span className="shrink-0 text-right">
                  <span className="block font-semibold tabular-nums">{formatTaka(bill.total)}</span>
                  <Badge tone={billStateTone[bill.state]} className="mt-1">
                    {bill.state === "due" ? `${formatTaka(bill.due)} due` : billStateLabel[bill.state]}
                  </Badge>
                </span>
                <ChevronRight className="h-5 w-5 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5" aria-hidden />
              </Link>
            </li>
          ))}
        </ul>
      </div>
    </PortalLayout>
  );
}
