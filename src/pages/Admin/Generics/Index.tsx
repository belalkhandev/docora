import { Head } from "@inertiajs/react";
import { Pencil, Plus, Trash2 } from "lucide-react";
import { useState, useTransition } from "react";
import { deleteGeneric, saveGeneric } from "@/actions/catalog";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { Pagination } from "@/components/doctors/pagination";
import { RichTextEditor } from "@/components/forms/rich-text-editor";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Field, Input } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import { camel } from "@/lib/api/client";
import type { PaginationMeta } from "@/types/api";

interface GenericRow {
  id: number;
  name: string;
  classes: string[];
  sections: Record<string, string>;
  brands: number;
}

interface Props {
  generics: { data: GenericRow[]; meta: unknown };
  sectionNames: string[];
  filters: { search: string | null };
}

export default function AdminGenerics({ generics, sectionNames, filters }: Props) {
  const meta = camel<PaginationMeta>(generics.meta);
  const [editing, setEditing] = useState<GenericRow | "new" | null>(null);
  const [name, setName] = useState("");
  const [classes, setClasses] = useState("");
  const [sections, setSections] = useState<Record<string, string>>({});
  const [section, setSection] = useState(sectionNames[0]);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [deleting, setDeleting] = useState<GenericRow | null>(null);
  const [isPending, startTransition] = useTransition();

  function open(row: GenericRow | "new") {
    setName(row === "new" ? "" : row.name);
    setClasses(row === "new" ? "" : row.classes.join("; "));
    setSections(row === "new" ? {} : row.sections);
    setSection(sectionNames[0]);
    setErrors({});
    setEditing(row);
  }

  function save() {
    if (editing === null) return;
    const values = { name, classes: classes.split(";").map((item) => item.trim()).filter(Boolean), sections };
    startTransition(async () => {
      const result = await toastAction(saveGeneric(editing === "new" ? null : editing.id, values), "Saving…");
      if (result.ok) setEditing(null);
      else setErrors(result.fieldErrors);
    });
  }

  return (
    <>
      <Head title="Generics and indications · Admin" />
      <PageHeader
        title="Generics and indications"
        actions={
          <Button size="sm" onClick={() => open("new")}>
            <Plus className="h-4 w-4" />
            Add generic
          </Button>
        }
      />
      <p className="mb-4 text-sm text-slate-500">Indications, dosage, side effects and the other details doctors read about a medicine. Every brand of a generic shares them.</p>
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar path={routes.adminGenerics} search={{ value: filters.search, placeholder: "Search generics" }} />
        </div>
        <DataTable headers={[{ label: "Generic" }, { label: "Indications" }, { label: "Medicines" }, { label: "", align: "right" }]} isEmpty={generics.data.length === 0} empty="No generics match.">
          {generics.data.map((row) => (
            <tr key={row.id}>
              <td className={cell}>
                <div className="font-medium text-slate-900">{row.name}</div>
                <div className="text-xs text-slate-500">{row.classes.join(", ") || "No drug class"}</div>
              </td>
              <td className={cell}>{row.sections.Indications ? <Badge tone="success">Written</Badge> : <Badge tone="neutral">Empty</Badge>}</td>
              <td className={`${cell} tabular-nums`}>{row.brands}</td>
              <td className={`${cell} text-right`}>
                <div className="flex justify-end gap-1">
                  <Button size="sm" variant="ghost" aria-label={`Edit ${row.name}`} disabled={isPending} onClick={() => open(row)}>
                    <Pencil className="h-4 w-4" />
                  </Button>
                  <Button
                    size="sm"
                    variant="ghost"
                    aria-label={`Delete ${row.name}`}
                    title={row.brands > 0 ? "Medicines use this generic, so it cannot be deleted" : undefined}
                    disabled={isPending || row.brands > 0}
                    onClick={() => setDeleting(row)}
                  >
                    <Trash2 className="h-4 w-4" />
                  </Button>
                </div>
              </td>
            </tr>
          ))}
        </DataTable>
        {meta.total > 0 ? <Pagination meta={meta} noun="generics" hrefForPage={(page) => `${routes.adminGenerics}${queryString({ search: filters.search, page })}`} /> : null}
      </Card>

      <FormModal
        open={editing !== null}
        onClose={() => setEditing(null)}
        title={editing === "new" ? "Add generic" : "Edit generic"}
        submitLabel="Save"
        className="max-w-3xl"
        pending={isPending}
        disabled={name.trim() === ""}
        onSubmit={save}
      >
        <div className="grid gap-5 sm:grid-cols-2">
          <Field label="Generic name" htmlFor="g-name" error={errors.name}>
            <Input id="g-name" value={name} maxLength={255} onChange={(event) => setName(event.target.value)} aria-invalid={Boolean(errors.name)} />
          </Field>
          <Field label="Drug classes" htmlFor="g-classes" error={errors.classes} hint="Separate several with a semicolon.">
            <Input id="g-classes" value={classes} onChange={(event) => setClasses(event.target.value)} />
          </Field>
        </div>
        <div className="flex flex-wrap gap-2" role="tablist" aria-label="Details">
          {sectionNames.map((item) => (
            <button
              key={item}
              type="button"
              role="tab"
              aria-selected={item === section}
              onClick={() => setSection(item)}
              className={cn(
                "inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-sm font-medium",
                item === section ? "border-brand-600 bg-brand-50 text-brand-700" : "border-slate-200 text-slate-600 hover:border-slate-300",
              )}
            >
              {item}
              {sections[item] ? <span aria-hidden className="h-1.5 w-1.5 rounded-full bg-emerald-500" /> : null}
            </button>
          ))}
        </div>
        <RichTextEditor key={`${editing === "new" ? "new" : editing?.id}-${section}`} label={section} compact value={sections[section] ?? ""} onChange={(html) => setSections((current) => ({ ...current, [section]: html }))} />
      </FormModal>

      <ConfirmDialog
        open={deleting !== null}
        title="Delete generic"
        description={deleting ? `${deleting.name} and its details are removed for good.` : ""}
        confirmLabel="Delete"
        destructive
        pending={isPending}
        onCancel={() => setDeleting(null)}
        onConfirm={() =>
          deleting &&
          startTransition(async () => {
            await toastAction(deleteGeneric(deleting.id), "Deleting…");
            setDeleting(null);
          })
        }
      />
    </>
  );
}
