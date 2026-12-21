import { Pencil, Plus, Trash2 } from "lucide-react";
import { useState, useTransition } from "react";
import { deleteCustomSmsTemplate, saveCustomSmsTemplate, saveSmsSwitches, saveSmsTemplate, saveSmsType } from "@/actions/sms";
import { SmsMeter } from "@/components/sms/sms-parts";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select, Textarea } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { formatTaka, smsKindLabel } from "@/lib/sms";
import { useSmsPanel } from "@/lib/sms-paths";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import type { SmsCustomTemplate, SmsSwitches, SmsSystemTemplate, SmsType } from "@/types/sms";

export interface SmsSettingsProps {
  type: SmsType;
  rates: Record<SmsType, number>;
  balance: number;
  templates: { system: SmsSystemTemplate[]; custom: SmsCustomTemplate[] };
  switches: SmsSwitches;
  managedChambers: { chamber: string; organization: string }[];
}

const TYPES: { value: SmsType; label: string; hint: string }[] = [
  { value: "non_masking", label: "Non-masking", hint: "Sent from a regular number. The lowest price." },
  { value: "masking", label: "Masking", hint: "Sent with the Docora name as the sender, so patients recognise it." },
];

const variableHint: Record<string, string> = {
  patient: "Patient name",
  doctor: "Doctor name",
  chamber: "Chamber name",
  date: "Visit date",
  serial: "Serial number",
  time: "Expected time",
  ref: "Booking reference",
  link: "Booking link",
  track: "Live serial page",
};

type SwitchKey = "received_sms" | "confirmed_sms" | "rescheduled_sms" | "cancelled_sms" | "reminder_sms" | "follow_up_sms";

const switchFor: Record<string, SwitchKey> = {
  received: "received_sms",
  confirmed: "confirmed_sms",
  rescheduled: "rescheduled_sms",
  cancelled: "cancelled_sms",
  reminder: "reminder_sms",
  follow_up: "follow_up_sms",
};

const REMINDER_TIMINGS = [
  { value: "day_before", label: "The evening before, at 6 PM" },
  { value: "same_day", label: "The same morning, at 7:30 AM" },
] as const;

const FOLLOW_UP_DAYS = [0, 1, 2, 3, 4, 5, 6, 7];

const followUpLabel = (days: number) => (days === 0 ? "On the follow-up day" : days === 1 ? "1 day before" : `${days} days before`);

const kindHint: Record<string, string> = {
  received: "Sent when a booking is waiting for confirmation.",
  confirmed: "Sent when a booking is confirmed, by hand or automatically.",
  rescheduled: "Sent when a confirmed booking is moved to a new date.",
  reminder: "Sent the evening before or the morning of a confirmed appointment.",
  cancelled: "Sent when a booking is cancelled.",
  follow_up: "Sent before the follow-up date written in a prescription.",
};

function Variables({ names, onPick }: { names: string[]; onPick: (name: string) => void }) {
  return (
    <div className="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
      Insert:
      {names.map((name) => (
        <Button key={name} variant="secondary" size="sm" title={variableHint[name]} onClick={() => onPick(name)}>
          {`{${name}}`}
        </Button>
      ))}
    </div>
  );
}

interface SystemTemplateProps {
  template: SmsSystemTemplate;
  rate: number;
  disabled: boolean;
  run: Runner;
  values: SmsSwitches;
  change: (patch: Partial<SmsSwitches>, message: string) => void;
}

function SystemTemplate({ template, rate, disabled, run, values, change }: SystemTemplateProps) {
  const { paths } = useSmsPanel();
  const label = smsKindLabel[template.kind] ?? template.kind;
  const key = switchFor[template.kind];
  const on = values[key];
  const [editing, setEditing] = useState(false);
  const [body, setBody] = useState(template.body ?? template.default);
  const custom = template.body !== null;

  return (
    <li className="space-y-3 px-5 py-4 sm:px-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p className="flex items-center gap-2 text-sm font-semibold text-slate-900">
            {label}
            <Badge tone={custom ? "brand" : "neutral"}>{custom ? "Your text" : "Default"}</Badge>
          </p>
          <p className="mt-0.5 text-xs text-slate-500">{kindHint[template.kind]}</p>
        </div>
        <Switch
          checked={on}
          disabled={disabled || !values.sms_enabled}
          onChange={(next) => change({ [key]: next }, `${label} SMS ${next ? "on" : "off"}.`)}
          label={`${label} SMS`}
        />
      </div>
      {editing ? (
        <div className="space-y-3">
          <Textarea
            rows={4}
            maxLength={1000}
            value={body}
            onChange={(event) => setBody(event.target.value)}
            aria-label={`${smsKindLabel[template.kind]} text`}
          />
          <Variables names={template.variables} onPick={(name) => setBody((current) => `${current}{${name}}`)} />
          <SmsMeter body={body} rate={rate} />
          <p className="text-xs text-slate-500">The count is for the template text. Names and dates can make the sent SMS longer.</p>
          <div className="flex justify-end gap-2">
            <Button
              variant="ghost"
              size="sm"
              onClick={() => {
                setBody(template.body ?? template.default);
                setEditing(false);
              }}
            >
              Cancel
            </Button>
            <Button
              size="sm"
              disabled={disabled || !body.trim()}
              onClick={() => run(saveSmsTemplate(paths.settings, template.kind, body.trim()), "Saving…", () => setEditing(false))}
            >
              Save text
            </Button>
          </div>
        </div>
      ) : (
        <div className="space-y-2.5">
          <p className={cn("whitespace-pre-line break-words rounded-md bg-slate-50 px-4 py-3 text-sm", on && values.sms_enabled ? "text-slate-700" : "text-slate-400")}>
            {template.body ?? template.default}
          </p>
          <div className="flex flex-wrap items-center justify-between gap-3">
            {template.kind === "reminder" ? (
              <Select
                aria-label="When to send the appointment reminder"
                value={values.reminder_timing}
                disabled={disabled || !on || !values.sms_enabled}
                onChange={(event) => change({ reminder_timing: event.target.value as SmsSwitches["reminder_timing"] }, "Reminder time saved.")}
                className="w-60"
              >
                {REMINDER_TIMINGS.map((timing) => (
                  <option key={timing.value} value={timing.value}>
                    {timing.label}
                  </option>
                ))}
              </Select>
            ) : template.kind === "follow_up" ? (
              <Select
                aria-label="When to send the follow-up reminder"
                value={values.follow_up_days_before}
                disabled={disabled || !on || !values.sms_enabled}
                onChange={(event) => change({ follow_up_days_before: Number(event.target.value) }, "Reminder time saved.")}
                className="w-60"
              >
                {FOLLOW_UP_DAYS.map((days) => (
                  <option key={days} value={days}>
                    {followUpLabel(days)}
                  </option>
                ))}
              </Select>
            ) : (
              <span />
            )}
            <div className="flex gap-2">
              {custom ? (
                <Button
                  variant="ghost"
                  size="sm"
                  disabled={disabled}
                  onClick={() =>
                    run(saveSmsTemplate(paths.settings, template.kind, null), "Resetting…", () => setBody(template.default))
                  }
                >
                  Reset to default
                </Button>
              ) : null}
              <Button variant="secondary" size="sm" onClick={() => setEditing(true)}>
                <Pencil className="h-3.5 w-3.5" />
                Edit text
              </Button>
            </div>
          </div>
        </div>
      )}
    </li>
  );
}

type Runner = (action: ReturnType<typeof saveSmsType>, loading: string, done?: () => void) => void;

export function SmsSettingsForm({ type, rates, balance, templates, switches, managedChambers }: SmsSettingsProps) {
  const { paths } = useSmsPanel();
  const [values, setValues] = useState(switches);
  const [current, setCurrent] = useState(type);
  const [draft, setDraft] = useState<{ id: number | null; name: string; body: string } | null>(null);
  const [isPending, startTransition] = useTransition();
  const rate = rates[current];

  const run: Runner = (action, loading, done) =>
    startTransition(async () => {
      const result = await toastAction(action, loading);
      if (result.ok) done?.();
    });

  function change(patch: Partial<SmsSwitches>, message: string) {
    const previous = values;
    setValues({ ...values, ...patch });
    startTransition(async () => {
      const result = await toastAction(saveSmsSwitches(paths.settings, patch, message), "Saving…");
      if (!result.ok) setValues(previous);
    });
  }

  function changeType(next: SmsType) {
    const previous = current;
    setCurrent(next);
    startTransition(async () => {
      const result = await toastAction(saveSmsType(paths.settings, next), "Saving…");
      if (!result.ok) setCurrent(previous);
    });
  }

  return (
      <div className="max-w-3xl space-y-5">
        <Card>
          <CardBody className="space-y-4">
            <div className="flex items-start justify-between gap-4">
              <div>
                <label htmlFor="sms-enabled" className="text-sm font-semibold text-slate-900">
                  Send SMS
                </label>
                <p className="mt-0.5 text-sm text-slate-500">
                  {values.sms_enabled
                    ? "Patients get the SMS switched on below. Each one is charged to the SMS balance."
                    : "SMS sending is off. Patients get no SMS and nothing is charged. Your choices below are kept."}
                </p>
              </div>
              <Switch
                id="sms-enabled"
                checked={values.sms_enabled}
                disabled={isPending}
                onChange={(next) => change({ sms_enabled: next }, next ? "SMS sending is on." : "SMS sending is off.")}
                label="Send SMS"
              />
            </div>
            {managedChambers.length > 0 ? (
              <p className="rounded-md bg-slate-50 px-4 py-3 text-xs text-slate-600">
                These settings do not apply to {managedChambers.map((item) => `${item.chamber} (${item.organization})`).join(", ")}. The organization sends and pays for the
                SMS of those chambers.
              </p>
            ) : null}
          </CardBody>
        </Card>

        <Card>
          <CardHeader title="Sender type" description={`You pay for each SMS part you send. Balance ${formatTaka(balance)}.`} />
          <CardBody>
            <div role="radiogroup" aria-label="Sender type" className="grid gap-3 sm:grid-cols-2">
              {TYPES.map((option) => {
                const active = current === option.value;
                return (
                  <button
                    key={option.value}
                    type="button"
                    role="radio"
                    aria-checked={active}
                    disabled={isPending}
                    onClick={() => !active && changeType(option.value)}
                    className={cn(
                      "rounded-lg border px-4 py-3 text-left transition-colors",
                      active ? "border-brand-600 bg-brand-50" : "border-slate-200 hover:border-slate-300",
                    )}
                  >
                    <span className="flex items-center justify-between gap-3">
                      <span className="text-sm font-semibold text-slate-900">{option.label}</span>
                      <span className="text-sm font-semibold tabular-nums text-brand-700">{formatTaka(rates[option.value])} / part</span>
                    </span>
                    <span className="mt-1 block text-xs text-slate-500">{option.hint}</span>
                  </button>
                );
              })}
            </div>
            <p className="mt-3 text-xs text-slate-500">
              One part holds 160 English characters, or 70 when the text has Bangla. Longer messages are split into more parts.
            </p>
          </CardBody>
        </Card>

        <Card>
          <CardHeader
            title="Automatic messages"
            description="Choose which SMS patients get, and what each one says."
          />
          <ul className="divide-y divide-slate-100">
            {templates.system.map((template) => (
              <SystemTemplate key={`${template.kind}:${template.body ?? ""}`} template={template} rate={rate} disabled={isPending} run={run} values={values} change={change} />
            ))}
            <li className="flex items-start justify-between gap-3 px-5 py-4 sm:px-6">
              <div>
                <p className="text-sm font-semibold text-slate-900">Prescription ready</p>
                <p className="mt-0.5 text-xs text-slate-500">Sent when a prescription is finalized, with a link to read it in the patient portal.</p>
              </div>
              <Switch
                checked={values.prescription_sms}
                disabled={isPending || !values.sms_enabled}
                onChange={(next) => change({ prescription_sms: next }, `Prescription SMS ${next ? "on" : "off"}.`)}
                label="Prescription ready SMS"
              />
            </li>
          </ul>
        </Card>

        <Card>
          <CardHeader
            title="Saved messages"
            description="Your own templates for the Send SMS page, such as a chamber closure or a health camp."
            action={
              draft ? null : (
                <Button size="sm" onClick={() => setDraft({ id: null, name: "", body: "" })}>
                  <Plus className="h-3.5 w-3.5" />
                  New template
                </Button>
              )
            }
          />
          {draft ? (
            <CardBody className="space-y-3 border-b border-slate-100">
              <Field label="Name" htmlFor="custom-name">
                <Input id="custom-name" maxLength={80} value={draft.name} onChange={(event) => setDraft({ ...draft, name: event.target.value })} />
              </Field>
              <Field label="Text" htmlFor="custom-body">
                <Textarea
                  id="custom-body"
                  rows={4}
                  maxLength={1000}
                  value={draft.body}
                  onChange={(event) => setDraft({ ...draft, body: event.target.value })}
                />
              </Field>
              <Variables names={["patient", "doctor"]} onPick={(name) => setDraft({ ...draft, body: `${draft.body}{${name}}` })} />
              <SmsMeter body={draft.body} rate={rate} />
              <div className="flex justify-end gap-2">
                <Button variant="ghost" size="sm" onClick={() => setDraft(null)}>
                  Cancel
                </Button>
                <Button
                  size="sm"
                  disabled={isPending || !draft.name.trim() || !draft.body.trim()}
                  onClick={() => run(saveCustomSmsTemplate(paths.settings, draft.id, draft.name.trim(), draft.body.trim()), "Saving…", () => setDraft(null))}
                >
                  Save template
                </Button>
              </div>
            </CardBody>
          ) : null}
          {templates.custom.length === 0 && !draft ? (
            <p className="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">No saved messages yet.</p>
          ) : (
            <ul className="divide-y divide-slate-100">
              {templates.custom.map((template) => (
                <li key={template.id} className="flex items-start justify-between gap-3 px-5 py-3.5 sm:px-6">
                  <div className="min-w-0">
                    <p className="text-sm font-semibold text-slate-900">{template.name}</p>
                    <p className="mt-0.5 whitespace-pre-line break-words text-sm text-slate-600">{template.body}</p>
                  </div>
                  <div className="flex shrink-0 gap-1">
                    <Button variant="ghost" size="icon" aria-label={`Edit ${template.name}`} onClick={() => setDraft({ ...template })}>
                      <Pencil className="h-4 w-4" />
                    </Button>
                    <Button
                      variant="danger"
                      size="icon"
                      aria-label={`Delete ${template.name}`}
                      disabled={isPending}
                      onClick={() => {
                        if (window.confirm(`Delete the template "${template.name}"?`)) run(deleteCustomSmsTemplate(paths.settings, template.id), "Removing…");
                      }}
                    >
                      <Trash2 className="h-4 w-4" />
                    </Button>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>
  );
}
