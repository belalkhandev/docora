import { Head } from "@inertiajs/react";
import { FileUp, Plus } from "lucide-react";
import { useEffect, useId, useState, useTransition, type ChangeEvent, type FormEvent } from "react";
import { toast } from "sonner";
import {
  previewImport,
  saveMedicine,
  searchGenerics,
  setMedicineActive,
  startImport,
  type ImportPreview,
  type MedicineValues,
} from "@/actions/org";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";
import { Modal } from "@/components/ui/modal";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { Paginated } from "@/types/api";

interface MedicineRow {
  id: number;
  brand: string;
  generic: string;
  form: string;
  strength: string;
  pack: string | null;
  price: string | null;
  company: string | null;
  isActive: boolean;
  displayName: string;
}

interface Props {
  medicines: unknown;
  filters: { search: string | null; status: string | null };
  forms: string[];
  activeCount: number;
  canManage: boolean;
  isPharma: boolean;
}

const empty: MedicineValues = { brand: "", generic: "", form: "Tab.", strength: "", pack: "", price: "", company: "" };

const statusTone = { new: "success", update: "neutral", error: "danger", duplicate: "warning" } as const;
const statusLabel = { new: "New", update: "Update", error: "Error", duplicate: "Repeated" } as const;

function GenericInput({ id, value, onChange, invalid }: { id: string; value: string; onChange: (value: string) => void; invalid: boolean }) {
  const listId = useId();
  const [options, setOptions] = useState<string[]>([]);

  useEffect(() => {
    if (value.trim().length < 2) return;
    let cancelled = false;
    const timer = window.setTimeout(async () => {
      const found = await searchGenerics(value);
      if (!cancelled) setOptions(found);
    }, 180);
    return () => {
      cancelled = true;
      window.clearTimeout(timer);
    };
  }, [value]);

  return (
    <>
      <Input id={id} list={listId} value={value} onChange={(event) => onChange(event.target.value)} aria-invalid={invalid} autoComplete="off" placeholder="Start typing, e.g. Paracetamol" />
      <datalist id={listId}>
        {options.map((option) => (
          <option key={option} value={option} />
        ))}
      </datalist>
    </>
  );
}

export default function OrgMedicines(props: Props) {
  const medicines = camel<Paginated<MedicineRow>>(props.medicines);
  const { filters, forms, activeCount, canManage, isPharma } = props;
  const formsId = useId();
  const [editing, setEditing] = useState<MedicineRow | "new" | null>(null);
  const [values, setValues] = useState(empty);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [importing, setImporting] = useState(false);
  const [preview, setPreview] = useState<ImportPreview | null>(null);
  const [importError, setImportError] = useState<string | null>(null);
  const [isPending, startTransition] = useTransition();

  function open(row: MedicineRow | "new") {
    setErrors({});
    setValues(
      row === "new"
        ? empty
        : { brand: row.brand, generic: row.generic, form: row.form, strength: row.strength, pack: row.pack ?? "", price: row.price ?? "", company: row.company ?? "" },
    );
    setEditing(row);
  }

  function set<K extends keyof MedicineValues>(key: K, value: MedicineValues[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function submitMedicine(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (editing === null) return;
    startTransition(async () => {
      const result = await toastAction(saveMedicine(editing === "new" ? null : editing.id, values), "Saving…");
      if (result.ok) setEditing(null);
      else setErrors(result.fieldErrors);
    });
  }

  function toggle(row: MedicineRow, active: boolean) {
    startTransition(async () => {
      await toastAction(setMedicineActive(row.id, active), "Saving…");
    });
  }

  async function readFile(event: ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0];
    event.target.value = "";
    if (!file) return;
    if (file.size > 2_000_000) {
      setImportError("The file is too large. Split it into files under 2 MB.");
      return;
    }
    const text = await file.text();
    startTransition(async () => {
      const result = await previewImport(text);
      if (result.ok) {
        setPreview(result.preview);
        setImportError(null);
      } else {
        setPreview(null);
        setImportError(result.message);
      }
    });
  }

  function confirmImport() {
    if (!preview?.token) return;
    const token = preview.token;
    startTransition(async () => {
      const result = await toastAction(startImport(token), "Importing…");
      if (result.ok) {
        setImporting(false);
        setPreview(null);
      } else toast.error(result.message);
    });
  }

  const title = editing === "new" ? "Add medicine" : "Edit medicine";

  return (
    <>
      <Head title="Medicines · Docora" />
      <PageHeader
        title="Medicines"
        lead={`${activeCount} active. Your member doctors see these when they write a prescription, marked with your name.`}
        actions={
          canManage ? (
            <div className="flex gap-2">
              <Button
                size="sm"
                variant="secondary"
                onClick={() => {
                  setPreview(null);
                  setImportError(null);
                  setImporting(true);
                }}
              >
                <FileUp className="h-4 w-4" />
                Import CSV
              </Button>
              <Button size="sm" onClick={() => open("new")}>
                <Plus className="h-4 w-4" />
                Add medicine
              </Button>
            </div>
          ) : null
        }
      />
      {isPharma ? (
        <p className="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
          Your brands appear only inside member doctors&apos; prescription search, always next to the generic name. Doctors can switch your list off, and Docora never swaps a
          medicine automatically. Nothing here is shown to patients.
        </p>
      ) : null}
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar
            path={routes.orgMedicines}
            search={{ value: filters.search, placeholder: "Brand or generic" }}
            selects={[
              {
                name: "status",
                value: filters.status,
                placeholder: "All",
                options: [
                  { value: "active", label: "On" },
                  { value: "inactive", label: "Off" },
                ],
              },
            ]}
          />
        </div>
        <DataTable
          headers={[{ label: "Medicine" }, { label: "Pack" }, { label: "Price" }, { label: "On", align: "right" }]}
          isEmpty={medicines.data.length === 0}
          empty="No medicines yet. Add one, or import a CSV."
        >
          {medicines.data.map((row) => (
            <tr key={row.id} className={row.isActive ? undefined : "opacity-60"}>
              <td className={cell}>
                {canManage ? (
                  <button type="button" onClick={() => open(row)} className="text-left font-medium text-slate-900 hover:text-brand-700">
                    {row.displayName}
                  </button>
                ) : (
                  <span className="font-medium text-slate-900">{row.displayName}</span>
                )}
                <div className="text-xs text-slate-500">{row.generic}</div>
              </td>
              <td className={cell}>{row.pack ?? "—"}</td>
              <td className={cell}>{row.price ? `৳${row.price}` : "—"}</td>
              <td className={`${cell} text-right`}>
                <Switch label={`${row.displayName} on`} checked={row.isActive} disabled={!canManage || isPending} onChange={(on) => toggle(row, on)} className="ml-auto" />
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination
          meta={medicines.meta}
          noun="medicines"
          hrefForPage={(page) => `${routes.orgMedicines}${queryString({ search: filters.search, status: filters.status, page })}`}
        />
      </Card>

      <Modal open={editing !== null} onClose={() => setEditing(null)} title={title}>
        <form onSubmit={submitMedicine} noValidate className="space-y-4">
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Brand" htmlFor="m-brand" error={errors.brand}>
              <Input id="m-brand" value={values.brand} onChange={(event) => set("brand", event.target.value)} aria-invalid={Boolean(errors.brand)} />
            </Field>
            <Field label="Generic" htmlFor="m-generic" error={errors.generic} hint="Pick from the list so safety checks work.">
              <GenericInput id="m-generic" value={values.generic} onChange={(value) => set("generic", value)} invalid={Boolean(errors.generic)} />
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
            <Field label="Pack" htmlFor="m-pack" error={errors.pack}>
              <Input id="m-pack" value={values.pack} onChange={(event) => set("pack", event.target.value)} placeholder="e.g. 10 x 10" />
            </Field>
            <Field label="Price (৳)" htmlFor="m-price" error={errors.price}>
              <Input id="m-price" inputMode="decimal" value={values.price} onChange={(event) => set("price", event.target.value)} />
            </Field>
          </div>
          <div className="flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setEditing(null)}>
              Cancel
            </Button>
            <Button type="submit" disabled={isPending}>
              Save
            </Button>
          </div>
        </form>
      </Modal>

      <Modal
        open={importing}
        onClose={() => setImporting(false)}
        title="Import medicines"
        description="A CSV with a header row: brand, generic, form, strength, pack, price. Rows that match an existing medicine update it, so importing the same file twice adds nothing."
        className="max-w-3xl"
      >
        <div className="space-y-4">
          <label className="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-slate-300 px-4 py-6 text-sm font-medium text-slate-600 hover:border-brand-400">
            <FileUp className="h-4 w-4" />
            {isPending ? "Checking…" : "Choose a CSV file"}
            <input type="file" accept=".csv,text/csv" className="sr-only" onChange={readFile} disabled={isPending} />
          </label>
          {importError ? <p className="text-sm text-rose-600">{importError}</p> : null}
          {preview ? (
            <>
              <div className="flex flex-wrap gap-2 text-sm">
                {(Object.keys(preview.counts) as (keyof ImportPreview["counts"])[]).map((key) => (
                  <Badge key={key} tone={statusTone[key]}>
                    {statusLabel[key]}: {preview.counts[key]}
                  </Badge>
                ))}
              </div>
              <div className="thin-scrollbar max-h-72 overflow-auto rounded-lg border border-slate-200">
                <table className="w-full text-left text-xs">
                  <thead className="sticky top-0 bg-slate-50 text-slate-500">
                    <tr>
                      <th className="px-3 py-2">Line</th>
                      <th className="px-3 py-2">Medicine</th>
                      <th className="px-3 py-2">Generic</th>
                      <th className="px-3 py-2">Status</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {preview.rows.map((row) => (
                      <tr key={row.line}>
                        <td className="px-3 py-2 tabular-nums text-slate-500">{row.line}</td>
                        <td className="px-3 py-2 text-slate-900">{[row.form, row.brand, row.strength].filter(Boolean).join(" ")}</td>
                        <td className="px-3 py-2 text-slate-600">{row.generic}</td>
                        <td className="px-3 py-2">
                          <Badge tone={statusTone[row.status]}>{statusLabel[row.status]}</Badge>
                          {row.errors.length ? <div className="mt-1 text-rose-600">{row.errors.join(" ")}</div> : null}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              <p className="text-xs text-slate-500">Rows with errors and repeated rows are skipped.</p>
            </>
          ) : null}
          <div className="flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setImporting(false)}>
              Cancel
            </Button>
            <Button disabled={isPending || !preview?.token} onClick={confirmImport}>
              Import {preview ? preview.counts.new + preview.counts.update : ""} medicines
            </Button>
          </div>
        </div>
      </Modal>
    </>
  );
}
