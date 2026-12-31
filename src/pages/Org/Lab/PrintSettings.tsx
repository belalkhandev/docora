import { Head } from "@inertiajs/react";
import { Pencil, Plus, Signature } from "lucide-react";
import { useState, useTransition } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { LabSetupTabs } from "@/components/org/lab-setup-tabs";
import { PanelTitle, panelClass, Segments } from "@/components/org/pathology-ui";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Field, Input } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { Switch } from "@/components/ui/switch";
import { camel } from "@/lib/api/client";
import { savePrintSettings, saveSignatory } from "@/lib/lab";
import { toastAction } from "@/lib/toast";

interface Signatory {
  id: number;
  name: string;
  designation: string | null;
  qualification: string | null;
  isActive: boolean;
  signature: string | null;
}

interface PrintSettings {
  showLetterhead: boolean;
  topSpace: number;
  bottomSpace: number;
  footer: string;
}

const blank = { name: "", designation: "", qualification: "", isActive: true, signature: null as File | null, removeSignature: false };

export default function OrgLabPrintSettings({ settings: rawSettings, signatories: rawSignatories }: { settings: unknown; signatories: unknown }) {
  const saved = camel<PrintSettings>(rawSettings);
  const signatories = camel<Signatory[]>(rawSignatories);
  const [settings, setSettings] = useState({ ...saved, topSpace: String(saved.topSpace), bottomSpace: String(saved.bottomSpace) });
  const [editing, setEditing] = useState<Signatory | "new" | null>(null);
  const [values, setValues] = useState(blank);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();
  const current = editing && editing !== "new" ? editing : null;

  function open(item: Signatory | "new") {
    setValues(item === "new" ? blank : { ...blank, name: item.name, designation: item.designation ?? "", qualification: item.qualification ?? "", isActive: item.isActive });
    setErrors({});
    setEditing(item);
  }

  function saveSettings() {
    startTransition(async () => {
      const result = await toastAction(savePrintSettings(settings), "Saving…");
      setErrors(result.ok ? {} : result.fieldErrors);
    });
  }

  function savePerson() {
    startTransition(async () => {
      const result = await toastAction(saveSignatory(current?.id ?? null, values), "Saving…");
      if (result.ok) setEditing(null);
      else setErrors(result.fieldErrors);
    });
  }

  return (
    <>
      <Head title="Report printing · Docora" />
      <PageHeader title="Printing" crumbs={["Lab", "Printing"]} />
      <LabSetupTabs />
      <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-2">
        <section className={`${panelClass} space-y-5`}>
          <PanelTitle title="Paper" />
          <Segments
            label="Paper for reports"
            options={[
              { value: "plain", label: "Plain paper" },
              { value: "pad", label: "Our printed pad" },
            ]}
            value={settings.showLetterhead ? "plain" : "pad"}
            onChange={(paper) => setSettings({ ...settings, showLetterhead: paper === "plain" })}
          />
          <p className="text-sm text-slate-600">{settings.showLetterhead ? "Your name, logo and address print on top. They come from the letterhead in Settings." : "Only the report prints. The top and bottom of the page stay empty for your pad."} Patients always see the report with your name on it.</p>
          {settings.showLetterhead ? (
            <Field label="Line at the bottom (optional)" htmlFor="p-footer" error={errors.footer}>
              <Input id="p-footer" value={settings.footer} onChange={(event) => setSettings({ ...settings, footer: event.target.value })} />
            </Field>
          ) : (
            <div className="grid grid-cols-2 gap-4">
              <Field label="Empty space on top (mm)" htmlFor="p-top" error={errors.topSpace}>
                <Input id="p-top" type="number" min={0} max={120} value={settings.topSpace} onChange={(event) => setSettings({ ...settings, topSpace: event.target.value })} />
              </Field>
              <Field label="Empty space below (mm)" htmlFor="p-bottom" error={errors.bottomSpace}>
                <Input id="p-bottom" type="number" min={0} max={80} value={settings.bottomSpace} onChange={(event) => setSettings({ ...settings, bottomSpace: event.target.value })} />
              </Field>
            </div>
          )}
          <Button disabled={isPending} onClick={saveSettings}>
            Save
          </Button>
        </section>

        <section className={panelClass}>
          <PanelTitle title="Signatures">
            <Button size="sm" variant="secondary" onClick={() => open("new")}>
              <Plus className="h-3.5 w-3.5" />
              Add person
            </Button>
          </PanelTitle>
          {signatories.length === 0 ? <p className="rounded-xl border-2 border-dashed border-slate-200 px-4 py-10 text-center text-sm text-slate-500">Add the pathologist or technologist who signs your reports.</p> : null}
          <ul className="divide-y divide-slate-100">
            {signatories.map((person) => (
              <li key={person.id} className="flex items-center gap-4 py-3">
                <span className="flex h-12 w-24 shrink-0 items-center justify-center rounded-lg bg-slate-50 ring-1 ring-slate-200/70">
                  {person.signature ? <img src={person.signature} alt={`Signature of ${person.name}`} className="max-h-10 max-w-20 object-contain" /> : <Signature className="h-5 w-5 text-slate-400" aria-hidden />}
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block text-sm font-medium text-slate-900">{person.name}</span>
                  <span className="block text-xs text-slate-500">{[person.qualification, person.designation].filter(Boolean).join(" · ")}</span>
                </span>
                {person.isActive ? null : <Badge>Off</Badge>}
                <Button size="icon" variant="ghost" title="Edit" aria-label={`Edit ${person.name}`} onClick={() => open(person)}>
                  <Pencil className="h-4 w-4" />
                </Button>
              </li>
            ))}
          </ul>
        </section>
      </div>

      <FormModal open={editing !== null} onClose={() => setEditing(null)} title={current ? "Edit signature" : "Add signature"} description="Reports released before keep the signature they had." submitLabel="Save" pending={isPending} onSubmit={savePerson} className="max-w-md">
        <Field label="Name" htmlFor="g-name" error={errors.name}>
          <Input id="g-name" value={values.name} onChange={(event) => setValues({ ...values, name: event.target.value })} />
        </Field>
        <Field label="Qualification" htmlFor="g-qualification" error={errors.qualification}>
          <Input id="g-qualification" value={values.qualification} placeholder="MBBS, MD (Pathology)" onChange={(event) => setValues({ ...values, qualification: event.target.value })} />
        </Field>
        <Field label="Designation" htmlFor="g-designation" error={errors.designation}>
          <Input id="g-designation" value={values.designation} placeholder="Consultant pathologist" onChange={(event) => setValues({ ...values, designation: event.target.value })} />
        </Field>
        <Field label="Picture of the signature (optional)" htmlFor="g-signature" error={errors.signature} hint="JPG, PNG or WebP. White or empty background looks best.">
          <input id="g-signature" type="file" accept="image/jpeg,image/png,image/webp" className="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700" onChange={(event) => setValues({ ...values, signature: event.target.files?.[0] ?? null })} />
        </Field>
        {current?.signature && !values.signature ? (
          <label className="flex items-center gap-2.5 text-sm text-slate-700">
            <input type="checkbox" className="h-4 w-4 rounded border-slate-300 text-brand-600" checked={values.removeSignature} onChange={(event) => setValues({ ...values, removeSignature: event.target.checked })} />
            Remove the picture
          </label>
        ) : null}
        <span className="flex items-center gap-2.5 text-sm text-slate-700">
          <Switch label="Can sign new reports" checked={values.isActive} onChange={(isActive) => setValues({ ...values, isActive })} />
          Can sign new reports
        </span>
      </FormModal>
    </>
  );
}
