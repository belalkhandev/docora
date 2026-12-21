import { useEffect, useId, useState, useTransition } from "react";
import { openMedicineToEveryone, saveMedicine, searchGenerics, type CatalogArea, type MedicineValues } from "@/actions/catalog";
import { Field, Input } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { toastAction } from "@/lib/toast";
import type { MedicineRow } from "@/types/catalog";

export interface MedicineTarget {
  row: MedicineRow | null;
  mode: "save" | "everyone";
}

interface Props {
  area: CatalogArea;
  target: MedicineTarget | null;
  forms: string[];
  onClose: () => void;
}

const valuesOf = (row: MedicineRow | null): MedicineValues =>
  row
    ? { brand: row.brand, generic: row.generic, form: row.form, strength: row.strength, pack: row.pack ?? "", price: row.price ?? "", company: row.company ?? "" }
    : { brand: "", generic: "", form: "Tab.", strength: "", pack: "", price: "", company: "" };

export function MedicineModal({ area, target, forms, onClose }: Props) {
  const listId = useId();
  const formsId = useId();
  const [shown, setShown] = useState<MedicineTarget | null>(null);
  const [values, setValues] = useState(valuesOf(null));
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [generics, setGenerics] = useState<string[]>([]);
  const [isPending, startTransition] = useTransition();

  if (target !== shown) {
    setShown(target);
    if (target) {
      setValues(valuesOf(target.row));
      setErrors({});
    }
  }

  useEffect(() => {
    if (values.generic.trim().length < 2) return;
    let cancelled = false;
    const timer = window.setTimeout(async () => {
      const found = await searchGenerics(area, values.generic);
      if (!cancelled) setGenerics(found);
    }, 180);
    return () => {
      cancelled = true;
      window.clearTimeout(timer);
    };
  }, [area, values.generic]);

  function set(key: keyof MedicineValues, value: string) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function submit() {
    if (!target) return;
    startTransition(async () => {
      const task = target.mode === "everyone" && target.row ? openMedicineToEveryone(target.row.id, values) : saveMedicine(area, target.row?.id ?? null, values);
      const result = await toastAction(task, "Saving…");
      if (result.ok) onClose();
      else setErrors(result.fieldErrors);
    });
  }

  const everyone = target?.mode === "everyone";

  return (
    <FormModal
      open={target !== null}
      onClose={onClose}
      title={everyone ? "Open to everyone" : target?.row ? "Edit medicine" : "Add medicine"}
      description={everyone ? "Check the details first. Every doctor on Docora will find this medicine. Prescriptions already written keep the name they were printed with." : undefined}
      submitLabel={everyone ? "Open to everyone" : "Save"}
      className="max-w-2xl"
      pending={isPending}
      onSubmit={submit}
    >
      <div className="grid gap-5 sm:grid-cols-2">
        <Field label="Brand" htmlFor="m-brand" error={errors.brand}>
          <Input id="m-brand" value={values.brand} onChange={(event) => set("brand", event.target.value)} aria-invalid={Boolean(errors.brand)} />
        </Field>
        <Field label="Generic" htmlFor="m-generic" error={errors.generic} hint="Pick from the list so safety checks work.">
          <Input
            id="m-generic"
            list={listId}
            value={values.generic}
            onChange={(event) => set("generic", event.target.value)}
            aria-invalid={Boolean(errors.generic)}
            autoComplete="off"
            placeholder="Start typing, e.g. Paracetamol"
          />
          <datalist id={listId}>
            {generics.map((option) => (
              <option key={option} value={option} />
            ))}
          </datalist>
        </Field>
        <Field label="Form" htmlFor="m-form" error={errors.form}>
          <Input id="m-form" list={formsId} value={values.form} onChange={(event) => set("form", event.target.value)} aria-invalid={Boolean(errors.form)} />
          <datalist id={formsId}>
            {forms.map((form) => (
              <option key={form} value={form} />
            ))}
          </datalist>
        </Field>
        <Field label="Strength" htmlFor="m-strength" error={errors.strength}>
          <Input id="m-strength" value={values.strength} onChange={(event) => set("strength", event.target.value)} placeholder="e.g. 500 mg" />
        </Field>
        <Field label="Company" htmlFor="m-company" error={errors.company} className="sm:col-span-2">
          <Input id="m-company" value={values.company} onChange={(event) => set("company", event.target.value)} />
        </Field>
        <Field label="Pack" htmlFor="m-pack" error={errors.pack}>
          <Input id="m-pack" value={values.pack} onChange={(event) => set("pack", event.target.value)} placeholder="e.g. 10 x 10" />
        </Field>
        <Field label="Price (৳)" htmlFor="m-price" error={errors.price}>
          <Input id="m-price" inputMode="decimal" value={values.price} onChange={(event) => set("price", event.target.value)} aria-invalid={Boolean(errors.price)} />
        </Field>
      </div>
    </FormModal>
  );
}
