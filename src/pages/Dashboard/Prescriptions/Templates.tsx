import { Head, Link, router } from "@inertiajs/react";
import { LayoutGrid, LayoutTemplate, List, Pencil, Plus, Search, Trash2 } from "lucide-react";
import { useMemo, useState, useTransition, type ReactNode } from "react";
import { deleteRxTemplate, updateRxTemplate } from "@/actions/prescriptions";
import { PageHeader } from "@/components/layout/page-header";
import { RxDialog, dialogCancel, dialogConfirm } from "@/components/prescription/dialog";
import { TemplateDialog } from "@/components/prescription/template-dialog";
import { TemplatePreview } from "@/components/prescription/template-preview";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Select } from "@/components/ui/select";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { matchesTemplate, sortTemplates, templateGroupNames, templateSummary } from "@/lib/prescription/templates";
import { setPendingTemplate } from "@/lib/prescription/resume";
import { toastAction } from "@/lib/toast";
import { useStoredState } from "@/lib/use-stored-state";
import { cn } from "@/lib/utils";
import { mapChamber } from "@/lib/map";
import type { SheetDoctor } from "@/components/prescription/sheet";
import type { RxSettings, RxTemplate } from "@/types/prescription";

interface Props {
  templates: unknown[];
  settings: RxSettings;
  doctor: SheetDoctor;
  chambers: Parameters<typeof mapChamber>[0][];
  writing: { id: number; patient: string } | null;
}

function RxThumb() {
  return (
    <span
      aria-hidden
      className="flex h-12 w-10 shrink-0 flex-col gap-[3px] rounded-[5px] border border-slate-200 bg-white px-1.5 pt-1.5 shadow-sm"
    >
      <span className="flex items-end justify-between">
        <span className="font-display text-[11px] font-bold italic leading-none text-[#136AFB]">Rx</span>
        <span className="h-[2px] w-2.5 rounded-full bg-slate-200" />
      </span>
      <span className="h-px w-full bg-slate-200" />
      <span className="mt-0.5 h-[2px] w-full rounded-full bg-slate-200" />
      <span className="h-[2px] w-4/5 rounded-full bg-slate-200" />
      <span className="h-[2px] w-full rounded-full bg-slate-200" />
      <span className="h-[2px] w-3/5 rounded-full bg-slate-200" />
    </span>
  );
}

const VIEWS = [
  { key: "grid", label: "Grid view", icon: LayoutGrid },
  { key: "list", label: "List view", icon: List },
] as const;

/** Enough medicines to tell two templates apart, while the cards in a row stay the same height. */
const CARD_MEDICINES = 4;

function TemplateCard({ template, actions }: { template: RxTemplate; actions: ReactNode }) {
  const diagnoses = template.content.diagnoses.map((item) => item.text.trim()).filter(Boolean);
  const medicines = template.content.medicines.map((item) => item.name.trim()).filter(Boolean);
  const more = medicines.length - CARD_MEDICINES;

  return (
    <li className="flex min-w-0 flex-col rounded-lg border border-slate-200 bg-white transition-shadow hover:shadow-md">
      <div className="flex items-center gap-3 px-4 pt-4">
        <RxThumb />
        <div className="min-w-0 flex-1">
          <p className="truncate text-sm font-semibold text-slate-900" title={template.name}>
            {template.name}
          </p>
          <p className="mt-0.5 truncate text-xs text-slate-500">{template.group?.trim() || "Ungrouped"}</p>
        </div>
      </div>
      <div className="flex-1 px-4 py-3 text-sm">
        {diagnoses.length > 0 ? <p className="mb-1.5 truncate font-medium text-slate-700">{diagnoses.join(", ")}</p> : null}
        {medicines.length > 0 ? (
          <ul className="space-y-0.5 text-slate-600">
            {medicines.slice(0, CARD_MEDICINES).map((name, index) => (
              <li key={index} className="truncate">
                {name}
              </li>
            ))}
            {more > 0 ? <li className="text-xs text-slate-500">+{more} more</li> : null}
          </ul>
        ) : (
          <p className="text-slate-500">No medicines</p>
        )}
      </div>
      <p className="truncate px-4 pb-3 text-xs text-slate-500">{templateSummary(template)}</p>
      <div className="flex items-center gap-1 border-t border-slate-100 px-4 py-2.5 [&>:first-child]:mr-auto">{actions}</div>
    </li>
  );
}

const ALL = "\u0000all";
const UNGROUPED = "\u0000ungrouped";

export default function Templates({ templates: raw, settings, doctor, chambers, writing }: Props) {
  const templates = useMemo(() => camel<RxTemplate[]>(raw), [raw]);
  const [view, setView] = useStoredState<"grid" | "list">("rx-templates-view", "grid");
  const [query, setQuery] = useState("");
  const [filter, setFilter] = useState<string>(ALL);
  const [editing, setEditing] = useState<RxTemplate | null>(null);
  const [deleting, setDeleting] = useState<RxTemplate | null>(null);
  const [previewing, setPreviewing] = useState<RxTemplate | null>(null);
  const [error, setError] = useState<string | undefined>();
  const [isPending, startTransition] = useTransition();

  const names = templateGroupNames(templates);
  const hasUngrouped = templates.some((template) => !template.group?.trim());
  const term = query.trim().toLowerCase();
  const visible = templates.filter((template) => {
    const group = template.group?.trim() ?? "";
    const inGroup = filter === ALL || (filter === UNGROUPED ? group === "" : group.toLowerCase() === filter.toLowerCase());

    return inGroup && matchesTemplate(template, term);
  });
  const rows = sortTemplates(visible);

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

  function use(template: RxTemplate, mode: "merge" | "replace") {
    setPendingTemplate({ id: template.id, mode });
    router.visit(routes.rxWrite);
  }

  function remove() {
    if (!deleting) return;
    startTransition(async () => {
      const result = await toastAction(deleteRxTemplate(deleting.id), "Deleting template…");
      if (result.ok) setDeleting(null);
    });
  }

  const actions = (template: RxTemplate) => (
    <>
      <button
        type="button"
        onClick={() => setPreviewing(template)}
        aria-label={`Quick view ${template.name}`}
        className="mr-1 rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:border-[#136AFB] hover:bg-blue-50 hover:text-[#136AFB]"
      >
        Quick view
      </button>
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
    </>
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
        <div className="space-y-4">
          <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div className="relative w-full sm:w-80">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
              <input
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Search by template or group name"
                aria-label="Search templates"
                className="h-10 w-full rounded-md border border-slate-200 bg-white pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
              />
            </div>
            <div className="w-full sm:w-48">
              <Select aria-label="Filter by group" value={filter} onChange={(event) => setFilter(event.target.value)} searchable={names.length >= 6} searchPlaceholder="Search group">
                <option value={ALL}>All groups</option>
                {names.map((name) => (
                  <option key={name} value={name}>
                    {name}
                  </option>
                ))}
                {hasUngrouped ? <option value={UNGROUPED}>Ungrouped</option> : null}
              </Select>
            </div>
            <div className="flex items-center justify-between gap-3 sm:ml-auto">
              <span className="text-xs font-medium text-slate-500">
                {rows.length} of {templates.length}
              </span>
              <div role="group" aria-label="Template view" className="flex rounded-md border border-slate-200 bg-white p-0.5">
                {VIEWS.map(({ key, label, icon: Icon }) => (
                  <button
                    key={key}
                    type="button"
                    onClick={() => setView(key)}
                    aria-pressed={view === key}
                    aria-label={label}
                    title={label}
                    className={cn(
                      "flex h-8 w-8 items-center justify-center rounded",
                      view === key ? "bg-blue-50 text-[#136AFB]" : "text-slate-500 hover:text-slate-900",
                    )}
                  >
                    <Icon className="h-4 w-4" />
                  </button>
                ))}
              </div>
            </div>
          </div>

          {rows.length === 0 ? (
            <Card className="px-6 py-10 text-center text-sm text-slate-500">No template matches your search.</Card>
          ) : view === "grid" ? (
            <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
              {rows.map((template) => (
                <TemplateCard key={template.id} template={template} actions={actions(template)} />
              ))}
            </ul>
          ) : (
            <Card className="overflow-hidden">
              <ul className="divide-y divide-slate-100">
                {rows.map((template) => (
                  <li key={template.id} className="group flex items-center gap-3 px-4 py-3 transition-colors hover:bg-slate-50/70 sm:gap-4 sm:px-5">
                    <RxThumb />
                    <div className="min-w-0 flex-1">
                      <p className="flex items-baseline gap-2">
                        <span className="truncate text-sm font-semibold text-slate-900">{template.name}</span>
                        {template.group?.trim() ? (
                          <span className="shrink-0 truncate text-xs text-slate-400">{template.group.trim()}</span>
                        ) : null}
                      </p>
                      <p className="mt-0.5 truncate text-xs text-slate-500">{templateSummary(template)}</p>
                    </div>
                    <div className="flex shrink-0 items-center gap-1">
                      {actions(template)}
                    </div>
                  </li>
                ))}
              </ul>
            </Card>
          )}
        </div>
      )}

      <TemplatePreview
        template={previewing}
        doctor={doctor}
        chamber={chambers[0] ? mapChamber(chambers[0]) : null}
        layout={settings.layout}
        print={settings.print}
        patient={writing?.patient}
        onClose={() => setPreviewing(null)}
        onUse={use}
      />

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
