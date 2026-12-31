import { Head, router } from "@inertiajs/react";
import { LoaderCircle, Plus, Trash2 } from "lucide-react";
import { useState, useTransition, type FormEvent } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/page-header";
import { PathologyBillForm, type AppointmentPrefill } from "@/components/org/pathology-bill-form";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { formatTaka } from "@/lib/billing";
import type { LabTest, Pathology } from "@/lib/lab";
import { createBill, requestKey, roundMoney, type NewBill, type PayMethod } from "@/lib/bills";
import { searchIn } from "@/lib/search";

interface Props {
  appointment: unknown;
  doctors: { id: number; name: string }[];
  labTests: LabTest[];
  methods: PayMethod[];
  canDiscount: boolean;
  pathology?: unknown;
}

interface Line {
  key: number;
  kind: "consultation" | "lab" | "other";
  labTestId?: number;
  name: string;
  quantity: string;
  unitPrice: string;
}

const numberOf = (value: string) => Number(value) || 0;
const amountOf = (line: Line) => roundMoney(numberOf(line.quantity) * numberOf(line.unitPrice));

export default function OrgBillNew({ pathology, ...props }: Props) {
  if (!pathology) return <SimpleBillForm {...props} />;
  return <PathologyBillForm {...props} appointment={camel<AppointmentPrefill | null>(props.appointment)} pathology={camel<Pathology>(pathology)} />;
}

function SimpleBillForm({ appointment: rawAppointment, doctors, labTests, methods, canDiscount }: Omit<Props, "pathology">) {
  const appointment = camel<AppointmentPrefill | null>(rawAppointment);
  const [key] = useState(requestKey);
  const [patient, setPatient] = useState({
    name: appointment?.patientName ?? "",
    phone: appointment?.patientPhone ?? "",
    age: appointment?.patientAge ?? "",
    gender: appointment?.patientGender ?? "",
    doctorId: appointment ? String(appointment.doctorId) : "",
  });
  const [lines, setLines] = useState<Line[]>(
    appointment && !appointment.feeBilled ? [{ key: 1, kind: "consultation", name: "Doctor's fee", quantity: "1", unitPrice: appointment.fee === null ? "" : String(appointment.fee) }] : [],
  );
  const [testSearch, setTestSearch] = useState("");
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
  const hasFee = appointment?.feeBilled || lines.some((line) => line.kind === "consultation");
  const added = new Set(lines.map((line) => line.labTestId));
  const unadded = labTests.filter((test) => !added.has(test.id));
  const found = testSearch.trim() ? searchIn(unadded, testSearch, (test) => [test.name]).slice(0, 8) : [];
  const prescribed = appointment?.prescribed ?? [];
  const ready = unadded.filter((test) => prescribed.some((item) => item.testId === test.id));
  const missing = prescribed.filter((item) => item.testId === null);

  const change = (lineKey: number, values: Partial<Line>) => setLines((current) => current.map((line) => (line.key === lineKey ? { ...line, ...values } : line)));
  const add = (kind: Line["kind"]) =>
    setLines((current) => [...current, { key: Math.max(0, ...current.map((line) => line.key)) + 1, kind, name: kind === "consultation" ? "Doctor's fee" : "", quantity: "1", unitPrice: "" }]);

  function addTests(tests: LabTest[]) {
    setLines((current) => {
      const next = Math.max(0, ...current.map((line) => line.key)) + 1;
      return [...current, ...tests.map((test, index): Line => ({ key: next + index, kind: "lab", labTestId: test.id, name: test.name, quantity: "1", unitPrice: String(test.price) }))];
    });
    setTestSearch("");
  }

  const cashOnly = methods.length === 1;

  function submit(event: FormEvent) {
    event.preventDefault();
    const problems: Record<string, string> = {};
    if (lines.length === 0) problems.items = "Add at least one item.";
    lines.forEach((line, index) => {
      if (!line.name.trim()) problems[`items.${index}.name`] = "Write what this is for.";
      if (line.unitPrice.trim() === "") problems[`items.${index}.unitPrice`] = "Enter a price.";
    });
    if (!patient.name.trim()) problems.patientName = "Enter the patient's name.";
    setErrors(problems);
    if (Object.keys(problems).length > 0) return;

    const bill: NewBill = {
      requestKey: key,
      appointmentId: appointment?.id ?? null,
      doctorId: patient.doctorId ? Number(patient.doctorId) : null,
      patientName: patient.name,
      patientPhone: patient.phone || null,
      patientAge: patient.age || null,
      patientGender: patient.gender || null,
      items: lines.map((line) => ({ kind: line.kind, name: line.name, quantity: numberOf(line.quantity), unitPrice: numberOf(line.unitPrice), labTestId: line.labTestId })),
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
              {ready.length > 0 || missing.length > 0 ? (
                <div className="rounded-lg border border-brand-200 bg-brand-50/60 p-4">
                  <p className="text-sm font-medium text-slate-900">Tests the doctor prescribed</p>
                  {ready.length > 0 ? (
                    <div className="mt-3 flex flex-wrap gap-2">
                      {ready.map((test) => (
                        <Button key={test.id} variant="secondary" size="sm" onClick={() => addTests([test])}>
                          <Plus className="h-3.5 w-3.5" />
                          {test.name} · {formatTaka(test.price)}
                        </Button>
                      ))}
                      {ready.length > 1 ? (
                        <Button size="sm" onClick={() => addTests(ready)}>
                          Add all
                        </Button>
                      ) : null}
                    </div>
                  ) : null}
                  {missing.length > 0 ? <p className="mt-3 text-sm text-slate-600">Not in your test list: {missing.map((item) => item.name).join(", ")}</p> : null}
                </div>
              ) : null}
              {lines.length === 0 && !errors.items ? <p className="text-sm text-slate-500">Nothing on this bill yet.</p> : null}
              {lines.map((line, index) => (
                <div key={line.key} className="grid grid-cols-[1fr_1fr_auto] gap-3 border-b border-slate-100 pb-4 last:border-0 last:pb-0 sm:grid-cols-[minmax(0,1fr)_84px_120px_100px_auto]">
                  <Field label="Item" htmlFor={`i-${line.key}`} error={errors[`items.${index}.name`] ?? errors[`items.${index}.labTestId`]} className="col-span-3 sm:col-span-1">
                    <Input id={`i-${line.key}`} value={line.name} disabled={line.kind === "lab"} placeholder="Dressing" onChange={(event) => change(line.key, { name: event.target.value })} />
                  </Field>
                  <Field label="Quantity" htmlFor={`q-${line.key}`} error={errors[`items.${index}.quantity`]}>
                    <Input id={`q-${line.key}`} type="number" min={1} step={1} disabled={line.kind === "lab"} inputMode="numeric" value={line.quantity} onChange={(event) => change(line.key, { quantity: event.target.value })} />
                  </Field>
                  <Field label="Price" htmlFor={`p-${line.key}`} error={errors[`items.${index}.unitPrice`]}>
                    <Input id={`p-${line.key}`} type="number" disabled={line.kind === "lab"} min={0} step="any" inputMode="decimal" value={line.unitPrice} onChange={(event) => change(line.key, { unitPrice: event.target.value })} />
                  </Field>
                  <p className="hidden pt-9 text-right text-sm font-medium tabular-nums text-slate-900 sm:block">{formatTaka(amountOf(line))}</p>
                  <Button variant="danger" size="icon" className="mt-7" aria-label={`Remove ${line.name || "item"}`} title="Remove" onClick={() => setLines(lines.filter((item) => item.key !== line.key))}>
                    <Trash2 className="h-4 w-4" />
                  </Button>
                </div>
              ))}
              {labTests.length > 0 ? (
                <div className="relative">
                  <Input
                    value={testSearch}
                    placeholder="Add a lab test: type its name"
                    aria-label="Add a lab test"
                    autoComplete="off"
                    onChange={(event) => setTestSearch(event.target.value)}
                    onKeyDown={(event) => {
                      if (event.key === "Escape") setTestSearch("");
                      if (event.key !== "Enter") return;
                      event.preventDefault();
                      if (found[0]) addTests([found[0]]);
                    }}
                  />
                  {testSearch.trim() ? (
                    <ul className="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-lg">
                      {found.map((test) => (
                        <li key={test.id}>
                          <button type="button" className="flex w-full justify-between gap-4 px-3 py-2.5 text-left text-sm text-slate-900 hover:bg-slate-50" onClick={() => addTests([test])}>
                            {test.name}
                            <span className="tabular-nums text-slate-500">{formatTaka(test.price)}</span>
                          </button>
                        </li>
                      ))}
                      {found.length === 0 ? <li className="px-3 py-2.5 text-sm text-slate-500">No other test with this name in your list.</li> : null}
                    </ul>
                  ) : null}
                </div>
              ) : null}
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
            {cashOnly ? <p className="text-sm text-amber-700">No internet, so only cash can be taken. The patient gets a temporary receipt.</p> : null}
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
