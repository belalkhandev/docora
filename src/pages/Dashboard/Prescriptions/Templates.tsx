import { Head, Link } from "@inertiajs/react";
import { LayoutTemplate, Pencil, Plus, Search, Trash2 } from "lucide-react";
import { useMemo, useState, useTransition } from "react";
import { deleteRxTemplate, updateRxTemplate } from "@/actions/prescriptions";
import { PageHeader } from "@/components/layout/page-header";
import { RxDialog, dialogCancel, dialogConfirm } from "@/components/prescription/dialog";
import { TemplateDialog } from "@/components/prescription/template-dialog";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { groupTemplates, matchesTemplate, templateGroupNames, templateSummary } from "@/lib/prescription/templates";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import type { RxTemplate } from "@/types/prescription";

interface Props {
  templates: unknown[];
}

const UNGROUPED = "\u0000ungrouped";

export default function Templates({ templates: raw }: Props) {
  const templates = useMemo(() => camel<RxTemplate[]>(raw), [raw]);
  const [query, setQuery] = useState("");
  const [filter, setFilter] = useState<string | null>(null);
  const [editing, setEditing] = useState<RxTemplate | null>(null);
  const [deleting, setDeleting] = useState<RxTemplate | null>(null);
  const [error, setError] = useState<string | undefined>();
  const [isPending, startTransition] = useTransition();

  const names = templateGroupNames(templates);
  const hasUngrouped = templates.some((template) => !template.group?.trim());
  const term = query.trim().toLowerCase();
  const visible = templates.filter((template) => {
    const group = template.group?.trim() ?? "";
    const inGroup = filter === null || (filter === UNGROUPED ? group === "" : group.toLowerCase() === filter.toLowerCase());

    return inGroup && matchesTemplate(template, term);
  });
  const groups = groupTemplates(visible);

  function save(name: string, group: string) {
    if (!editing) return;
    startTransition(async () => {
      const result = await toastAction(updateRxTemplate(editing.id, name, group), "Saving template…");
      if (result.ok) {
        setEditing(null);
        setError(undefined);
      } else {
        setError(Object.values(result.fieldErrors)[0] ?? result.message);
      }
    });
  }

  function remove() {
    if (!deleting) return;
    startTransition(async () => {
      const result = await toastAction(deleteRxTemplate(deleting.id), "Deleting template…");
      if (result.ok) setDeleting(null);
    });
  }

  const chip = (active: boolean) =>
    cn(
      "rounded-full border px-3 py-1 text-xs font-medium transition-colors",
      active ? "border-[#136AFB] bg-blue-50 text-[#136AFB]" : "border-slate-200 text-slate-600 hover:bg-slate-100",
    );

  return (
    <>
      <Head title="Templates · Dashboard" />
      <PageHeader
        title="Templates"
        actions={
          <>
            <Link href={routes.rxList} className={buttonStyles({ variant: "secondary" })}>
              All prescriptions
            </Link>
            <Link href={routes.rxTemplateNew} className={buttonStyles()}>
              <Plus className="h-4 w-4" />
              New template
            </Link>
          </>
        }
      />

      {templates.length === 0 ? (
        <Card className="flex flex-col items-center px-6 py-14 text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
            <LayoutTemplate className="h-6 w-6" />
          </span>
          <p className="mt-4 text-base font-semibold text-slate-900">No templates yet</p>
          <p className="mt-1 max-w-sm text-sm text-slate-500">
            Write a prescription, then choose Save as Template to reuse its complaints, medicines and advice later.
          </p>
          <Link href={routes.rxWriteNew} className={buttonStyles({ className: "mt-5" })}>
            Write a prescription
          </Link>
        </Card>
      ) : (
        <div className="space-y-5">
          <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="relative w-full sm:max-w-sm">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
              <input
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Search by template or group name"
                aria-label="Search templates"
                className="h-10 w-full rounded-md border border-slate-200 bg-white pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
              />
            </div>
            <p className="text-sm text-slate-500">
              {visible.length} of {templates.length} templates
            </p>
          </div>

          {names.length > 0 ? (
            <div className="flex flex-wrap gap-2" role="group" aria-label="Filter by group">
              <button type="button" aria-pressed={filter === null} onClick={() => setFilter(null)} className={chip(filter === null)}>
                All
              </button>
              {names.map((name) => (
                <button key={name} type="button" aria-pressed={filter === name} onClick={() => setFilter(name)} className={chip(filter === name)}>
                  {name}
                </button>
              ))}
              {hasUngrouped ? (
                <button type="button" aria-pressed={filter === UNGROUPED} onClick={() => setFilter(UNGROUPED)} className={chip(filter === UNGROUPED)}>
                  Ungrouped
                </button>
              ) : null}
            </div>
          ) : null}

          {groups.length === 0 ? (
            <Card className="px-6 py-10 text-center text-sm text-slate-500">No template matches your search.</Card>
          ) : (
            groups.map((entry) => (
              <section key={entry.group ?? "ungrouped"} aria-label={entry.group ?? "Ungrouped"}>
                <h2 className="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                  {entry.group ?? "Ungrouped"}
                  <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium normal-case tracking-normal text-slate-600">
                    {entry.items.length}
                  </span>
                </h2>
                <Card className="divide-y divide-slate-100 overflow-hidden">
                  {entry.items.map((template) => (
                    <div key={template.id} className="flex items-center gap-3 px-4 py-3 sm:px-5">
                      <LayoutTemplate className="h-[18px] w-[18px] shrink-0 text-[#136AFB]" />
                      <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-slate-900">{template.name}</p>
                        <p className="truncate text-xs text-slate-500">{templateSummary(template)}</p>
                      </div>
                      <div className="flex shrink-0 items-center gap-1.5">
                        <button
                          type="button"
                          onClick={() => {
                            setError(undefined);
                            setEditing(template);
                          }}
                          aria-label={`Rename or regroup ${template.name}`}
                          className="flex h-8 w-8 items-center justify-center rounded-md text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                        >
                          <Pencil className="h-4 w-4" />
                        </button>
                        <button
                          type="button"
                          onClick={() => setDeleting(template)}
                          aria-label={`Delete ${template.name}`}
                          className="flex h-8 w-8 items-center justify-center rounded-md text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                        >
                          <Trash2 className="h-4 w-4" />
                        </button>
                      </div>
                    </div>
                  ))}
                </Card>
              </section>
            ))
          )}
        </div>
      )}

      {editing ? (
        <TemplateDialog
          key={editing.id}
          open
          busy={isPending}
          groups={names}
          error={error}
          title="Edit template"
          description="Change the template name or move it to another group."
          confirmLabel="Save changes"
          initialName={editing.name}
          initialGroup={editing.group ?? ""}
          onClose={() => setEditing(null)}
          onSubmit={save}
        />
      ) : null}

      <RxDialog
        open={deleting !== null}
        onClose={() => setDeleting(null)}
        title="Delete template"
        description={deleting ? `“${deleting.name}” will be removed. Prescriptions you already wrote are not affected.` : undefined}
      >
        <div className="flex justify-end gap-2 pt-2">
          <button type="button" onClick={() => setDeleting(null)} disabled={isPending} className={dialogCancel}>
            Cancel
          </button>
          <button type="button" onClick={remove} disabled={isPending} className={cn(dialogConfirm, "bg-[#dc2626] hover:bg-[#b91c1c]")}>
            Delete
          </button>
        </div>
      </RxDialog>
    </>
  );
}
