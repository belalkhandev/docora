import { Cake, LoaderCircle, Pencil, Phone, Search, UserPlus, X } from "lucide-react";
import { useEffect, useState } from "react";
import { initial, PanelTitle, panelClass } from "@/components/org/pathology-ui";
import { Button } from "@/components/ui/button";
import { Field, Input, Select } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { findPatients, type FoundPatient } from "@/lib/lab";
import { capitalize } from "@/lib/utils";

export interface Patient {
  name: string;
  phone: string;
  age: string;
  gender: string;
}

const blank: Patient = { name: "", phone: "", age: "", gender: "" };

interface Props {
  patient: Patient | null;
  onChange: (patient: Patient | null) => void;
  errors: Record<string, string>;
  note?: string;
}

export function PathologyPatient({ patient, onChange, errors, note }: Props) {
  const [term, setTerm] = useState("");
  const [found, setFound] = useState<FoundPatient[] | null>(null);
  const [form, setForm] = useState<Patient | null>(null);
  const [nameError, setNameError] = useState("");
  const search = term.trim();
  const problems = ["patientName", "patientPhone", "patientAge", "patientGender"].map((key) => errors[key]).filter(Boolean);

  useEffect(() => {
    if (search.length < 2) return;
    let current = true;
    const timer = setTimeout(() => {
      findPatients(search)
        .then((patients) => current && setFound(patients))
        .catch(() => current && setFound([]));
    }, 250);
    return () => {
      current = false;
      clearTimeout(timer);
    };
  }, [search]);

  function type(value: string) {
    setTerm(value);
    setFound(null);
  }

  function pick(chosen: FoundPatient) {
    onChange({ name: chosen.name, phone: chosen.phone ?? "", age: chosen.age ?? "", gender: chosen.gender ?? "" });
    type("");
  }

  function openForm(values: Patient) {
    setNameError("");
    setForm(values);
  }

  const typedAsNew = () => openForm(/^[+\d][\d\s-]*$/.test(search) ? { ...blank, phone: search } : { ...blank, name: search });

  function save() {
    if (!form) return;
    if (!form.name.trim()) return setNameError("Enter the patient's name.");
    onChange({ ...form, name: form.name.trim(), phone: form.phone.trim(), age: form.age.trim() });
    type("");
    setForm(null);
  }

  return (
    <section className={panelClass}>
      <PanelTitle title="Patient">
        {patient ? (
          note ? <span className="text-xs text-slate-500">{note}</span> : null
        ) : (
          <Button size="sm" variant="secondary" onClick={() => openForm(blank)}>
            <UserPlus className="h-3.5 w-3.5" />
            New patient
          </Button>
        )}
      </PanelTitle>
      {patient ? (
        <div className="flex items-center gap-3 rounded-xl bg-brand-50/60 px-4 py-3 ring-1 ring-brand-100">
          <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white">{initial(patient.name)}</span>
          <div className="flex min-w-0 flex-1 flex-wrap items-center gap-x-4 gap-y-1">
            <span className="font-semibold text-slate-900">{patient.name}</span>
            <span className="inline-flex items-center gap-1 text-xs text-slate-600">
              <Phone className="h-3 w-3" aria-hidden />
              {patient.phone || "No phone"}
            </span>
            {patient.age ? (
              <span className="inline-flex items-center gap-1 text-xs text-slate-600">
                <Cake className="h-3 w-3" aria-hidden />
                {patient.age}
              </span>
            ) : null}
            <span className="text-xs text-slate-600">{patient.gender ? capitalize(patient.gender) : "Gender not given"}</span>
          </div>
          <Button size="icon" variant="ghost" title="Edit" aria-label="Edit the patient" onClick={() => openForm(patient)}>
            <Pencil className="h-4 w-4" />
          </Button>
          {note ? null : (
            <Button size="icon" variant="danger" title="Remove" aria-label="Choose another patient" onClick={() => onChange(null)}>
              <X className="h-4 w-4" />
            </Button>
          )}
        </div>
      ) : (
        <div className="relative">
          <Search className="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" aria-hidden />
          <Input
            value={term}
            placeholder="Search by name or phone"
            aria-label="Search earlier patients by name or phone"
            aria-invalid={problems.length > 0}
            autoComplete="off"
            className="pl-10"
            onChange={(event) => type(event.target.value)}
            onKeyDown={(event) => {
              if (event.key === "Escape") type("");
              if (event.key !== "Enter") return;
              event.preventDefault();
              if (found?.[0]) pick(found[0]);
              else if (found) typedAsNew();
            }}
          />
          {search.length >= 2 ? (
            <div className="absolute inset-x-0 top-full z-30 mt-1 max-h-80 overflow-y-auto rounded-xl bg-white shadow-lg ring-1 ring-slate-200">
              {found === null ? (
                <p className="flex items-center gap-2 px-4 py-4 text-sm text-slate-500">
                  <LoaderCircle className="h-4 w-4 animate-spin" />
                  Searching…
                </p>
              ) : null}
              {found?.map((item) => (
                <button key={`${item.name}${item.phone}`} type="button" onClick={() => pick(item)} className="flex w-full items-center gap-3 border-b border-slate-100 px-4 py-3 text-left last:border-0 hover:bg-slate-50">
                  <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">{initial(item.name)}</span>
                  <span className="min-w-0 flex-1 truncate text-sm font-medium text-slate-900">{item.name}</span>
                  <span className="text-xs text-slate-500">{[item.phone, item.age].filter(Boolean).join(" · ")}</span>
                </button>
              ))}
              {found ? (
                <button type="button" onClick={typedAsNew} className="flex w-full items-center gap-2 px-4 py-3 text-left text-sm font-medium text-brand-700 hover:bg-brand-50">
                  <UserPlus className="h-4 w-4" />
                  {found.length === 0 ? `Nobody found. Add “${search}” as a new patient` : "Add a new patient"}
                </button>
              ) : null}
            </div>
          ) : null}
        </div>
      )}
      {problems.map((problem) => (
        <p key={problem} className="mt-2 text-xs text-rose-600">
          {problem}
        </p>
      ))}

      <FormModal open={form !== null} onClose={() => setForm(null)} title={patient ? "Edit patient" : "New patient"} submitLabel="Use this patient" onSubmit={save} className="max-w-lg">
        {form ? (
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Name" htmlFor="pp-name" error={nameError} className="sm:col-span-2">
              <Input id="pp-name" autoFocus value={form.name} aria-invalid={Boolean(nameError)} onChange={(event) => setForm({ ...form, name: event.target.value })} />
            </Field>
            <Field label="Phone" htmlFor="pp-phone" hint="The patient sees bills and reports with this number." className="sm:col-span-2">
              <Input id="pp-phone" type="tel" value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} />
            </Field>
            <Field label="Age" htmlFor="pp-age">
              <Input id="pp-age" value={form.age} placeholder="35 years" onChange={(event) => setForm({ ...form, age: event.target.value })} />
            </Field>
            <Field label="Gender" htmlFor="pp-gender" hint="Normal ranges depend on it.">
              <Select id="pp-gender" value={form.gender} onChange={(event) => setForm({ ...form, gender: event.target.value })}>
                <option value="">Not given</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
              </Select>
            </Field>
          </div>
        ) : null}
      </FormModal>
    </section>
  );
}
