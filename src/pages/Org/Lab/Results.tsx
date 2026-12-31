import { Head, Link, router } from "@inertiajs/react";
import { CircleCheck, Eye, LoaderCircle, Printer, RotateCcw, Send, Trash2 } from "lucide-react";
import { Fragment, useEffect, useState, useTransition, type KeyboardEvent } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { Notice } from "@/components/offline/notice";
import { panelClass, smallInput, td, th } from "@/components/org/pathology-ui";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Field, Input, Textarea } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { formatInvoiceTime } from "@/lib/billing";
import { correctReport, discardResults, labStage, returnResults, saveResults, type LabReportStatus, type LabRow, type ReportStep } from "@/lib/lab";
import { flagFor, isNumberResult, type ResultFlag, type ResultRow } from "@/lib/lab-results";
import { toastAction } from "@/lib/toast";
import { capitalize, cn } from "@/lib/utils";

interface Row extends ResultRow {
  parameterId: number;
  section: string | null;
  name: string;
  unit: string | null;
  choices: string[];
  value: string;
  reference: string | null;
  flag: ResultFlag | "auto" | null;
  note: string;
}

interface Report {
  kind: "values" | "text" | "file";
  status: LabReportStatus | null;
  version: number;
  sample: string | null;
  findings: string | null;
  impression: string | null;
  note: string | null;
  returnedReason: string | null;
  enteredBy: string | null;
  enteredAt: string | null;
  releasedBy: string | null;
  releasedAt: string | null;
  signatories: string[];
  corrections: { reason: string; by: string | null; at: string }[];
}

interface Screen {
  order: LabRow & { patientAge: string | null; patientGender: string | null; referredBy: string | null; deliveryAt: string | null };
  report: Report;
  rows: Row[];
  removed: string[];
  signatories: { id: number; name: string; designation: string | null }[];
  canRelease: boolean;
}

const flagLabel: Record<ResultFlag, string> = { normal: "Normal", low: "Low", high: "High", abnormal: "Abnormal" };

export default function OrgLabResults(props: Record<keyof Screen, unknown>) {
  const { order, report, rows, removed, signatories, canRelease } = camel<Screen>({
    order: props.order,
    report: props.report,
    rows: props.rows,
    removed: props.removed,
    signatories: props.signatories,
    canRelease: props.canRelease,
  });

  return (
    <>
      <Head title={`${order.name} · Docora`} />
      <PageHeader title={order.name} crumbs={["Lab", order.billNumber, order.name]} />
      <ResultForm key={report.version} order={order} report={report} rows={rows} removed={removed} signatories={signatories} canRelease={canRelease} />
    </>
  );
}

function ResultForm({ order, report, rows: given, removed, signatories, canRelease }: Screen) {
  const [rows, setRows] = useState(given);
  const [sample, setSample] = useState(report.sample ?? "");
  const [findings, setFindings] = useState(report.findings ?? "");
  const [impression, setImpression] = useState(report.impression ?? "");
  const [note, setNote] = useState(report.note ?? "");
  const [signers, setSigners] = useState(signatories.map((person) => person.id).slice(0, signatories.length === 1 ? 1 : 0));
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isChanged, setChanged] = useState(false);
  const [reasonFor, setReasonFor] = useState<"return" | "correct" | null>(null);
  const [reason, setReason] = useState("");
  const [confirming, setConfirming] = useState<"release" | "discard" | null>(null);
  const [isPending, startTransition] = useTransition();
  const isReleased = report.status === "released";
  const hasNotes = rows.some((row) => row.note);
  const [showNotes, setShowNotes] = useState(hasNotes);
  const entered = rows.filter((row) => row.value.trim()).length;
  const stage = labStage(order);

  useEffect(() => {
    if (!isChanged) return;
    const warn = (event: BeforeUnloadEvent) => event.preventDefault();
    window.addEventListener("beforeunload", warn);
    const stop = router.on("before", (event) => {
      const { visit } = event.detail;
      if (visit.method === "get" && visit.url.pathname !== window.location.pathname) return window.confirm("Leave without saving the results?");
    });
    return () => {
      window.removeEventListener("beforeunload", warn);
      stop();
    };
  }, [isChanged]);

  const change = (id: number, values: Partial<Row>) => {
    setChanged(true);
    setRows((current) => current.map((row) => (row.parameterId === id ? { ...row, ...values } : row)));
  };

  function edit(apply: () => void) {
    setChanged(true);
    apply();
  }

  function run(step: ReportStep) {
    startTransition(async () => {
      const result = await toastAction(
        saveResults(order.id, step, {
          version: report.version,
          sample,
          note,
          findings,
          impression,
          results: rows.map((row) => ({ parameterId: row.parameterId, value: row.value, reference: row.reference, flag: row.flag ?? "auto", note: row.note })),
          signatoryIds: step === "release" ? signers : [],
        }),
        "Saving…",
      );
      setConfirming(null);
      if (result.ok) setChanged(false);
      setErrors(result.ok ? {} : result.fieldErrors);
    });
  }

  function sendReason() {
    startTransition(async () => {
      const result = await toastAction(reasonFor === "return" ? returnResults(order.id, report.version, reason) : correctReport(order.id, reason), "Saving…");
      if (result.ok) setReasonFor(null);
      setErrors(result.ok ? {} : result.fieldErrors);
    });
  }

  function discard() {
    startTransition(async () => {
      const result = await toastAction(discardResults(order.id), "Saving…");
      setConfirming(null);
      if (result.ok) {
        setChanged(false);
        router.visit(routes.orgLabBill(order.billId));
      }
    });
  }

  function next(event: KeyboardEvent<HTMLElement>) {
    if (event.key !== "Enter") return;
    event.preventDefault();
    const fields = [...document.querySelectorAll<HTMLElement>("[data-result]")];
    fields[fields.indexOf(event.currentTarget) + 1]?.focus();
  }

  const about: [string, string | null][] = [
    ["Patient", order.patientName],
    ["Age and gender", [order.patientAge, order.patientGender ? capitalize(order.patientGender) : "Gender not given"].filter(Boolean).join(", ")],
    ["Referred by", order.doctorName ?? order.referredBy],
    ["Report delivery", order.deliveryAt ? formatInvoiceTime(order.deliveryAt) : null],
  ];

  return (
    <div className="max-w-5xl space-y-6">
      <section className={panelClass}>
        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
          <Link href={routes.orgLabBill(order.billId)} className="rounded-md bg-brand-50 px-2 py-1 font-mono text-xs font-semibold text-brand-700 hover:underline">
            {order.billNumber}
          </Link>
          <div className="flex items-center gap-2">
            <Badge tone={stage.tone}>{stage.label}</Badge>
            {report.status ? (
              <a href={routes.orgLabPrint(order.id)} target="_blank" rel="noreferrer" className={buttonStyles({ variant: "secondary", size: "sm" })}>
                {isReleased ? <Printer className="h-3.5 w-3.5" /> : <Eye className="h-3.5 w-3.5" />}
                {isReleased ? "Print" : "Preview"}
              </a>
            ) : null}
          </div>
        </div>
        <dl className="grid gap-4 rounded-xl border border-brand-100 bg-brand-50/60 p-4 sm:grid-cols-2 lg:grid-cols-4">
          {about
            .filter(([, value]) => value)
            .map(([label, value]) => (
              <div key={label}>
                <dt className="text-xs font-medium text-slate-500">{label}</dt>
                <dd className="mt-0.5 text-sm font-semibold text-slate-900">{value}</dd>
              </div>
            ))}
        </dl>
        {report.enteredBy ? (
          <p className="mt-3 text-xs text-slate-500">
            Entered by {report.enteredBy}
            {report.enteredAt ? `, ${formatInvoiceTime(report.enteredAt)}` : ""}
            {report.releasedBy ? `. Released by ${report.releasedBy}${report.releasedAt ? `, ${formatInvoiceTime(report.releasedAt)}` : ""}` : ""}
          </p>
        ) : null}
      </section>

      {report.returnedReason && !isReleased ? <Notice tone="warning">Sent back to you: {report.returnedReason}</Notice> : null}
      {report.corrections.length > 0 ? (
        <Notice tone="warning">
          {isReleased ? "Corrected" : "Open for correction. The patient and the doctor cannot see it until you release it again"}. Reason: {report.corrections.at(-1)?.reason}
        </Notice>
      ) : null}
      {removed.length > 0 ? <Notice tone="problem">These results are no longer part of the test and go away when you save: {removed.join(", ")}</Notice> : null}

      <fieldset disabled={isReleased || isPending} className="min-w-0 space-y-6">
        {report.kind === "values" ? (
          <section className={panelClass}>
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
              <h2 className="font-semibold text-slate-900">
                Results{" "}
                <span className="font-normal text-slate-500">
                  {entered} of {rows.length}
                </span>
              </h2>
              {isReleased || hasNotes ? null : (
                <Button size="sm" variant="ghost" onClick={() => setShowNotes(!showNotes)}>
                  {showNotes ? "Hide notes" : "Add notes to lines"}
                </Button>
              )}
            </div>
            <div className="overflow-x-auto rounded-xl border border-slate-200">
              <table className="w-full min-w-[680px]">
                <thead className="border-b border-slate-200 bg-slate-50">
                  <tr>
                    <th className={th}>Test</th>
                    <th className={th}>Result</th>
                    <th className={th}>Unit</th>
                    <th className={th}>Normal range</th>
                    <th className={th}>Flag</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {rows.map((row, index) => {
                    const auto = isReleased ? row.flag : flagFor(row, row.value, row.reference ?? "");
                    const flag = row.flag && row.flag !== "auto" ? row.flag : auto;
                    const isOff = Boolean(flag && flag !== "normal" && flag !== "auto" && row.value.trim());
                    const isWrong = !isReleased && row.kind === "number" && row.value.trim() !== "" && !isNumberResult(row.value);
                    const problem = errors[`results.${index}.value`] ?? (isWrong ? "Write a number, such as 9.8 or <5." : undefined);
                    const valueClass = cn(smallInput, "w-40", isOff && "border-rose-300! bg-rose-50! font-bold text-rose-700!");
                    return (
                      <Fragment key={`${row.parameterId}-${index}`}>
                        {row.section && row.section !== rows[index - 1]?.section ? (
                          <tr className="bg-brand-50/50">
                            <td colSpan={5} className="px-4 py-2 text-xs font-semibold text-brand-800">
                              {row.section}
                            </td>
                          </tr>
                        ) : null}
                        <tr>
                          <td className={`${td} font-medium text-slate-900`}>{row.name}</td>
                          <td className={td}>
                            {isReleased ? (
                              <span className={cn("font-semibold", isOff ? "text-rose-700" : "text-slate-900")}>{row.value}</span>
                            ) : (
                              <>
                                <input
                                  data-result
                                  value={row.value}
                                  list={row.kind === "choice" ? `choices-${row.parameterId}` : undefined}
                                  inputMode={row.kind === "number" ? "decimal" : undefined}
                                  autoComplete="off"
                                  aria-label={`Result of ${row.name}`}
                                  aria-invalid={Boolean(problem)}
                                  onChange={(event) => change(row.parameterId, { value: event.target.value })}
                                  onKeyDown={next}
                                  className={valueClass}
                                />
                                {row.kind === "choice" ? (
                                  <datalist id={`choices-${row.parameterId}`}>
                                    {row.choices.map((choice) => (
                                      <option key={choice} value={choice} />
                                    ))}
                                  </datalist>
                                ) : null}
                              </>
                            )}
                            {problem ? <span className="mt-1 block text-xs text-rose-600">{problem}</span> : null}
                            {showNotes && !isReleased ? <input value={row.note} placeholder="Note" aria-label={`Note for ${row.name}`} onChange={(event) => change(row.parameterId, { note: event.target.value })} className={`${smallInput} mt-1.5 block w-40`} /> : null}
                            {isReleased && row.note ? <span className="mt-1 block text-xs text-slate-500">{row.note}</span> : null}
                          </td>
                          <td className={td}>{row.unit}</td>
                          <td className={td}>
                            {isReleased ? row.reference : <input value={row.reference ?? ""} aria-label={`Normal range of ${row.name}`} onChange={(event) => change(row.parameterId, { reference: event.target.value })} className={`${smallInput} w-40`} />}
                          </td>
                          <td className={td}>
                            {isReleased ? (
                              flag && flag !== "auto" ? flagLabel[flag] : ""
                            ) : (
                              <select value={row.flag ?? "auto"} aria-label={`Flag of ${row.name}`} onChange={(event) => change(row.parameterId, { flag: event.target.value as Row["flag"] })} className={cn(smallInput, "w-32", isOff && "font-semibold text-rose-700!")}>
                                <option value="auto">{auto && auto !== "auto" ? flagLabel[auto] : "No flag"}</option>
                                {(Object.keys(flagLabel) as ResultFlag[])
                                  .filter((key) => key !== auto || row.flag === key)
                                  .map((key) => (
                                    <option key={key} value={key}>
                                      {row.flag === key ? `${flagLabel[key]} (chosen)` : `Set ${flagLabel[key].toLowerCase()}`}
                                    </option>
                                  ))}
                              </select>
                            )}
                          </td>
                        </tr>
                      </Fragment>
                    );
                  })}
                </tbody>
              </table>
              {rows.length === 0 ? <p className="px-4 py-8 text-center text-sm text-slate-500">This test has no result lines. Add them under Tests and prices.</p> : null}
            </div>
          </section>
        ) : (
          <section className={`${panelClass} space-y-4`}>
            <Field label="Findings" htmlFor="r-findings">
              <Textarea id="r-findings" rows={14} value={findings} onChange={(event) => edit(() => setFindings(event.target.value))} />
            </Field>
            <Field label="Impression" htmlFor="r-impression">
              <Textarea id="r-impression" rows={3} value={impression} onChange={(event) => edit(() => setImpression(event.target.value))} />
            </Field>
          </section>
        )}

        <section className={`${panelClass} grid gap-4 sm:grid-cols-2`}>
          <Field label="Sample" htmlFor="r-sample" error={errors.sample}>
            <Input id="r-sample" value={sample} onChange={(event) => edit(() => setSample(event.target.value))} />
          </Field>
          <Field label="Note on the report" htmlFor="r-note" error={errors.note}>
            <Textarea id="r-note" rows={2} value={note} onChange={(event) => edit(() => setNote(event.target.value))} />
          </Field>
          {isReleased ? (
            report.signatories.length > 0 ? <p className="text-sm text-slate-600 sm:col-span-2">Signed by {report.signatories.join(", ")}</p> : null
          ) : canRelease ? (
            <div className="sm:col-span-2">
              <p className="mb-2 text-sm font-medium text-slate-700">Signatures on the report</p>
              {signatories.length === 0 ? (
                <p className="text-sm text-slate-500">No signatures yet. Add them under Tests and prices, Printing.</p>
              ) : (
                <div className="flex flex-wrap gap-2">
                  {signatories.map((person) => (
                    <label key={person.id} className={cn("flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm", signers.includes(person.id) ? "border-brand-500 bg-brand-50 text-brand-800" : "border-slate-200 text-slate-700")}>
                      <input
                        type="checkbox"
                        className="h-4 w-4 rounded border-slate-300 text-brand-600"
                        checked={signers.includes(person.id)}
                        onChange={(event) => setSigners(event.target.checked ? [...signers, person.id] : signers.filter((id) => id !== person.id))}
                      />
                      {person.name}
                    </label>
                  ))}
                </div>
              )}
              {errors.signatoryIds ? <p className="mt-2 text-xs text-rose-600">{errors.signatoryIds}</p> : null}
            </div>
          ) : null}
        </section>
      </fieldset>

      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap gap-2">
          {report.status && !isReleased && report.corrections.length === 0 ? (
            <Button variant="danger" disabled={isPending} onClick={() => setConfirming("discard")}>
              <Trash2 className="h-4 w-4" />
              Throw away
            </Button>
          ) : null}
        </div>
        <div className="flex flex-wrap gap-2">
          {isReleased ? (
            canRelease ? (
              <Button
                variant="secondary"
                onClick={() => {
                  setReason("");
                  setReasonFor("correct");
                }}
              >
                <RotateCcw className="h-4 w-4" />
                Correct this report
              </Button>
            ) : null
          ) : (
            <>
              {report.status === "submitted" && canRelease ? (
                <Button
                  variant="secondary"
                  disabled={isPending}
                  onClick={() => {
                    setReason("");
                    setReasonFor("return");
                  }}
                >
                  <RotateCcw className="h-4 w-4" />
                  Send back
                </Button>
              ) : (
                <Button variant="secondary" disabled={isPending} onClick={() => run("draft")}>
                  Save draft
                </Button>
              )}
              {report.status === "submitted" && canRelease ? null : (
                <Button variant={canRelease ? "secondary" : "primary"} disabled={isPending} onClick={() => run("submit")}>
                  <Send className="h-4 w-4" />
                  Send for checking
                </Button>
              )}
              {canRelease ? (
                <Button disabled={isPending} onClick={() => setConfirming("release")}>
                  {isPending ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <CircleCheck className="h-4 w-4" />}
                  Release report
                </Button>
              ) : null}
            </>
          )}
        </div>
      </div>

      <ConfirmDialog
        open={confirming !== null}
        title={confirming === "discard" ? "Throw away these results?" : "Release this report?"}
        description={confirming === "discard" ? "The typed results are deleted. The test goes back to waiting for results." : `The patient${order.doctorName ? " and the doctor" : ""} can see it right away.${report.kind === "values" && entered < rows.length ? ` ${rows.length - entered} lines have no result and will not be printed.` : ""}`}
        confirmLabel={confirming === "discard" ? "Throw away" : "Release report"}
        destructive={confirming === "discard"}
        pending={isPending}
        onConfirm={() => (confirming === "discard" ? discard() : run("release"))}
        onCancel={() => setConfirming(null)}
      />
      <FormModal
        open={reasonFor !== null}
        onClose={() => setReasonFor(null)}
        title={reasonFor === "return" ? "Send back to the lab" : "Correct this report"}
        description={reasonFor === "return" ? "The lab sees your reason." : "The patient and the doctor cannot see the report until you release it again. The old one is kept on record."}
        submitLabel={reasonFor === "return" ? "Send back" : "Open for correction"}
        pending={isPending}
        onSubmit={sendReason}
        className="max-w-md"
      >
        <Field label="Reason" htmlFor="r-reason" error={errors.reason}>
          <Input id="r-reason" autoFocus value={reason} onChange={(event) => setReason(event.target.value)} />
        </Field>
      </FormModal>
    </div>
  );
}
