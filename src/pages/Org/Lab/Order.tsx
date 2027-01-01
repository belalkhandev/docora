import { Head, Link, usePage } from "@inertiajs/react";
import { Check, FileText, FlaskConical, LoaderCircle, Pencil, Printer, ReceiptText, TestTubes, Truck, Upload } from "lucide-react";
import { Fragment, useTransition } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { initial, panelClass } from "@/components/org/pathology-ui";
import { useLabActions } from "@/components/org/report-upload";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { collectAll, labReportHref, labStage, moveLabOrder, type LabRow } from "@/lib/lab";
import { toastAction } from "@/lib/toast";
import { capitalize, cn } from "@/lib/utils";

interface Order extends LabRow {
  sample: string | null;
  room: string | null;
  collectedAt: string | null;
  deliveredAt: string | null;
  enteredBy: string | null;
  enteredAt: string | null;
  releasedBy: string | null;
  returnedReason: string | null;
  corrections: number;
}

interface Bill {
  id: number;
  number: string;
  patientName: string;
  patientPhone: string | null;
  patientAge: string | null;
  patientGender: string | null;
  referredBy: string | null;
  createdAt: string;
  deliveryAt: string | null;
  due: number;
}

const strips = {
  slate: "border border-dashed border-slate-300 bg-slate-50",
  amber: "bg-amber-50 ring-1 ring-amber-100",
  blue: "bg-brand-50 ring-1 ring-brand-100",
  green: "bg-emerald-50 ring-1 ring-emerald-100",
  violet: "bg-violet-50 ring-1 ring-violet-100",
};

const stepNames = (isTyped: boolean) => ["Ordered", "Sample taken", ...(isTyped ? ["Results entered"] : []), "Report ready", "Delivered"];

function stepOf(order: Order) {
  const extra = order.isTyped ? 1 : 0;
  if (order.status === "ordered") return 0;
  if (order.status === "collected") return order.reportStatus === "submitted" ? 2 : 1;
  return order.status === "ready" ? 2 + extra : 3 + extra;
}

function Stepper({ order }: { order: Order }) {
  const current = stepOf(order);

  return (
    <ol className="flex items-start overflow-x-auto pb-1">
      {stepNames(Boolean(order.isTyped)).map((name, index) => (
        <Fragment key={name}>
          {index > 0 ? <li aria-hidden className={cn("mt-3 h-0.5 min-w-0 flex-1", index <= current ? "bg-brand-600" : "bg-slate-200")} /> : null}
          <li aria-current={index === current ? "step" : undefined} className="flex w-14 shrink-0 flex-col items-center sm:w-20 gap-1 text-center">
            <span className={cn("flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold", index <= current ? "bg-brand-600 text-white" : "bg-slate-100 text-slate-500")}>
              {index < current ? <Check className="h-3.5 w-3.5" aria-hidden /> : index + 1}
            </span>
            <span className={cn("text-[11px] leading-tight sm:text-xs", index === current ? "font-semibold text-slate-900" : "text-slate-500")}>{name}</span>
          </li>
        </Fragment>
      ))}
    </ol>
  );
}

export default function OrgLabOrder({ bill: rawBill, orders: rawOrders }: { bill: unknown; orders: unknown }) {
  const bill = camel<Bill>(rawBill);
  const orders = camel<Order[]>(rawOrders);
  const { panel } = usePage<{ panel?: { organization?: { permissions: string[] } } }>().props;
  const canCheck = Boolean(panel?.organization?.permissions.includes("lab.verify"));
  const canBill = Boolean(panel?.organization?.permissions.includes("bills.manage"));
  const { busy, act, choose, fileInput } = useLabActions();
  const [isCollecting, startCollecting] = useTransition();
  const waiting = orders.filter((order) => order.status === "ordered").length;
  const printable = orders.filter((order) => order.isTyped && order.reportStatus === "released").length;
  const about: [string, string | null][] = [
    ["Phone", bill.patientPhone],
    ["Age", bill.patientAge],
    ["Gender", bill.patientGender ? capitalize(bill.patientGender) : null],
    ["Referred by", bill.referredBy],
    ["Billed", formatInvoiceTime(bill.createdAt)],
    ["Report delivery", bill.deliveryAt ? formatInvoiceTime(bill.deliveryAt) : null],
  ];

  function strip(order: Order) {
    const isBusy = busy === order.id;

    if (order.status === "ordered") {
      return (
        <div className={cn("flex flex-wrap items-center justify-between gap-3 rounded-xl px-4 py-3", strips.slate)}>
          <p className="text-sm text-slate-700">
            {order.sample ?? "No sample needed"}
            {order.room ? <span className="text-slate-500"> · Room {order.room}</span> : null}
          </p>
          <Button size="sm" disabled={isBusy} onClick={() => act(order.id, moveLabOrder(order.id, "collected"))}>
            {isBusy ? <LoaderCircle className="h-3.5 w-3.5 animate-spin" /> : <TestTubes className="h-3.5 w-3.5" />}
            Sample taken
          </Button>
        </div>
      );
    }

    if (order.status === "collected" && order.reportStatus === "submitted") {
      return (
        <div className={cn("flex flex-wrap items-center justify-between gap-3 rounded-xl px-4 py-3", strips.blue)}>
          <p className="text-sm text-brand-800">
            Results entered{order.enteredBy ? ` by ${order.enteredBy}` : ""}. Waiting for check.
          </p>
          <Link href={routes.orgLabResults(order.id)} className={buttonStyles({ size: "sm" })}>
            {canCheck ? "Check and release" : "See results"}
          </Link>
        </div>
      );
    }

    if (order.status === "collected") {
      return (
        <div className={cn("flex flex-wrap items-center justify-between gap-3 rounded-xl px-4 py-3", strips.amber)}>
          <p className="min-w-0 text-sm text-amber-900">
            {order.returnedReason ? `Sent back: ${order.returnedReason}` : order.corrections > 0 ? "Open for correction. The patient cannot see it now." : order.reportStatus === "draft" ? "Results started, not sent yet." : `Sample taken ${order.collectedAt ? formatInvoiceTime(order.collectedAt) : ""}`}
          </p>
          <div className="flex items-center gap-2">
            {order.reportStatus ? null : (
              <Button size="sm" variant={order.isTyped ? "ghost" : "primary"} disabled={isBusy} onClick={() => choose(order.id)}>
                {isBusy ? <LoaderCircle className="h-3.5 w-3.5 animate-spin" /> : <Upload className="h-3.5 w-3.5" />}
                {order.isTyped ? "Upload a file" : "Upload report"}
              </Button>
            )}
            {order.isTyped ? (
              <Link href={routes.orgLabResults(order.id)} className={buttonStyles({ size: "sm" })}>
                <Pencil className="h-3.5 w-3.5" />
                {order.reportStatus === "draft" ? "Continue" : "Enter results"}
              </Link>
            ) : null}
          </div>
        </div>
      );
    }

    const isDelivered = order.status === "delivered";
    return (
      <div className={cn("flex flex-wrap items-center justify-between gap-3 rounded-xl px-4 py-3", isDelivered ? strips.violet : strips.green)}>
        <p className={cn("text-sm", isDelivered ? "text-violet-900" : "text-emerald-900")}>
          {isDelivered ? `Delivered ${order.deliveredAt ? formatInvoiceTime(order.deliveredAt) : ""}` : `Ready ${order.readyAt ? formatInvoiceTime(order.readyAt) : ""}${order.releasedBy ? `, released by ${order.releasedBy}` : ""}`}
        </p>
        <div className="flex items-center gap-2">
          {order.isTyped ? (
            <Link href={routes.orgLabResults(order.id)} className={buttonStyles({ variant: "secondary", size: "sm" })}>
              View
            </Link>
          ) : null}
          <a href={labReportHref(order)} target="_blank" rel="noreferrer" className={buttonStyles({ variant: "secondary", size: "sm" })}>
            {order.isTyped ? <Printer className="h-3.5 w-3.5" /> : <FileText className="h-3.5 w-3.5" />}
            {order.isTyped ? "Print" : "Open"}
          </a>
          {isDelivered ? null : (
            <Button size="sm" disabled={isBusy} onClick={() => act(order.id, moveLabOrder(order.id, "delivered"))}>
              {isBusy ? <LoaderCircle className="h-3.5 w-3.5 animate-spin" /> : <Truck className="h-3.5 w-3.5" />}
              Mark delivered
            </Button>
          )}
        </div>
      </div>
    );
  }

  return (
    <>
      <Head title={`Reports of ${bill.number} · Docora`} />
      <PageHeader
        title={`Reports of ${bill.number}`}
        crumbs={["Lab", `Reports of ${bill.number}`]}
        actions={
          <div className="flex flex-wrap items-center gap-2">
            {waiting > 1 ? (
              <Button variant="secondary" disabled={isCollecting} onClick={() => startCollecting(async () => void (await toastAction(collectAll(bill.id), "Saving…")))}>
                <TestTubes className="h-4 w-4" />
                All samples taken ({waiting})
              </Button>
            ) : null}
            {printable > 0 ? (
              <a href={routes.orgLabBillPrint(bill.id)} target="_blank" rel="noreferrer" className={buttonStyles()}>
                <Printer className="h-4 w-4" />
                Print ready ({printable})
              </a>
            ) : null}
          </div>
        }
      />
      {fileInput}
      <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-3">
        <aside className={cn(panelClass, "lg:order-2 lg:sticky lg:top-5")}>
          <div className="flex items-center gap-3">
            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-600 font-semibold text-white">{initial(bill.patientName)}</span>
            <h2 className="min-w-0 break-words font-semibold text-slate-900">{bill.patientName}</h2>
          </div>
          <dl className="mt-4 space-y-2.5 border-t border-slate-100 pt-4 text-sm">
            {about
              .filter(([, value]) => value)
              .map(([label, value]) => (
                <div key={label} className="flex justify-between gap-4">
                  <dt className="text-slate-500">{label}</dt>
                  <dd className="text-right font-medium text-slate-900">{value}</dd>
                </div>
              ))}
          </dl>
          {bill.due > 0 ? <p className="mt-4 rounded-xl bg-rose-50 px-3 py-2.5 text-sm font-semibold text-rose-700">{formatTaka(bill.due)} is still due on this bill</p> : null}
          {canBill ? (
            <Link href={routes.orgBill(bill.id)} className={buttonStyles({ variant: "secondary", className: "mt-4 w-full" })}>
              <ReceiptText className="h-4 w-4" />
              Open the bill
            </Link>
          ) : null}
        </aside>

        <div className="min-w-0 space-y-4 lg:col-span-2">
          {orders.map((order, index) => {
            const stage = labStage(order);
            return (
              <section key={order.id} className={panelClass}>
                <div className="mb-4 flex items-center gap-3">
                  <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 font-semibold text-brand-700">{index + 1}</span>
                  <div className="min-w-0 flex-1">
                    <h2 className="font-semibold text-slate-900">{order.name}</h2>
                    <p className="flex items-center gap-1 text-xs text-slate-500">
                      <FlaskConical className="h-3 w-3" aria-hidden />
                      {[order.department, order.sample].filter(Boolean).join(" · ") || "Lab test"}
                    </p>
                  </div>
                  <Badge tone={stage.tone}>{stage.label}</Badge>
                </div>
                <Stepper order={order} />
                <div className="mt-4">{strip(order)}</div>
              </section>
            );
          })}
        </div>
      </div>
    </>
  );
}
