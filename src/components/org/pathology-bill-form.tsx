import { Head, router } from "@inertiajs/react";
import { LoaderCircle, Package, Plus, Printer, Search, ShoppingBag, Stethoscope, Trash2 } from "lucide-react";
import { useEffect, useRef, useState, useTransition } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/page-header";
import { PathologyPatient, type Patient } from "@/components/org/pathology-patient";
import { PanelTitle, panelClass, Segments, smallInput, SumRow, td, th } from "@/components/org/pathology-ui";
import { Button } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { DateTimePicker } from "@/components/ui/date-time-picker";
import { Field, Input, Select, Textarea } from "@/components/ui/field";
import { Modal } from "@/components/ui/modal";
import { routes } from "@/config/site";
import { formatInvoiceTime, formatTaka } from "@/lib/billing";
import { createBill, requestKey, roundMoney, type BillItemKind, type NewBill, type PayMethod } from "@/lib/bills";
import type { LabTest, Pathology } from "@/lib/lab";
import { searchIn } from "@/lib/search";

export interface AppointmentPrefill {
  id: number;
  reference: string;
  doctorId: number;
  doctorName: string;
  patientName: string;
  patientPhone: string;
  patientAge: string;
  patientGender: string;
  fee: number | null;
  feeBilled: boolean;
  prescribed: { name: string; testId: number | null }[];
}

interface Props {
  appointment: AppointmentPrefill | null;
  doctors: { id: number; name: string }[];
  labTests: LabTest[];
  methods: PayMethod[];
  canDiscount: boolean;
  pathology: Pathology;
}

interface Line {
  key: number;
  kind: BillItemKind;
  refId?: number;
  name: string;
  quantity: string;
  unitPrice: string;
}

const OUTSIDE = "outside";
const HOUR = 3_600_000;
const numberOf = (value: string) => Number(value) || 0;
const amountOf = (line: Line) => roundMoney(numberOf(line.quantity) * numberOf(line.unitPrice));
const nextKey = (lines: Line[]) => Math.max(0, ...lines.map((line) => line.key)) + 1;

export function PathologyBillForm({ appointment, doctors, labTests, methods, canDiscount, pathology }: Props) {
  const [key] = useState(requestKey);
  const [patient, setPatient] = useState<Patient | null>(
    appointment ? { name: appointment.patientName, phone: appointment.patientPhone, age: appointment.patientAge, gender: appointment.patientGender } : null,
  );
  const [doctor, setDoctor] = useState(appointment ? String(appointment.doctorId) : "");
  const [referredBy, setReferredBy] = useState("");
  const [lines, setLines] = useState<Line[]>(
    appointment && !appointment.feeBilled ? [{ key: 1, kind: "consultation", name: "Doctor's fee", quantity: "1", unitPrice: appointment.fee === null ? "" : String(appointment.fee) }] : [],
  );
  const [department, setDepartment] = useState("");
  const [term, setTerm] = useState("");
  const [isListOpen, setListOpen] = useState(false);
  const [showPackages, setShowPackages] = useState(false);
  const [discount, setDiscount] = useState<string | null>(null);
  const [isPercent, setPercent] = useState(false);
  const [discountReason, setDiscountReason] = useState("");
  const [paid, setPaid] = useState("");
  const [method, setMethod] = useState(methods[0]?.value ?? "cash");
  const [reference, setReference] = useState("");
  const [deliveryAt, setDeliveryAt] = useState<string | null>(null);
  const [note, setNote] = useState("");
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [askUnpaid, setAskUnpaid] = useState<"save" | "print" | null>(null);
  const [isPending, startTransition] = useTransition();
  const picker = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!isListOpen) return;
    const close = (event: PointerEvent) => {
      if (!picker.current?.contains(event.target as Node)) setListOpen(false);
    };
    window.addEventListener("pointerdown", close);
    return () => window.removeEventListener("pointerdown", close);
  }, [isListOpen]);

  const details = new Map(pathology.tests.map((test) => [test.id, test]));
  const testsOf = (line: Line) => (line.kind === "lab" && line.refId ? [line.refId] : line.kind === "package" ? (pathology.packages.find((item) => item.id === line.refId)?.tests ?? []).map((test) => test.id) : []);
  const accessoriesFor = (testIds: number[]) => pathology.accessories.filter((entry) => testIds.includes(entry.testId)).flatMap((entry) => entry.items);

  const main = lines.filter((line) => line.kind !== "accessory");
  const accessories = lines.filter((line) => line.kind === "accessory");
  const ordered = [...main, ...accessories];
  const chosen = new Set(main.flatMap(testsOf));
  const offered = labTests.filter((test) => !chosen.has(test.id));
  const found = searchIn(
    offered.filter((test) => !department || details.get(test.id)?.department === department),
    term,
    (test) => [test.name, details.get(test.id)?.code ?? ""],
  );
  const prescribed = appointment?.prescribed ?? [];
  const ready = offered.filter((test) => prescribed.some((item) => item.testId === test.id));
  const missing = prescribed.filter((item) => item.testId === null);

  const accessoryTotal = roundMoney(accessories.reduce((sum, line) => sum + amountOf(line), 0));
  const mainTotal = roundMoney(main.reduce((sum, line) => sum + amountOf(line), 0));
  const subtotal = roundMoney(mainTotal + accessoryTotal);
  const discounted = roundMoney(isPercent ? (subtotal * numberOf(discount ?? "")) / 100 : numberOf(discount ?? ""));
  const total = roundMoney(subtotal - discounted);
  const paying = numberOf(paid);
  const due = roundMoney(total - paying);
  const hours = Math.max(0, ...[...chosen].map((id) => details.get(id)?.reportHours ?? 0));

  const change = (lineKey: number, values: Partial<Line>) => setLines((current) => current.map((line) => (line.key === lineKey ? { ...line, ...values } : line)));

  function choosePatient(next: Patient | null) {
    setPatient(next);
    setErrors((current) => Object.fromEntries(Object.entries(current).filter(([field]) => !field.startsWith("patient"))));
  }

  function withAccessories(current: Line[], testIds: number[]) {
    const present = new Set(current.filter((line) => line.kind === "accessory").map((line) => line.refId));
    const next = [...current];
    accessoriesFor(testIds).forEach((item) => {
      if (present.has(item.id)) return;
      present.add(item.id);
      next.push({ key: nextKey(next), kind: "accessory", refId: item.id, name: item.name, quantity: "1", unitPrice: String(item.price) });
    });
    return next;
  }

  function addTests(tests: LabTest[]) {
    setLines((current) => {
      const next = [...current];
      tests.forEach((test) => next.push({ key: nextKey(next), kind: "lab", refId: test.id, name: test.name, quantity: "1", unitPrice: String(test.price) }));
      return withAccessories(next, tests.map((test) => test.id));
    });
    setTerm("");
  }

  function addPackage(item: Pathology["packages"][number]) {
    const inside = new Set(item.tests.map((test) => test.id));
    setLines((current) => {
      const next = current.filter((line) => line.kind !== "lab" || !inside.has(line.refId ?? 0));
      next.push({ key: nextKey(next), kind: "package", refId: item.id, name: item.name, quantity: "1", unitPrice: String(item.price) });
      return withAccessories(next, [...inside]);
    });
    setShowPackages(false);
  }

  const addOther = (kind: "other" | "consultation") => setLines((current) => [...current, { key: nextKey(current), kind, name: kind === "consultation" ? "Doctor's fee" : "", quantity: "1", unitPrice: "" }]);

  function remove(line: Line) {
    setLines((current) => {
      const rest = current.filter((item) => item.key !== line.key);
      const gone = accessoriesFor(testsOf(line)).map((item) => item.id);
      const needed = new Set(accessoriesFor(rest.flatMap(testsOf)).map((item) => item.id));
      return rest.filter((item) => item.kind !== "accessory" || !item.refId || !gone.includes(item.refId) || needed.has(item.refId));
    });
  }

  function check(): boolean {
    const problems: Record<string, string> = {};
    if (!patient) problems.patientName = "Choose or add a patient.";
    if (main.length === 0) problems.items = "Add at least one test.";
    ordered.forEach((line, index) => {
      if (!line.name.trim()) problems[`items.${index}.name`] = "Write what this is for.";
      else if (line.unitPrice.trim() === "") problems[`items.${index}.unitPrice`] = "Enter a price.";
    });
    if (total < 0) problems.discount = "The discount is more than the bill.";
    if (paying > total) problems.payAmount = "This is more than the bill.";
    setErrors(problems);
    const first = Object.values(problems)[0];
    if (first) toast.error(first);
    return !first;
  }

  function ask(then: "save" | "print") {
    if (!check()) return;
    if (paying === 0 && total > 0) setAskUnpaid(then);
    else save(then);
  }

  function save(then: "save" | "print") {
    if (!patient) return;
    const paper = then === "print" ? window.open("", "_blank") : null;
    const bill: NewBill = {
      requestKey: key,
      appointmentId: appointment?.id ?? null,
      doctorId: doctor && doctor !== OUTSIDE ? Number(doctor) : null,
      patientName: patient.name,
      patientPhone: patient.phone || null,
      patientAge: patient.age || null,
      patientGender: patient.gender || null,
      items: ordered.map((line) => ({
        kind: line.kind,
        name: line.name,
        quantity: numberOf(line.quantity),
        unitPrice: numberOf(line.unitPrice),
        ...(line.kind === "lab" ? { labTestId: line.refId } : {}),
        ...(line.kind === "package" ? { labPackageId: line.refId } : {}),
      })),
      discount: discounted,
      discountReason: discountReason || null,
      payAmount: paying,
      payMethod: method,
      payReference: method === "cash" ? null : reference || null,
      referredBy: doctor === OUTSIDE ? referredBy.trim() || null : null,
      deliveryAt,
      note: note.trim() || null,
    };

    startTransition(async () => {
      const result = await createBill(bill);
      setAskUnpaid(null);
      if (result.ok) {
        toast.success(result.message);
        if (paper) paper.location.href = routes.orgBillReceipt(result.id, "a4");
        router.visit(routes.orgBill(result.id), { replace: true });
        return;
      }
      paper?.close();
      setErrors(result.fieldErrors);
      toast.error(Object.values(result.fieldErrors)[0] ?? result.message);
    });
  }

  const errorOf = (line: Line) => {
    const index = ordered.indexOf(line);
    return ["name", "labTestId", "labPackageId", "quantity", "unitPrice", "kind"].map((field) => errors[`items.${index}.${field}`]).find(Boolean);
  };

  const removeButton = (line: Line) => (
    <Button size="icon" variant="danger" title="Remove" aria-label={`Remove ${line.name || "item"}`} onClick={() => remove(line)}>
      <Trash2 className="h-4 w-4" />
    </Button>
  );

  const quantityInput = (line: Line) => (
    <input type="number" min={1} step={1} inputMode="numeric" aria-label={`Quantity of ${line.name || "item"}`} value={line.quantity} onChange={(event) => change(line.key, { quantity: event.target.value })} className={`${smallInput} w-16 text-center`} />
  );

  const priceInput = (line: Line) => (
    <input type="number" min={0} step="any" inputMode="decimal" aria-label={`Price of ${line.name || "item"}`} value={line.unitPrice} onChange={(event) => change(line.key, { unitPrice: event.target.value })} className={`${smallInput} w-24 text-right`} />
  );

  return (
    <>
      <Head title="New bill · Docora" />
      <PageHeader title="New bill" crumbs={["Patient bills", "New bill"]} />
      <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-3">
        <div className="min-w-0 space-y-6 lg:col-span-2">
          <PathologyPatient patient={patient} onChange={choosePatient} errors={errors} note={appointment ? `Appointment ${appointment.reference}` : undefined} />

          {ready.length > 0 || missing.length > 0 ? (
            <div className="flex flex-wrap items-center gap-3 rounded-2xl bg-violet-50 px-5 py-4 ring-1 ring-violet-100">
              <Stethoscope className="h-5 w-5 shrink-0 text-violet-600" aria-hidden />
              <div className="min-w-0 flex-1 text-sm text-violet-900">
                <p className="font-semibold">Tests the doctor prescribed</p>
                {ready.length > 0 ? <p>{ready.map((test) => test.name).join(", ")}</p> : null}
                {missing.length > 0 ? <p className="text-violet-700">Not in your test list: {missing.map((item) => item.name).join(", ")}</p> : null}
              </div>
              {ready.length > 0 ? (
                <Button size="sm" onClick={() => addTests(ready)}>
                  <Plus className="h-3.5 w-3.5" />
                  Add tests
                </Button>
              ) : null}
            </div>
          ) : null}

          <section className={panelClass}>
            <PanelTitle title="Tests / investigations">
              <div className="flex flex-wrap items-center gap-2">
                {pathology.departments.length > 1 ? (
                  <Select aria-label="Department" value={department} onChange={(event) => setDepartment(event.target.value)} className="w-44">
                    <option value="">All departments</option>
                    {pathology.departments.map((item) => (
                      <option key={item.value} value={item.value}>
                        {item.label}
                      </option>
                    ))}
                  </Select>
                ) : null}
                {pathology.packages.length > 0 ? (
                  <Button onClick={() => setShowPackages(true)}>
                    <Package className="h-4 w-4" />
                    Packages
                  </Button>
                ) : null}
              </div>
            </PanelTitle>

            <div ref={picker} className="relative">
              <Search className="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" aria-hidden />
              <Input
                value={term}
                placeholder="Search and add tests"
                aria-label="Search and add tests"
                autoComplete="off"
                className="pl-10"
                onFocus={() => setListOpen(true)}
                onChange={(event) => {
                  setTerm(event.target.value);
                  setListOpen(true);
                }}
                onKeyDown={(event) => {
                  if (event.key === "Escape" || event.key === "Tab") setListOpen(false);
                  if (event.key !== "Enter") return;
                  event.preventDefault();
                  if (term.trim() && found[0]) addTests([found[0]]);
                }}
              />
              {isListOpen ? (
                <ul className="absolute inset-x-0 top-full z-20 mt-1 max-h-80 overflow-y-auto rounded-xl bg-white shadow-lg ring-1 ring-slate-200">
                  {found.map((test) => (
                    <li key={test.id} className="border-b border-slate-100 last:border-0">
                      <button type="button" onClick={() => addTests([test])} className="flex w-full items-center justify-between gap-4 px-4 py-2.5 text-left hover:bg-slate-50">
                        <span className="min-w-0">
                          <span className="block text-sm font-medium text-slate-900">{test.name}</span>
                          <span className="block text-xs text-slate-500">{[details.get(test.id)?.code, details.get(test.id)?.sample].filter(Boolean).join(" · ")}</span>
                        </span>
                        <span className="flex shrink-0 items-center gap-3 text-sm font-medium tabular-nums text-slate-700">
                          {formatTaka(test.price)}
                          <Plus className="h-4 w-4 text-brand-600" aria-hidden />
                        </span>
                      </button>
                    </li>
                  ))}
                  {found.length === 0 ? <li className="px-4 py-4 text-sm text-slate-500">{labTests.length === 0 ? "Your test list is empty. Add tests under Lab, Tests and prices." : "No other test found."}</li> : null}
                </ul>
              ) : null}
            </div>
            {errors.items && main.length === 0 ? <p className="mt-2 text-xs text-rose-600">{errors.items}</p> : null}

            {ordered.length > 0 ? (
              <div className="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                <table className="w-full min-w-[540px]">
                  <thead className="border-b border-slate-200 bg-slate-50">
                    <tr>
                      <th className={th}>Test</th>
                      <th className={`${th} w-24 text-center!`}>Qty</th>
                      <th className={`${th} w-32 text-right`}>Price</th>
                      <th className={`${th} w-28 text-right`}>Total</th>
                      <th className="w-14">
                        <span className="sr-only">Remove</span>
                      </th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {main.map((line) => {
                      const isFixed = line.kind === "lab" || line.kind === "package";
                      const problem = errorOf(line);
                      return (
                        <tr key={line.key}>
                          <td className={td}>
                            {isFixed ? (
                              <span className="font-medium text-slate-900">{line.name}</span>
                            ) : (
                              <input value={line.name} placeholder="What is this for?" aria-label="Item name" onChange={(event) => change(line.key, { name: event.target.value })} className={`${smallInput} w-full`} />
                            )}
                            {line.kind === "package" ? (
                              <span className="mt-1 flex flex-wrap gap-1">
                                {pathology.packages
                                  .find((item) => item.id === line.refId)
                                  ?.tests.map((test) => (
                                    <span key={test.id} className="rounded bg-brand-50 px-1.5 py-0.5 text-xs text-brand-700">
                                      {test.name}
                                    </span>
                                  ))}
                              </span>
                            ) : null}
                            {problem ? <span className="mt-1 block text-xs text-rose-600">{problem}</span> : null}
                          </td>
                          <td className={`${td} text-center`}>{isFixed ? 1 : quantityInput(line)}</td>
                          <td className={`${td} text-right tabular-nums`}>{isFixed ? formatTaka(numberOf(line.unitPrice)) : priceInput(line)}</td>
                          <td className={`${td} text-right font-semibold tabular-nums text-slate-900`}>{formatTaka(amountOf(line))}</td>
                          <td className="pr-3 text-right">{removeButton(line)}</td>
                        </tr>
                      );
                    })}
                    {accessories.length > 0 ? (
                      <tr className="bg-amber-50/70">
                        <td colSpan={5} className="px-4 py-2">
                          <span className="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-amber-700">
                            <ShoppingBag className="h-3.5 w-3.5" aria-hidden />
                            Accessories
                          </span>
                        </td>
                      </tr>
                    ) : null}
                    {accessories.map((line) => (
                      <tr key={line.key} className="bg-amber-50/30">
                        <td className={td}>
                          {line.name}
                          {errorOf(line) ? <span className="mt-1 block text-xs text-rose-600">{errorOf(line)}</span> : null}
                        </td>
                        <td className={`${td} text-center`}>{quantityInput(line)}</td>
                        <td className={`${td} text-right`}>{priceInput(line)}</td>
                        <td className={`${td} text-right font-semibold tabular-nums text-slate-900`}>{formatTaka(amountOf(line))}</td>
                        <td className="pr-3 text-right">{removeButton(line)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : (
              <p className="mt-4 rounded-xl border-2 border-dashed border-slate-200 py-10 text-center text-sm text-slate-500">Search above to add tests to this bill</p>
            )}
            <div className="mt-4 flex flex-wrap gap-2">
              <Button size="sm" variant="ghost" onClick={() => addOther("other")}>
                <Plus className="h-3.5 w-3.5" />
                Other charge
              </Button>
              {appointment?.feeBilled || main.some((line) => line.kind === "consultation") ? null : (
                <Button size="sm" variant="ghost" onClick={() => addOther("consultation")}>
                  <Plus className="h-3.5 w-3.5" />
                  Doctor&apos;s fee
                </Button>
              )}
            </div>
          </section>
        </div>

        <aside className={`${panelClass} lg:sticky lg:top-5`}>
          <PanelTitle title="Bill summary" />
          <div className="space-y-4 border-b border-dashed border-slate-300 pb-5">
            <Field label="Referred by" htmlFor="pb-doctor" error={errors.doctorId ?? errors.referredBy}>
              {appointment ? (
                <Input id="pb-doctor" value={appointment.doctorName} disabled />
              ) : (
                <Select id="pb-doctor" value={doctor} onChange={(event) => setDoctor(event.target.value)}>
                  <option value="">Self</option>
                  <option value={OUTSIDE}>A doctor outside Docora</option>
                  {doctors.map((item) => (
                    <option key={item.id} value={item.id}>
                      {item.name}
                    </option>
                  ))}
                </Select>
              )}
            </Field>
            {doctor === OUTSIDE ? <Input aria-label="Name of the doctor" placeholder="Name of the doctor" value={referredBy} onChange={(event) => setReferredBy(event.target.value)} /> : null}
            <Field label="Report delivery" htmlFor="pb-delivery" error={errors.deliveryAt} hint={deliveryAt || hours === 0 ? undefined : `${formatInvoiceTime(new Date(Date.now() + hours * HOUR).toISOString())} if you leave it empty`}>
              <DateTimePicker id="pb-delivery" mode="datetime" value={deliveryAt} onChange={setDeliveryAt} disablePast placeholder="Choose date and time" invalid={Boolean(errors.deliveryAt)} />
            </Field>
          </div>

          <div className="space-y-1 pt-3">
            <SumRow label="Subtotal" value={formatTaka(mainTotal)} />
            {accessories.length > 0 ? <SumRow label="Accessories" value={formatTaka(accessoryTotal)} tone="amber" /> : null}
            {canDiscount ? (
              discount === null ? (
                <SumRow
                  label="Discount"
                  value={
                    <button type="button" onClick={() => setDiscount("")} className="font-semibold text-brand-700 hover:underline">
                      Add
                    </button>
                  }
                />
              ) : (
                <div className="space-y-2 rounded-xl bg-slate-50 p-3">
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-sm font-medium text-slate-700">Discount</span>
                    <span className="flex items-center gap-1.5">
                      <button type="button" aria-label={isPercent ? "Percent. Change to taka" : "Taka. Change to percent"} onClick={() => setPercent(!isPercent)} className="h-9 w-9 rounded-lg bg-white text-sm font-semibold text-brand-700 ring-1 ring-slate-200 hover:bg-brand-50">
                        {isPercent ? "%" : "৳"}
                      </button>
                      <input type="number" autoFocus min={0} step="any" inputMode="decimal" aria-label="Discount" aria-invalid={Boolean(errors.discount)} value={discount} onChange={(event) => setDiscount(event.target.value)} className={`${smallInput} w-24 text-right`} />
                      <button
                        type="button"
                        onClick={() => {
                          setDiscount(null);
                          setDiscountReason("");
                        }}
                        className="text-xs font-medium text-rose-600 hover:underline"
                      >
                        Remove
                      </button>
                    </span>
                  </div>
                  <input aria-label="Reason for the discount" placeholder="Reason (optional)" value={discountReason} onChange={(event) => setDiscountReason(event.target.value)} className={`${smallInput} w-full`} />
                  {isPercent ? <p className="text-right text-xs text-slate-500">{formatTaka(-discounted)}</p> : null}
                </div>
              )
            ) : null}
            {errors.discount ? <p className="text-xs text-rose-600">{errors.discount}</p> : null}
            <SumRow label="Total payable" value={<span className="text-xl">{formatTaka(total)}</span>} strong tone="dark" className="border-t border-slate-200" />
            <div className="flex min-h-10 items-center justify-between gap-2 text-sm font-medium text-slate-700">
              <label htmlFor="pb-paid">Paid amount</label>
              <span className="flex items-center gap-1.5">
                {due > 0 && total > 0 ? (
                  <button type="button" onClick={() => setPaid(String(total))} className="text-xs font-semibold text-brand-700 hover:underline">
                    Full
                  </button>
                ) : null}
                <input id="pb-paid" type="number" min={0} step="any" inputMode="decimal" placeholder="0" value={paid} aria-invalid={Boolean(errors.payAmount)} onChange={(event) => setPaid(event.target.value)} className={`${smallInput} w-28 text-right font-semibold`} />
              </span>
            </div>
            {errors.payAmount ? <p className="text-xs text-rose-600">{errors.payAmount}</p> : null}
            {paying > 0 ? (
              <div className="space-y-2 py-2">
                <p className="text-sm font-medium text-slate-700">Payment method</p>
                <Segments label="Payment method" options={methods} value={method} onChange={setMethod} />
                {method === "cash" ? null : <input aria-label="Transaction ID" placeholder="Transaction ID (optional)" value={reference} onChange={(event) => setReference(event.target.value)} className={`${smallInput} w-full`} />}
                {errors.payMethod || errors.payReference ? <p className="text-xs text-rose-600">{errors.payMethod ?? errors.payReference}</p> : null}
              </div>
            ) : null}
            <SumRow label="Due amount" value={formatTaka(due)} strong tone={due > 0 ? "red" : "green"} />
          </div>

          <label htmlFor="pb-note" className="mb-1.5 mt-3 block text-sm font-medium text-slate-700">
            Notes
          </label>
          <Textarea id="pb-note" rows={2} maxLength={255} value={note} onChange={(event) => setNote(event.target.value)} />
          <div className="mt-4 grid grid-cols-[1fr_auto] gap-3">
            <Button variant="secondary" disabled={isPending} onClick={() => ask("save")}>
              Save
            </Button>
            <Button disabled={isPending} onClick={() => ask("print")}>
              {isPending ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <Printer className="h-4 w-4" />}
              Save and print
            </Button>
          </div>
        </aside>
      </div>

      <Modal open={showPackages} onClose={() => setShowPackages(false)} title="Packages" description="One price for several tests." className="max-w-2xl">
        <div className="grid max-h-[65vh] gap-4 overflow-y-auto p-6 sm:grid-cols-2 sm:px-8">
          {pathology.packages.map((item) => {
            const isTaken = main.some((line) => line.kind === "package" && testsOf(line).some((id) => item.tests.some((test) => test.id === id)));
            return (
              <button
                key={item.id}
                type="button"
                disabled={isTaken}
                onClick={() => addPackage(item)}
                className="flex flex-col rounded-2xl border border-slate-200 bg-white p-4 text-left transition-colors hover:border-brand-500 hover:bg-brand-50/40 disabled:cursor-not-allowed disabled:opacity-50"
              >
                <span className="font-semibold text-slate-900">{item.name}</span>
                <span className="mt-2 flex flex-wrap gap-1">
                  {item.tests.slice(0, 3).map((test) => (
                    <span key={test.id} className="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600">
                      {test.name}
                    </span>
                  ))}
                  {item.tests.length > 3 ? <span className="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600">+{item.tests.length - 3} more</span> : null}
                </span>
                <span className="mt-auto flex w-full items-center justify-between pt-4">
                  <span className="text-lg font-bold tabular-nums text-brand-700">{formatTaka(item.price)}</span>
                  {isTaken ? <span className="text-xs text-slate-600">Tests already on the bill</span> : <Plus className="h-5 w-5 text-brand-600" aria-hidden />}
                </span>
              </button>
            );
          })}
        </div>
      </Modal>
      <ConfirmDialog
        open={askUnpaid !== null}
        title="Save the bill without payment?"
        description={`${formatTaka(total)} stays due. You can take the payment later.`}
        confirmLabel="Save bill"
        pending={isPending}
        onConfirm={() => askUnpaid && save(askUnpaid)}
        onCancel={() => setAskUnpaid(null)}
      />
    </>
  );
}
