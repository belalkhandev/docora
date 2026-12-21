import { Globe, Pencil, Plus, Trash2 } from "lucide-react";
import Link from "next/link";
import { useState, useTransition } from "react";
import { deleteTerm, openTermToEveryone, saveTerm, type CatalogArea } from "@/actions/catalog";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { OwnerCell, ownerFilter } from "@/components/catalog/owner-cell";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Field, Input } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";
import type { Paginated } from "@/types/api";
import type { CatalogTerm } from "@/types/catalog";

export interface TermManagerProps {
  kind: string;
  kinds: { value: string; label: string }[];
  items: unknown;
  filters: { search: string | null; owner?: string | null };
}

interface Props extends TermManagerProps {
  area: CatalogArea;
  canManage: boolean;
}

export function TermManager({ area, canManage, kind, kinds, items: raw, filters }: Props) {
  const items = camel<Paginated<CatalogTerm>>(raw);
  const isAdmin = area === "admin";
  const path = `/${area}/catalog/${kind}`;
  const label = kinds.find((item) => item.value === kind)?.label ?? kind;
  const [editing, setEditing] = useState<CatalogTerm | "new" | null>(null);
  const [values, setValues] = useState({ en: "", bn: "" });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [deleting, setDeleting] = useState<CatalogTerm | null>(null);
  const [opening, setOpening] = useState<CatalogTerm | null>(null);
  const [isPending, startTransition] = useTransition();

  const nameOf = (item: CatalogTerm) => item.en ?? item.bn ?? "";
  const editable = (item: CatalogTerm) => canManage && (isAdmin || !item.owner.forEveryone);

  function open(item: CatalogTerm | "new") {
    setErrors({});
    setValues(item === "new" ? { en: "", bn: "" } : { en: item.en ?? "", bn: item.bn ?? "" });
    setEditing(item);
  }

  function save() {
    if (editing === null) return;
    startTransition(async () => {
      const result = await toastAction(saveTerm(area, kind, editing === "new" ? null : editing.id, values), "Saving…");
      if (result.ok) setEditing(null);
      else setErrors(result.fieldErrors);
    });
  }

  const headers = [{ label: "Name" }, { label: "Name (বাংলা)" }, ...(isAdmin ? [{ label: "Added by" }] : []), { label: "Used" }, { label: "", align: "right" as const }];

  return (
    <>
      <PageHeader
        title="Clinical lists"
        actions={
          canManage ? (
            <Button size="sm" onClick={() => open("new")}>
              <Plus className="h-4 w-4" />
              Add item
            </Button>
          ) : null
        }
      />
      <nav aria-label="Lists" className="mb-5 flex flex-wrap gap-2">
        {kinds.map((item) => (
          <Link
            key={item.value}
            href={`/${area}/catalog/${item.value}`}
            aria-current={item.value === kind ? "page" : undefined}
            className={cn(
              "rounded-md border px-3 py-1.5 text-sm font-medium transition-colors",
              item.value === kind ? "border-brand-600 bg-brand-50 text-brand-700" : "border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900",
            )}
          >
            {item.label}
          </Link>
        ))}
      </nav>
      <p className="mb-4 text-sm text-slate-500">
        {isAdmin
          ? "Everything Docora, organizations and doctors have added. Open an item to everyone once you have checked it."
          : "Only what your organization added. Your member doctors find these while writing a prescription, next to Docora's own list."}
      </p>
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar key={kind} path={path} search={{ value: filters.search, placeholder: `Search ${label.toLowerCase()}` }} selects={isAdmin ? [ownerFilter(filters.owner ?? null)] : []} />
        </div>
        <DataTable headers={headers} isEmpty={items.data.length === 0} empty={filters.search || filters.owner ? "Nothing matches." : "Nothing here yet. Add the first item."}>
          {items.data.map((item) => (
            <tr key={item.id}>
              <td className={cell}>
                <span className="font-medium text-slate-900">{item.en ?? "—"}</span>
                {!isAdmin && item.owner.forEveryone ? (
                  <Badge tone="success" className="ml-2">
                    Open to every doctor
                  </Badge>
                ) : null}
              </td>
              <td className={cell}>{item.bn ?? "—"}</td>
              {isAdmin ? (
                <td className={cell}>
                  <OwnerCell owner={item.owner} />
                </td>
              ) : null}
              <td className={`${cell} tabular-nums`}>{item.uses > 0 ? item.uses : "—"}</td>
              <td className={`${cell} text-right`}>
                {editable(item) ? (
                  <div className="flex justify-end gap-1">
                    {isAdmin && !item.owner.forEveryone ? (
                      <Button size="sm" variant="secondary" disabled={isPending} onClick={() => setOpening(item)}>
                        <Globe className="h-4 w-4" />
                        Open to everyone
                      </Button>
                    ) : null}
                    <Button size="sm" variant="ghost" aria-label={`Edit ${nameOf(item)}`} disabled={isPending} onClick={() => open(item)}>
                      <Pencil className="h-4 w-4" />
                    </Button>
                    <Button
                      size="sm"
                      variant="ghost"
                      aria-label={`Delete ${nameOf(item)}`}
                      title={item.uses > 0 ? "Used on prescriptions, so it cannot be deleted" : undefined}
                      disabled={isPending || item.uses > 0}
                      onClick={() => setDeleting(item)}
                    >
                      <Trash2 className="h-4 w-4" />
                    </Button>
                  </div>
                ) : null}
              </td>
            </tr>
          ))}
        </DataTable>
        {items.meta.total > 0 ? (
          <Pagination meta={items.meta} noun="items" hrefForPage={(page) => `${path}${queryString({ search: filters.search, owner: filters.owner, page })}`} />
        ) : null}
      </Card>

      <FormModal
        open={editing !== null}
        onClose={() => setEditing(null)}
        title={editing === "new" ? `Add to ${label.toLowerCase()}` : "Edit item"}
        submitLabel="Save"
        pending={isPending}
        disabled={values.en.trim() === "" && values.bn.trim() === ""}
        onSubmit={save}
      >
        {editing !== null && editing !== "new" && editing.uses > 0 ? (
          <p className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Doctors have used this on prescriptions, so its printed name is fixed. You can still add or correct the other language.
          </p>
        ) : null}
        <Field label="Name" htmlFor="term-en" error={errors.en}>
          <Input id="term-en" value={values.en} maxLength={300} autoFocus onChange={(event) => setValues({ ...values, en: event.target.value })} aria-invalid={Boolean(errors.en)} />
        </Field>
        <Field label="Name (বাংলা)" htmlFor="term-bn" error={errors.bn} hint="Used on prescriptions printed in Bangla.">
          <Input id="term-bn" lang="bn" value={values.bn} maxLength={300} onChange={(event) => setValues({ ...values, bn: event.target.value })} aria-invalid={Boolean(errors.bn)} />
        </Field>
      </FormModal>

      <ConfirmDialog
        open={deleting !== null}
        title="Delete item"
        description={deleting ? `“${nameOf(deleting)}” is removed from the list for good.` : ""}
        confirmLabel="Delete"
        destructive
        pending={isPending}
        onCancel={() => setDeleting(null)}
        onConfirm={() =>
          deleting &&
          startTransition(async () => {
            await toastAction(deleteTerm(area, kind, deleting.id), "Deleting…");
            setDeleting(null);
          })
        }
      />

      <ConfirmDialog
        open={opening !== null}
        title="Open to everyone"
        description={opening ? `Every doctor on Docora will find “${nameOf(opening)}” while writing. ${opening.owner.name ?? "Whoever added it"} can no longer change it.` : ""}
        confirmLabel="Open to everyone"
        pending={isPending}
        onCancel={() => setOpening(null)}
        onConfirm={() =>
          opening &&
          startTransition(async () => {
            await toastAction(openTermToEveryone(kind, opening.id), "Saving…");
            setOpening(null);
          })
        }
      />
    </>
  );
}
