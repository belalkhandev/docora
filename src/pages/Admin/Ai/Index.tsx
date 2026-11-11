import { Head } from "@inertiajs/react";
import { TriangleAlert } from "lucide-react";
import { useState, useTransition, type FormEvent } from "react";
import { saveAiSettings, type AiSettingsInput } from "@/actions/admin";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select, Textarea } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";
import type { AiTool, AiValues } from "@/types/admin";

interface Props {
  values: unknown;
  voices: Record<string, string>;
  configured: boolean;
  tools: AiTool[];
  endpoints: { label: string; url: string }[];
}

function SwitchRow({ label, hint, checked, onChange }: { label: string; hint: string; checked: boolean; onChange: (on: boolean) => void }) {
  return (
    <div className="flex items-start justify-between gap-4 rounded-md border border-slate-200 px-4 py-3">
      <div>
        <p className="text-sm font-semibold text-slate-900">{label}</p>
        <p className="text-xs text-slate-500">{hint}</p>
      </div>
      <Switch label={label} checked={checked} onChange={onChange} />
    </div>
  );
}

export default function AdminAi({ values: raw, voices, configured, tools, endpoints }: Props) {
  const saved = camel<AiValues>(raw);
  const [form, setForm] = useState<AiSettingsInput>({ ...saved, maxResults: String(saved.maxResults) });
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  function set<K extends keyof AiSettingsInput>(key: K, value: AiSettingsInput[K]) {
    setForm((current) => ({ ...current, [key]: value }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      setResult(await toastAction(saveAiSettings(form), "Saving settings…"));
    });
  }

  return (
    <>
      <Head title="AI assistant · Admin" />
      <PageHeader title="AI assistant" />

      {configured ? null : (
        <p role="alert" className="mb-5 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
          <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" />
          <span>
            No Gemini API key is configured. Add <code className="rounded bg-amber-100 px-1">GEMINI_API_KEY</code> to the server environment; the assistant stays out of sight until then.
          </span>
        </p>
      )}

      <form onSubmit={handleSubmit} noValidate className="grid gap-5 lg:grid-cols-[1fr_22rem] lg:items-start">
        <div className="space-y-5">
          <Card>
            <CardHeader title="Visibility" description="What patients see on the public site." />
            <CardBody className="space-y-3">
              <SwitchRow label="Show the assistant on the website" hint="The chat button appears on every public page. Off hides everything." checked={form.enabled} onChange={(on) => set("enabled", on)} />
              <SwitchRow label="Text chat" hint="Patients type their problem or search and get doctor cards." checked={form.textEnabled} onChange={(on) => set("textEnabled", on)} />
              <SwitchRow label="Voice conversation (Gemini Live)" hint="Adds a microphone button for a spoken conversation. Needs microphone permission in the browser." checked={form.voiceEnabled} onChange={(on) => set("voiceEnabled", on)} />
            </CardBody>
          </Card>

          <Card>
            <CardHeader title="Voice" />
            <CardBody>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Gemini voice" htmlFor="ai-voice" error={errors.voice}>
                  <Select id="ai-voice" value={form.voice} onChange={(event) => set("voice", event.target.value)} searchable>
                    {Object.entries(voices).map(([voice, style]) => (
                      <option key={voice} value={voice}>
                        {voice} · {style}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="Assistant name" htmlFor="ai-name" error={errors.assistantName}>
                  <Input id="ai-name" value={form.assistantName} onChange={(event) => set("assistantName", event.target.value)} />
                </Field>
              </div>
              <p className="mt-3 text-xs text-slate-500">The voice is applied the next time a patient starts a voice conversation.</p>
            </CardBody>
          </Card>

          <Card>
            <CardHeader title="Models" />
            <CardBody className="space-y-4">
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Text model" htmlFor="ai-text-model" error={errors.textModel}>
                  <Input id="ai-text-model" value={form.textModel} onChange={(event) => set("textModel", event.target.value)} />
                </Field>
                <Field label="Live (voice) model" htmlFor="ai-live-model" error={errors.liveModel}>
                  <Input id="ai-live-model" value={form.liveModel} onChange={(event) => set("liveModel", event.target.value)} />
                </Field>
              </div>
              <Field label="Doctors per answer" htmlFor="ai-max" error={errors.maxResults} className="max-w-40">
                <Input id="ai-max" type="number" min={1} max={6} value={form.maxResults} onChange={(event) => set("maxResults", event.target.value)} />
              </Field>
            </CardBody>
          </Card>

          <Card>
            <CardHeader title="Welcome message" />
            <CardBody className="space-y-4">
              <Field label="বাংলা" htmlFor="ai-greeting-bn" error={errors.greetingBn}>
                <Textarea id="ai-greeting-bn" rows={3} value={form.greetingBn} onChange={(event) => set("greetingBn", event.target.value)} />
              </Field>
              <Field label="English" htmlFor="ai-greeting-en" error={errors.greetingEn}>
                <Textarea id="ai-greeting-en" rows={3} value={form.greetingEn} onChange={(event) => set("greetingEn", event.target.value)} />
              </Field>
            </CardBody>
          </Card>

          <div className="flex justify-end">
            <Button type="submit" disabled={isPending} className="h-11 px-6">
              Save settings
            </Button>
          </div>
        </div>

        <aside className="space-y-5 lg:sticky lg:top-20">
          <Card>
            <CardHeader title="Status" />
            <CardBody>
              <ul className="space-y-2 text-sm">
                <li className="flex items-center justify-between">
                  <span className="text-slate-600">Gemini API key</span>
                  <span className={configured ? "font-semibold text-emerald-700" : "font-semibold text-rose-600"}>{configured ? "Configured" : "Missing"}</span>
                </li>
                <li className="flex items-center justify-between">
                  <span className="text-slate-600">Website</span>
                  <span className="font-semibold text-slate-900">{saved.enabled ? "Visible" : "Hidden"}</span>
                </li>
                <li className="flex items-center justify-between">
                  <span className="text-slate-600">Text / Voice</span>
                  <span className="font-semibold text-slate-900">
                    {saved.textEnabled ? "On" : "Off"} / {saved.voiceEnabled ? "On" : "Off"}
                  </span>
                </li>
              </ul>
            </CardBody>
          </Card>

          <Card>
            <CardHeader title="Assistant tools" description="The model finds doctors only through these tools. They also power the MCP endpoint." />
            <CardBody>
              <ul className="space-y-3">
                {tools.map((tool) => (
                  <li key={tool.name}>
                    <p className="font-mono text-xs font-semibold text-brand-700">{tool.name}</p>
                    <p className="text-xs leading-5 text-slate-500">{tool.description}</p>
                  </li>
                ))}
              </ul>
            </CardBody>
          </Card>

          <Card>
            <CardHeader title="Endpoints" />
            <CardBody>
              <dl className="space-y-2 text-xs">
                {endpoints.map((endpoint) => (
                  <div key={endpoint.url}>
                    <dt className="text-slate-500">{endpoint.label}</dt>
                    <dd className="break-all font-mono text-slate-800">{endpoint.url}</dd>
                  </div>
                ))}
              </dl>
            </CardBody>
          </Card>
        </aside>
      </form>
    </>
  );
}
