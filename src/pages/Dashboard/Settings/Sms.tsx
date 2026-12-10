import { Head } from "@inertiajs/react";
import { Pencil, Plus, Trash2 } from "lucide-react";
import { useState, useTransition } from "react";
import { deleteCustomSmsTemplate, saveCustomSmsTemplate, saveSmsTemplate, saveSmsType } from "@/actions/sms";
import { SettingsHeader } from "@/components/settings/settings-header";
import { settingsPage } from "@/components/settings/settings-layout";
import { SmsMeter } from "@/components/sms/sms-parts";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Textarea } from "@/components/ui/field";
import { formatTaka, smsKindLabel } from "@/lib/sms";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import type { SmsCustomTemplate, SmsSystemTemplate, SmsType } from "@/types/sms";

interface Props {
  type: SmsType;
  rates: Record<SmsType, number>;
  balance: number;
  templates: { system: SmsSystemTemplate[]; custom: SmsCustomTemplate[] };
}

const TYPES: { value: SmsType; label: string; hint: string }[] = [
  { value: "non_masking", label: "Non-masking", hint: "Sent from a regular number. The lowest price." },
  { value: "masking", label: "Masking", hint: "Sent with the Docora name as the sender, so patients recognise it." },
];

const variableHint: Record<string, string> = {
  patient: "Patient name",
  doctor: "Your name",
  chamber: "Chamber name",
  date: "Visit date",
  serial: "Serial number",
  time: "Expected time",
  ref: "Booking reference",
  link: "Booking link",
  track: "Live serial page",
};

const kindHint: Record<string, string> = {
  received: "Sent when a booking is waiting for your confirmation.",
  confirmed: "Sent when a booking is confirmed, by you or automatically.",
  rescheduled: "Sent when a confirmed booking is moved to a new date.",
  reminder: "Sent the evening before or the morning of a confirmed appointment, when reminders are on.",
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

function SystemTemplate({ template, rate, disabled, run }: { template: SmsSystemTemplate; rate: number; disabled: boolean; run: Runner }) {
  const [editing, setEditing] = useState(false);
  const [body, setBody] = useState(template.body ?? template.default);
  const custom = template.body !== null;

  return (
    <li className="space-y-3 px-5 py-4 sm:px-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p className="flex items-center gap-2 text-sm font-semibold text-slate-900">
            {smsKindLabel[template.kind] ?? template.kind}
            <Badge tone={custom ? "brand" : "neutral"}>{custom ? "Your text" : "Default"}</Badge>
          </p>
          <p className="mt-0.5 text-xs text-slate-500">{kindHint[template.kind]}</p>
        </div>
        {editing ? null : (
          <div className="flex gap-2">
            {custom ? (
              <Button
                variant="ghost"
                size="sm"
                disabled={disabled}
                onClick={() =>
                  run(saveSmsTemplate(template.kind, null), "Resetting…", () => setBody(template.default))
                }
              >
                Reset to default
              </Button>
            ) : null}
            <Button variant="secondary" size="sm" onClick={() => setEditing(true)}>
              <Pencil className="h-3.5 w-3.5" />
              Edit
            </Button>
          </div>
        )}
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
              onClick={() => run(saveSmsTemplate(template.kind, body.trim()), "Saving…", () => setEditing(false))}
            >
              Save text
            </Button>
          </div>
        </div>
      ) : (
        <p className="whitespace-pre-line break-words rounded-md bg-slate-50 px-4 py-3 text-sm text-slate-700">{template.body ?? template.default}</p>
      )}
    </li>
  );
}

type Runner = (action: ReturnType<typeof saveSmsType>, loading: string, done?: () => void) => void;

export default function SmsSettings({ type, rates, balance, templates }: Props) {
  const [current, setCurrent] = useState(type);
  const [draft, setDraft] = useState<{ id: number | null; name: string; body: string } | null>(null);
  const [isPending, startTransition] = useTransition();
  const rate = rates[current];

  const run: Runner = (action, loading, done) =>
    startTransition(async () => {
      const result = await toastAction(action, loading);
      if (result.ok) done?.();
    });

  function changeType(next: SmsType) {
    const previous = current;
    setCurrent(next);
    startTransition(async () => {
      const result = await toastAction(saveSmsType(next), "Saving…");
      if (!result.ok) setCurrent(previous);
    });
  }

  return (
    <>
      <Head title="SMS · Settings · Dashboard" />
      <SettingsHeader />
      <div className="max-w-3xl space-y-5">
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
            description="The SMS patients get for appointments and follow-ups. Switch them on or off in General settings."
          />
          <ul className="divide-y divide-slate-100">
            {templates.system.map((template) => (
              <SystemTemplate key={`${template.kind}:${template.body ?? ""}`} template={template} rate={rate} disabled={isPending} run={run} />
            ))}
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
                  onClick={() => run(saveCustomSmsTemplate(draft.id, draft.name.trim(), draft.body.trim()), "Saving…", () => setDraft(null))}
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
                        if (window.confirm(`Delete the template "${template.name}"?`)) run(deleteCustomSmsTemplate(template.id), "Removing…");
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
    </>
  );
}

SmsSettings.layout = settingsPage;
