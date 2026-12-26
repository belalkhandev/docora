import { Head, router } from "@inertiajs/react";
import { LoaderCircle, Plus, Trash2 } from "lucide-react";
import { useState, useTransition, type FormEvent } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { formatTaka } from "@/lib/billing";
import { createBill, requestKey, roundMoney, type NewBill, type PayMethod } from "@/lib/bills";

interface AppointmentPrefill {
  id: number;
  reference: string;
  doctorId: number;
  doctorName: string;
  patientName: string;
  patientPhone: string;
  patientAge: string;
  patientGender: string;
  fee: number | null;
}

interface Props {
  appointment: unknown;
  doctors: { id: number; name: string }[];
  methods: PayMethod[];
  canDiscount: boolean;
}

interface Line {
  key: number;
  kind: "consultation" | "other";
  name: string;
  quantity: string;
  unitPrice: string;
}

const numberOf = (value: string) => Number(value) || 0;
const amountOf = (line: Line) => roundMoney(numberOf(line.quantity) * numberOf(line.unitPrice));

export default function OrgBillNew({ appointment: rawAppointment, doctors, methods, canDiscount }: Props) {
  const appointment = camel<AppointmentPrefill | null>(rawAppointment);
  const [key] = useState(requestKey);
  const [patient, setPatient] = useState({
    name: appointment?.patientName ?? "",
    phone: appointment?.patientPhone ?? "",
    age: appointment?.patientAge ?? "",
    gender: appointment?.patientGender ?? "",
    doctorId: appointment ? String(appointment.doctorId) : "",
  });
  const [lines, setLines] = useState<Line[]>([
    appointment
      ? { key: 1, kind: "consultation", name: "Doctor's fee", quantity: "1", unitPrice: appointment.fee === null ? "" : String(appointment.fee) }
      : { key: 1, kind: "other", name: "", quantity: "1", unitPrice: "" },
  ]);
  const [discount, setDiscount] = useState("");
  const [discountReason, setDiscountReason] = useState("");
  const [paid, setPaid] = useState<string | null>(null);
  const [method, setMethod] = useState("cash");
  const [reference, setReference] = useState("");
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();
  const subtotal = roundMoney(lines.reduce((sum, line) => sum + amountOf(line), 0));
  const total = roundMoney(subtotal - numberOf(discount));
  const paying = paid === null ? Math.max(total, 0) : numberOf(paid);
  const due = roundMoney(total - paying);
  const hasFee = lines.some((line) => line.kind === "consultation");

  const change = (lineKey: number, values: Partial<Line>) => setLines((current) => current.map((line) => (line.key === lineKey ? { ...line, ...values } : line)));
  const add = (kind: Line["kind"]) =>
    setLines((current) => [...current, { key: Math.max(0, ...current.map((line) => line.key)) + 1, kind, name: kind === "consultation" ? "Doctor's fee" : "", quantity: "1", unitPrice: "" }]);

  function submit(event: FormEvent) {
    event.preventDefault();
    const missing: Record<string, string> = {};
    lines.forEach((line, index) => {
      if (!line.name.trim()) missing[`items.${index}.name`] = "Write what this is for.";
      if (line.unitPrice.trim() === "") missing[`items.${index}.unitPrice`] = "Enter a price.";
    });
    if (!patient.name.trim()) missing.patientName = "Enter the patient's name.";
    setErrors(missing);
    if (Object.keys(missing).length > 0) return;

    const bill: NewBill = {
      requestKey: key,
      appointmentId: appointment?.id ?? null,
      doctorId: patient.doctorId ? Number(patient.doctorId) : null,
      patientName: patient.name,
      patientPhone: patient.phone || null,
      patientAge: patient.age || null,
      patientGender: patient.gender || null,
      items: lines.map((line) => ({ kind: line.kind, name: line.name, quantity: numberOf(line.quantity), unitPrice: numberOf(line.unitPrice) })),
      discount: numberOf(discount),
      discountReason: discountReason || null,
      payAmount: paying,
      payMethod: method,
      payReference: reference || null,
    };

    startTransition(async () => {
      const result = await createBill(bill);
      if (result.ok) {
        toast.success(result.message);
        router.visit(routes.orgBill(result.id), { replace: true });
        return;
      }
      setErrors(result.fieldErrors);
      toast.error(Object.values(result.fieldErrors)[0] ?? result.message);
    });
  }

  return (
    <>
      <Head title="New bill · Docora" />
      <PageHeader title="New bill" crumbs={["Patient bills", "New bill"]} />
      <form onSubmit={submit} noValidate className="grid grid-cols-[minmax(0,1fr)] items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div className="space-y-5">
          <Card>
            <CardHeader title="Patient" description={appointment ? `Appointment ${appointment.reference}` : undefined} />
            <CardBody className="grid gap-4 sm:grid-cols-2">
              <Field label="Name" htmlFor="b-name" error={errors.patientName}>
                <Input id="b-name" value={patient.name} aria-invalid={Boolean(errors.patientName)} onChange={(event) => setPatient({ ...patient, name: event.target.value })} />
              </Field>
              <Field label="Phone (optional)" htmlFor="b-phone" error={errors.patientPhone}>
                <Input id="b-phone" type="tel" value={patient.phone} onChange={(event) => setPatient({ ...patient, phone: event.target.value })} />
              </Field>
              <Field label="Age (optional)" htmlFor="b-age" error={errors.patientAge}>
                <Input id="b-age" value={patient.age} placeholder="35 years" onChange={(event) => setPatient({ ...patient, age: event.target.value })} />
              </Field>
              <Field label="Gender (optional)" htmlFor="b-gender" error={errors.patientGender}>
                <Select id="b-gender" value={patient.gender} onChange={(event) => setPatient({ ...patient, gender: event.target.value })}>
                  <option value="">Not given</option>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
                  <option value="other">Other</option>
                </Select>
              </Field>
              <Field label="Doctor (optional)" htmlFor="b-doctor" error={errors.doctorId} className="sm:col-span-2">
                {appointment ? (
                  <Input id="b-doctor" value={appointment.doctorName} disabled />
                ) : (
                  <Select id="b-doctor" value={patient.doctorId} onChange={(event) => setPatient({ ...patient, doctorId: event.target.value })}>
                    <option value="">No doctor</option>
                    {doctors.map((doctor) => (
                      <option key={doctor.id} value={doctor.id}>
                        {doctor.name}
                      </option>
                    ))}
                  </Select>
                )}
              </Field>
            </CardBody>
          </Card>

          <Card>
            <CardHeader title="Items" />
            <CardBody className="space-y-4">
              {errors.items ? <p className="text-sm text-rose-600">{errors.items}</p> : null}
              {lines.map((line, index) => (
                <div key={line.key} className="grid grid-cols-[1fr_1fr_auto] gap-3 border-b border-slate-100 pb-4 last:border-0 last:pb-0 sm:grid-cols-[minmax(0,1fr)_84px_120px_100px_auto]">
                  <Field label="Item" htmlFor={`i-${line.key}`} error={errors[`items.${index}.name`]} className="col-span-3 sm:col-span-1">
                    <Input id={`i-${line.key}`} value={line.name} placeholder="Dressing" onChange={(event) => change(line.key, { name: event.target.value })} />
                  </Field>
                  <Field label="Quantity" htmlFor={`q-${line.key}`} error={errors[`items.${index}.quantity`]}>
                    <Input id={`q-${line.key}`} type="number" min={1} step={1} inputMode="numeric" value={line.quantity} onChange={(event) => change(line.key, { quantity: event.target.value })} />
                  </Field>
                  <Field label="Price" htmlFor={`p-${line.key}`} error={errors[`items.${index}.unitPrice`]}>
                    <Input id={`p-${line.key}`} type="number" min={0} step="any" inputMode="decimal" value={line.unitPrice} onChange={(event) => change(line.key, { unitPrice: event.target.value })} />
                  </Field>
                  <p className="hidden pt-9 text-right text-sm font-medium tabular-nums text-slate-900 sm:block">{formatTaka(amountOf(line))}</p>
                  <Button variant="danger" size="icon" className="mt-7" disabled={lines.length === 1} aria-label={`Remove ${line.name || "item"}`} title="Remove" onClick={() => setLines(lines.filter((item) => item.key !== line.key))}>
                    <Trash2 className="h-4 w-4" />
                  </Button>
                </div>
              ))}
              <div className="flex flex-wrap gap-2">
                <Button variant="secondary" size="sm" onClick={() => add("other")}>
                  <Plus className="h-3.5 w-3.5" />
                  Add item
                </Button>
                {hasFee ? null : (
                  <Button variant="secondary" size="sm" onClick={() => add("consultation")}>
                    <Plus className="h-3.5 w-3.5" />
                    Add doctor&apos;s fee
                  </Button>
                )}
              </div>
            </CardBody>
          </Card>
        </div>

        <Card className="lg:sticky lg:top-5">
          <CardHeader title="Payment" />
          <CardBody className="space-y-4">
            {canDiscount ? (
              <>
                <Field label="Discount" htmlFor="b-discount" error={errors.discount}>
                  <Input id="b-discount" type="number" min={0} step="any" inputMode="decimal" value={discount} placeholder="0" onChange={(event) => setDiscount(event.target.value)} />
                </Field>
                {numberOf(discount) > 0 ? (
                  <Field label="Reason (optional)" htmlFor="b-reason" error={errors.discountReason}>
                    <Input id="b-reason" value={discountReason} onChange={(event) => setDiscountReason(event.target.value)} />
                  </Field>
                ) : null}
              </>
            ) : null}
            <p className="flex items-baseline justify-between border-y border-slate-100 py-3">
              <span className="text-sm text-slate-600">Total</span>
              <span className="text-2xl font-semibold tabular-nums text-slate-900">{formatTaka(total)}</span>
            </p>
            <Field label="Paid now" htmlFor="b-paid" error={errors.payAmount}>
              <Input id="b-paid" type="number" min={0} step="any" inputMode="decimal" value={paid ?? String(Math.max(total, 0))} onChange={(event) => setPaid(event.target.value)} />
            </Field>
            {paying > 0 ? (
              <>
                <Field label="Paid by" htmlFor="b-method" error={errors.payMethod}>
                  <Select id="b-method" value={method} onChange={(event) => setMethod(event.target.value)}>
                    {methods.map((item) => (
                      <option key={item.value} value={item.value}>
                        {item.label}
                      </option>
                    ))}
                  </Select>
                </Field>
                {method === "cash" ? null : (
                  <Field label="Transaction ID (optional)" htmlFor="b-ref" error={errors.payReference}>
                    <Input id="b-ref" value={reference} onChange={(event) => setReference(event.target.value)} />
                  </Field>
                )}
              </>
            ) : null}
            <p className="flex items-baseline justify-between text-sm">
              <span className="text-slate-600">Due</span>
              <span className={`font-semibold tabular-nums ${due > 0 ? "text-amber-700" : "text-slate-900"}`}>{formatTaka(due)}</span>
            </p>
            <Button type="submit" className="w-full" disabled={isPending}>
              {isPending ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
              Save bill
            </Button>
          </CardBody>
        </Card>
      </form>
    </>
  );
}
