import { Head } from "@inertiajs/react";
import { useState, useTransition, type FormEvent } from "react";
import { adjustSmsBalance, reviewSmsPurchase } from "@/actions/admin";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { ReviewControls } from "@/components/admin/review-controls";
import { SmsTabs } from "@/components/admin/sms-tabs";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { formatAmount, formatDateTime, methodLabel, queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";
import type { ActionResult, Paginated } from "@/types/api";
import type { SmsPurchaseRow } from "@/types/admin";

interface Props {
  purchases: unknown;
  balances: Record<string, number>;
  filters: { status: string | null };
  doctors: { id: number; name: string }[];
}

const tone = { pending: "warning", paid: "success", approved: "success", rejected: "danger" } as const;

export default function AdminSmsPurchases({ purchases: raw, balances, filters, doctors }: Props) {
  const purchases = camel<Paginated<SmsPurchaseRow>>(raw);
  const [doctorId, setDoctorId] = useState("");
  const [amount, setAmount] = useState("");
  const [note, setNote] = useState("");
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  function adjust(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const response = await toastAction(adjustSmsBalance(Number(doctorId), Number(amount), note.trim()), "Applying adjustment…");
      setResult(response);
      if (response.ok) {
        setAmount("");
        setNote("");
      }
    });
  }

  return (
    <>
      <Head title="SMS purchases · Admin" />
      <PageHeader title="SMS" />
      <SmsTabs />
      <div className="grid gap-5 lg:grid-cols-[1fr_22rem] lg:items-start">
        <Card>
          <div className="border-b border-slate-100 p-4 sm:p-5">
            <FilterBar
              path="/admin/sms/purchases"
              selects={[
                {
                  name: "status",
                  value: filters.status,
                  placeholder: "All requests",
                  options: [
                    { value: "pending", label: "Pending" },
                    { value: "approved", label: "Approved" },
                    { value: "rejected", label: "Rejected" },
                  ],
                },
              ]}
            />
          </div>
          <DataTable
            headers={[{ label: "Date" }, { label: "Doctor" }, { label: "Amount", align: "right" }, { label: "Payment" }, { label: "Status" }, { label: "Review" }]}
            minWidth={860}
            isEmpty={purchases.data.length === 0}
            empty="No purchase requests."
          >
            {purchases.data.map((purchase) => (
              <tr key={purchase.id} className="align-top">
                <td className={`${cell} whitespace-nowrap`}>{formatDateTime(purchase.createdAt)}</td>
                <td className={cell}>
                  <p className="font-medium text-slate-900">{purchase.doctorName}</p>
                  <p className="text-xs text-slate-500">
                    {purchase.phone} · balance {formatAmount(balances[String(purchase.doctorId)] ?? 0)}
                  </p>
                </td>
                <td className={`${cell} text-right font-semibold tabular-nums text-slate-900`}>{formatAmount(purchase.amount)}</td>
                <td className={cell}>
                  {methodLabel[purchase.method] ?? capitalize(purchase.method)}
                  <p className="font-mono text-xs text-slate-500">{purchase.transactionRef}</p>
                </td>
                <td className={cell}>
                  <Badge tone={tone[purchase.status]}>{capitalize(purchase.status)}</Badge>
                  {purchase.note ? <p className="mt-1 text-xs text-slate-500">{purchase.note}</p> : null}
                </td>
                <td className={cell}>
                  {purchase.status === "pending" ? (
                    <ReviewControls onReview={(action, reviewNote) => reviewSmsPurchase(purchase.id, action, reviewNote)} />
                  ) : (
                    <span className="text-xs text-slate-500">{purchase.reviewedAt ? formatDateTime(purchase.reviewedAt) : ""}</span>
                  )}
                </td>
              </tr>
            ))}
          </DataTable>
          <Pagination
            meta={purchases.meta}
            noun="requests"
            hrefForPage={(page) => `/admin/sms/purchases${queryString({ status: filters.status, page })}`}
          />
        </Card>

        <Card className="lg:sticky lg:top-20">
          <CardHeader title="Adjust a balance" description="Add credit by hand, or use a negative amount to take credit back." />
          <CardBody>
            <form onSubmit={adjust} noValidate className="space-y-4">
              <Field label="Doctor" htmlFor="credit-doctor" error={errors.doctorId}>
                <Select id="credit-doctor" value={doctorId} onChange={(event) => setDoctorId(event.target.value)} searchable aria-invalid={Boolean(errors.doctorId)}>
                  <option value="">Choose a doctor</option>
                  {doctors.map((doctor) => (
                    <option key={doctor.id} value={doctor.id}>
                      {doctor.name}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Amount (BDT)" htmlFor="credit-amount" error={errors.amount}>
                <Input id="credit-amount" type="number" step="0.01" value={amount} onChange={(event) => setAmount(event.target.value)} aria-invalid={Boolean(errors.amount)} />
              </Field>
              <Field label="Reason" htmlFor="credit-note" error={errors.note}>
                <Input id="credit-note" maxLength={255} value={note} onChange={(event) => setNote(event.target.value)} aria-invalid={Boolean(errors.note)} />
              </Field>
              <Button type="submit" disabled={isPending || !doctorId || !amount} className="w-full">
                Apply adjustment
              </Button>
            </form>
          </CardBody>
        </Card>
      </div>
    </>
  );
}
