import { Head, Link, router, usePage } from "@inertiajs/react";
import { Printer } from "lucide-react";
import { cell, DataTable } from "@/components/admin/data-table";
import { PageHeader } from "@/components/layout/page-header";
import { Notice } from "@/components/ui/notice";
import { Button } from "@/components/ui/button";
import { Card, CardHeader } from "@/components/ui/card";
import { DatePicker } from "@/components/ui/date-picker";
import { routes } from "@/config/site";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import type { PayMethod } from "@/lib/bills";
import type { OrgPanel } from "@/layouts/org-layout";
import { formatDay } from "@/lib/utils";

interface Sums {
  methods: Record<string, number>;
  received: number;
  refunded: number;
  net: number;
}

interface Props {
  date: string;
  today: string;
  everyone: boolean;
  methods: PayMethod[];
  /** Computers that may still hold bills of this day. */
  unsent: { name: string; used_by: string | null; last_seen_at: string | null; bills: number }[];
  feesTakenTwice: { id: number; number: string; patient_name: string; also_on: string[] }[];
  closing: Sums & { rows: (Sums & { id: number; name: string })[]; bills: { count: number; total: number; discount: number; due: number } };
}

export default function OrgDayClosing({ date, today, everyone, methods, closing, unsent, feesTakenTwice }: Props) {
  const panel = usePage<{ panel: OrgPanel | null }>().props.panel;
  const tiles = [
    { label: "Money taken", value: formatTaka(closing.net) },
    { label: "Bills made", value: String(closing.bills.count) },
    { label: "Total billed", value: formatTaka(closing.bills.total) },
    { label: "Discounts", value: formatTaka(closing.bills.discount) },
    { label: "Still due on these bills", value: formatTaka(closing.bills.due) },
  ];
  const amounts = (sums: Sums) => [...methods.map((method) => sums.methods[method.value]), sums.refunded, sums.net];

  return (
    <>
      <Head title="Day closing · Docora" />
      <PageHeader
        title="Day closing"
        actions={
          <Button variant="secondary" onClick={() => window.print()}>
            <Printer className="h-4 w-4" />
            Print
          </Button>
        }
      />
      <div className="rx-print space-y-5 print:w-full">
        <h2 className="hidden text-xl font-bold print:block">{panel?.organization.name} · Day closing</h2>
        <div className="flex flex-wrap items-center gap-3">
          <div className="w-52 print:hidden">
            <DatePicker value={date} maxDate={today} onChange={(next) => next && router.get(routes.orgDayClosing, { date: next }, { preserveScroll: true })} />
          </div>
          <p className="text-sm text-slate-600">
            {formatDay(date, { weekday: "long", day: "numeric", month: "long", year: "numeric" })}
            {everyone ? "" : ". Only the money you took is shown."}
          </p>
        </div>
        {unsent.length > 0 ? (
          <Notice tone="warning">
            <span className="font-semibold">These totals may not be complete.</span> Connect these computers to the internet, open Docora on them, and look again:
            {unsent.map((device) => (
              <span key={`${device.name} ${device.used_by}`} className="block">
                {[device.name, device.used_by].filter(Boolean).join(", ")}:{" "}
                {device.bills > 0 ? `${device.bills} ${device.bills === 1 ? "bill" : "bills"} not sent, ` : ""}
                {device.last_seen_at ? `no news since ${formatInvoiceTime(device.last_seen_at)}` : ""}
              </span>
            ))}
            {panel?.organization.permissions.includes("staff.manage") ? (
              <span className="block">
                A computer that is no longer used can be removed under{" "}
                <Link href={routes.orgDevices} className="font-semibold underline">
                  Devices
                </Link>
                .
              </span>
            ) : null}
          </Notice>
        ) : null}
        {feesTakenTwice.length > 0 ? (
          <Notice tone="problem">
            <span className="font-semibold">The doctor's fee of one visit is on two bills.</span> Two computers without internet may both have taken it. Refund one if the patient paid twice.
            {feesTakenTwice.map((bill) => (
              <span key={bill.id} className="block">
                <Link href={routes.orgBill(bill.id)} className="font-semibold underline">
                  {bill.number}
                </Link>{" "}
                {bill.patient_name}, also on {bill.also_on.join(", ")}
              </span>
            ))}
          </Notice>
        ) : null}
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-5">
          {tiles.map((tile) => (
            <Card key={tile.label} className="p-4">
              <p className="text-xs text-slate-500">{tile.label}</p>
              <p className="mt-1 text-xl font-semibold tabular-nums text-slate-900">{tile.value}</p>
            </Card>
          ))}
        </div>
        <Card>
          <CardHeader title="By staff member" description="Refunds are already taken off each amount." />
          <DataTable
            headers={[{ label: "Staff" }, ...methods.map((method) => ({ label: method.label, align: "right" as const })), { label: "Refunded", align: "right" }, { label: "Total", align: "right" }]}
            minWidth={720}
            isEmpty={closing.rows.length === 0}
            empty="No money was taken on this day."
          >
            {closing.rows.map((row) => (
              <tr key={row.id}>
                <td className={`${cell} font-medium text-slate-900`}>{row.name}</td>
                {amounts(row).map((amount, index) => (
                  <td key={index} className={`${cell} text-right tabular-nums last:font-semibold last:text-slate-900`}>
                    {formatTaka(amount)}
                  </td>
                ))}
              </tr>
            ))}
            {closing.rows.length > 1 ? (
              <tr className="bg-slate-50">
                <td className={`${cell} font-semibold text-slate-900`}>Total</td>
                {amounts(closing).map((amount, index) => (
                  <td key={index} className={`${cell} text-right font-semibold tabular-nums text-slate-900`}>
                    {formatTaka(amount)}
                  </td>
                ))}
              </tr>
            ) : null}
          </DataTable>
        </Card>
      </div>
    </>
  );
}
