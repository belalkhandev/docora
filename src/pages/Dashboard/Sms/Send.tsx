import { Head, Link } from "@inertiajs/react";
import { Search, Upload } from "lucide-react";
import { useMemo, useRef, useState, useTransition, type ChangeEvent, type FormEvent } from "react";
import { sendSms } from "@/actions/sms";
import { PageHeader } from "@/components/layout/page-header";
import { SmsMenu } from "@/components/sms/sms-menu";
import { LowBalanceNotice } from "@/components/sms/sms-parts";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select, Textarea } from "@/components/ui/field";
import { fillSms, formatTaka, isUnicodeSms, normalizeSmsNumber, parseSmsNumbers, smsCost, smsLength, smsSegments } from "@/lib/sms";
import { useSmsPanel } from "@/lib/sms-paths";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";
import type { SmsAccount, SmsCustomTemplate } from "@/types/sms";

interface Patient {
  id: number;
  name: string;
  phone: string;
  code: string;
}

interface Props {
  account: SmsAccount;
  patients: Patient[];
  templates: SmsCustomTemplate[];
  doctorName: string;
  maxRecipients: number;
}

const VISIBLE = 200;
const MAX_FILE_BYTES = 1024 * 1024;
const INVALID_SHOWN = 8;

export default function SmsSend({ account, patients, templates, doctorName, maxRecipients }: Props) {
  const { isOrganization, paths, suffix } = useSmsPanel();
  const [selected, setSelected] = useState<number[]>([]);
  const [search, setSearch] = useState("");
  const [numbers, setNumbers] = useState("");
  const [fileError, setFileError] = useState("");
  const fileInput = useRef<HTMLInputElement>(null);
  const [template, setTemplate] = useState("");
  const [body, setBody] = useState("");
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};
  const rate = account.rates[account.type];

  const matches = useMemo(() => {
    const term = search.trim().toLowerCase();
    if (!term) return patients;
    return patients.filter((patient) => `${patient.name} ${patient.phone} ${patient.code}`.toLowerCase().includes(term));
  }, [patients, search]);
  const visible = matches.slice(0, VISIBLE);

  const chosen = useMemo(() => {
    const phones = new Set<string>();
    return patients.filter((patient) => {
      const key = normalizeSmsNumber(patient.phone) ?? patient.phone;
      if (!selected.includes(patient.id) || phones.has(key)) return false;
      phones.add(key);
      return true;
    });
  }, [patients, selected]);

  const parsed = useMemo(() => parseSmsNumbers(numbers), [numbers]);

  const extras = useMemo(() => {
    const taken = new Set(chosen.map((patient) => normalizeSmsNumber(patient.phone) ?? patient.phone));
    const names = new Map<string, string>();
    for (const patient of patients) {
      const key = normalizeSmsNumber(patient.phone);
      if (key && !names.has(key)) names.set(key, patient.name);
    }
    return parsed.valid
      .filter((number) => !taken.has(number))
      .map((number) => ({
        phone: number,
        name: names.get(number) ?? "",
      }));
  }, [chosen, parsed, patients]);

  const recipients = useMemo(
    () => [
      ...chosen.map((patient) => ({
        phone: patient.phone,
        name: patient.name,
      })),
      ...extras,
    ],
    [chosen, extras],
  );
  const duplicates = parsed.duplicates + parsed.valid.length - extras.length;
  const count = recipients.length;
  const over = count > maxRecipients;

  const total = useMemo(
    () =>
      Math.round(
        recipients.reduce(
          (sum, recipient) =>
            sum +
            smsCost(
              fillSms(body, {
                patient: recipient.name,
                doctor: doctorName,
              }),
              rate,
            ),
          0,
        ) * 100,
      ) / 100,
    [recipients, body, doctorName, rate],
  );
  const preview = fillSms(body, {
    patient: recipients[0]?.name || "Patient name",
    doctor: doctorName,
  });
  const length = smsLength(preview);
  const parts = smsSegments(preview);
  const unicode = isUnicodeSms(preview);
  const partSize = unicode ? (parts > 1 ? 67 : 70) : parts > 1 ? 153 : 160;
  const empty = account.balance <= 0;
  const short = !empty && total > account.balance;
  const full = count >= maxRecipients;

  const toggle = (id: number) => setSelected((current) => (current.includes(id) ? current.filter((item) => item !== id) : full ? current : [...current, id]));

  async function handleFile(event: ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0];
    event.target.value = "";
    if (!file) return;
    if (!/\.(csv|txt)$/i.test(file.name)) {
      setFileError("Choose a .csv or .txt file.");
      return;
    }
    if (file.size > MAX_FILE_BYTES) {
      setFileError("The file is larger than 1 MB.");
      return;
    }
    const text = await file.text();
    setFileError(/\d/.test(text) ? "" : "No mobile number was found in the file.");
    setNumbers((current) => (current.trim() ? `${current.trim()}\n${text.trim()}` : text.trim()));
  }

  function dropInvalid() {
    setNumbers(parsed.valid.join("\n"));
  }

  function pickTemplate(value: string) {
    setTemplate(value);
    const found = templates.find((item) => String(item.id) === value);
    if (found) setBody(found.body);
  }

  function insert(variable: string) {
    setBody((current) => `${current}${current && !current.endsWith(" ") ? " " : ""}{${variable}}`);
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!window.confirm(`Send this SMS to ${count.toLocaleString("en")} ${count === 1 ? "number" : "numbers"} for ${formatTaka(total)}?`)) return;
    startTransition(async () => {
      const response = await toastAction(
        sendSms(
          paths.send,
          chosen.map((patient) => patient.id),
          extras.map((extra) => extra.phone),
          body.trim(),
          count,
        ),
        "Sending SMS…",
      );
      setResult(response);
      if (response.ok) {
        setSelected([]);
        setNumbers("");
        setBody("");
        setTemplate("");
      }
    });
  }

  return (
    <>
      <Head title={`Send SMS · ${suffix}`} />
      <PageHeader title="Send SMS" actions={<SmsMenu />} />
      <form onSubmit={handleSubmit} className="space-y-5">
        <LowBalanceNotice account={account} />
        <div className="grid gap-5 lg:grid-cols-2 lg:items-start">
          <div className="space-y-5">
            <Card>
              <CardHeader
                title="Patients"
                description={`${chosen.length.toLocaleString("en")} selected. Only patients with a mobile number are listed.`}
                action={
                  selected.length > 0 ? (
                    <Button variant="ghost" size="sm" onClick={() => setSelected([])}>
                      Clear
                    </Button>
                  ) : null
                }
              />
              <CardBody className="space-y-3">
                <div className="relative">
                  <Search className="pointer-events-none absolute left-3 top-3 h-4 w-4 text-slate-400" />
                  <Input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder={isOrganization ? "Search by name, mobile or booking reference" : "Search by name, mobile or patient ID"}
                    aria-label="Search patients"
                    className="pl-9"
                  />
                </div>
                {errors.patientIds ? <p className="text-xs text-rose-600">{errors.patientIds}</p> : null}
                {patients.length === 0 ? (
                  <p className="rounded-md bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                    No patient with a mobile number yet. {isOrganization ? "Patients of the appointments you manage are listed here." : "Patients are added when you write a prescription."}
                  </p>
                ) : (
                  <ul className="max-h-[26rem] divide-y divide-slate-100 overflow-y-auto rounded-md border border-slate-200">
                    {visible.map((patient) => {
                      const checked = selected.includes(patient.id);
                      return (
                        <li key={patient.id}>
                          <label className="flex cursor-pointer items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                            <input
                              type="checkbox"
                              checked={checked}
                              disabled={!checked && full}
                              onChange={() => toggle(patient.id)}
                              className="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                            />
                            <span className="min-w-0 flex-1">
                              <span className="block truncate text-sm font-medium text-slate-900">{patient.name}</span>
                              <span className="block text-xs text-slate-500">
                                {patient.phone} · {patient.code}
                              </span>
                            </span>
                          </label>
                        </li>
                      );
                    })}
                    {visible.length === 0 ? <li className="px-4 py-6 text-center text-sm text-slate-500">No patient matches your search.</li> : null}
                  </ul>
                )}
                {matches.length > VISIBLE ? (
                  <p className="text-xs text-slate-500">
                    Showing {VISIBLE} of {matches.length.toLocaleString("en")}. Search to narrow the list.
                  </p>
                ) : null}
              </CardBody>
            </Card>

            <Card>
              <CardHeader
                title="Other numbers"
                description="Type or paste Bangladesh mobile numbers separated by commas, spaces or new lines, or upload a .csv or .txt file."
                action={
                  <>
                    <input
                      ref={fileInput}
                      type="file"
                      accept=".csv,.txt,text/csv,text/plain"
                      onChange={handleFile}
                      className="hidden"
                      aria-label="Upload numbers file"
                    />
                    <Button variant="secondary" size="sm" onClick={() => fileInput.current?.click()}>
                      <Upload className="h-4 w-4" />
                      Upload file
                    </Button>
                  </>
                }
              />
              <CardBody className="space-y-3">
                <Field label="Mobile numbers" htmlFor="sms-numbers" error={errors.numbers || fileError || undefined}>
                  <Textarea
                    id="sms-numbers"
                    rows={5}
                    value={numbers}
                    onChange={(event) => setNumbers(event.target.value)}
                    placeholder={"01711111111, 01822222222\n01933333333"}
                    aria-invalid={Boolean(errors.numbers) || parsed.invalid.length > 0}
                    className="font-mono text-sm"
                  />
                </Field>
                <dl className="grid grid-cols-3 gap-3 text-sm">
                  <div className="rounded-md bg-slate-50 px-3 py-2.5">
                    <dt className="text-xs text-slate-500">Valid</dt>
                    <dd className="font-semibold tabular-nums text-emerald-700">{extras.length.toLocaleString("en")}</dd>
                  </div>
                  <div className="rounded-md bg-slate-50 px-3 py-2.5">
                    <dt className="text-xs text-slate-500">Invalid</dt>
                    <dd className={`font-semibold tabular-nums ${parsed.invalid.length > 0 ? "text-rose-600" : "text-slate-900"}`}>
                      {parsed.invalid.length.toLocaleString("en")}
                    </dd>
                  </div>
                  <div className="rounded-md bg-slate-50 px-3 py-2.5">
                    <dt className="text-xs text-slate-500">Duplicate</dt>
                    <dd className="font-semibold tabular-nums text-slate-900">{duplicates.toLocaleString("en")}</dd>
                  </div>
                </dl>
                {parsed.invalid.length > 0 ? (
                  <div className="flex flex-wrap items-start justify-between gap-3 rounded-md bg-rose-50 px-4 py-3">
                    <p className="min-w-0 flex-1 break-words text-xs text-rose-700">
                      Not valid and will be skipped: {parsed.invalid.slice(0, INVALID_SHOWN).join(", ")}
                      {parsed.invalid.length > INVALID_SHOWN ? ` and ${(parsed.invalid.length - INVALID_SHOWN).toLocaleString("en")} more` : ""}
                    </p>
                    <Button variant="secondary" size="sm" onClick={dropInvalid}>
                      Remove invalid
                    </Button>
                  </div>
                ) : null}
                <p className="text-xs text-slate-500">
                  Duplicates and numbers of patients you already selected are sent only once. {"{patient}"} stays empty for a number that is not in your patient
                  list.
                </p>
              </CardBody>
            </Card>
          </div>

          <Card>
            <CardHeader title="Message" description={`Balance ${formatTaka(account.balance)} · ${formatTaka(rate)} per SMS part`} />
            <CardBody className="space-y-4">
              {templates.length > 0 ? (
                <Field label="Start from a template" htmlFor="sms-template">
                  <Select id="sms-template" value={template} onChange={(event) => pickTemplate(event.target.value)}>
                    <option value="">Write a new message</option>
                    {templates.map((item) => (
                      <option key={item.id} value={item.id}>
                        {item.name}
                      </option>
                    ))}
                  </Select>
                </Field>
              ) : (
                <p className="text-xs text-slate-500">
                  Save messages you send often as templates in{" "}
                  <Link href={paths.settings} className="font-medium text-brand-700 hover:underline">
                    SMS settings
                  </Link>
                  .
                </p>
              )}
              <Field label="Text" htmlFor="sms-body" error={errors.body}>
                <Textarea
                  id="sms-body"
                  rows={6}
                  maxLength={1000}
                  required
                  value={body}
                  onChange={(event) => setBody(event.target.value)}
                  aria-invalid={Boolean(errors.body)}
                />
              </Field>
              <p aria-live="polite" className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-xs text-slate-500">
                <span>
                  <span className="font-semibold tabular-nums text-slate-800">
                    {length.toLocaleString("en")} / {(Math.max(parts, 1) * partSize).toLocaleString("en")}
                  </span>{" "}
                  characters ·{" "}
                  <span className={`font-semibold tabular-nums ${parts > 1 ? "text-amber-700" : "text-slate-800"}`}>
                    {parts} SMS {parts === 1 ? "part" : "parts"}
                  </span>
                </span>
                <span>
                  {unicode
                    ? "Bangla or special characters: 70 per SMS, 67 per part when longer"
                    : "English only: 160 per SMS, 153 per part when longer"}
                </span>
              </p>
              <div className="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                Insert:
                {["patient", "doctor"].map((variable) => (
                  <Button key={variable} variant="secondary" size="sm" onClick={() => insert(variable)}>
                    {`{${variable}}`}
                  </Button>
                ))}
              </div>
              {body.trim() ? (
                <div className="rounded-md bg-slate-50 px-4 py-3">
                  <p className="text-xs font-semibold text-slate-500">Preview</p>
                  <p className="mt-1 whitespace-pre-line break-words text-sm text-slate-800">{preview}</p>
                </div>
              ) : null}
              <dl className="grid grid-cols-3 gap-3 text-sm">
                <div className="rounded-md bg-slate-50 px-3 py-2.5">
                  <dt className="text-xs text-slate-500">Recipients</dt>
                  <dd className={`font-semibold tabular-nums ${over ? "text-rose-600" : "text-slate-900"}`}>
                    {count.toLocaleString("en")} / {maxRecipients.toLocaleString("en")}
                  </dd>
                </div>
                <div className="rounded-md bg-slate-50 px-3 py-2.5">
                  <dt className="text-xs text-slate-500">Parts each</dt>
                  <dd className="font-semibold tabular-nums text-slate-900">{parts}</dd>
                </div>
                <div className="rounded-md bg-slate-50 px-3 py-2.5">
                  <dt className="text-xs text-slate-500">Total cost</dt>
                  <dd className="font-semibold tabular-nums text-slate-900">{formatTaka(total)}</dd>
                </div>
              </dl>
              {over ? (
                <p role="alert" className="text-sm text-rose-600">
                  You can send to at most {maxRecipients.toLocaleString("en")} numbers at a time. Remove {(count - maxRecipients).toLocaleString("en")} to
                  continue.
                </p>
              ) : null}
              {empty ? (
                <p role="alert" className="text-sm text-rose-600">
                  Your SMS balance is {formatTaka(account.balance)}, so nothing can be sent.{" "}
                  <Link href={paths.buy} className="font-semibold underline">
                    Buy SMS
                  </Link>
                </p>
              ) : null}
              {short ? (
                <p role="alert" className="text-sm text-rose-600">
                  This costs {formatTaka(total)} but your balance is {formatTaka(account.balance)}.{" "}
                  <Link href={paths.buy} className="font-semibold underline">
                    Buy SMS
                  </Link>
                </p>
              ) : null}
              <Button type="submit" disabled={isPending || !account.enabled || count === 0 || over || !body.trim() || empty || short} className="w-full">
                Send SMS
              </Button>
            </CardBody>
          </Card>
        </div>
      </form>
    </>
  );
}
