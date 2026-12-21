import { Head } from "@inertiajs/react";
import { FileUp, Pencil, Plus, Trash2 } from "lucide-react";
import { useState, useTransition, type ChangeEvent } from "react";
import { toast } from "sonner";
import { deleteMedicine, setMedicineActive } from "@/actions/catalog";
import { previewImport, startImport, type ImportPreview } from "@/actions/org";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { MedicineModal, type MedicineTarget } from "@/components/catalog/medicine-modal";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Modal } from "@/components/ui/modal";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { Paginated } from "@/types/api";
import type { MedicineRow } from "@/types/catalog";

type Row = MedicineRow & { forEveryone: boolean };

interface Props {
  medicines: unknown;
  filters: { search: string | null; status: string | null };
  forms: string[];
  activeCount: number;
  canManage: boolean;
  isPharma: boolean;
}

const statusTone = { new: "success", update: "neutral", error: "danger", duplicate: "warning" } as const;
const statusLabel = { new: "New", update: "Update", error: "Error", duplicate: "Repeated" } as const;

export default function OrgMedicines(props: Props) {
  const medicines = camel<Paginated<Row>>(props.medicines);
  const { filters, forms, activeCount, canManage, isPharma } = props;
  const [target, setTarget] = useState<MedicineTarget | null>(null);
  const [deleting, setDeleting] = useState<Row | null>(null);
  const [importing, setImporting] = useState(false);
  const [preview, setPreview] = useState<ImportPreview | null>(null);
  const [importError, setImportError] = useState<string | null>(null);
  const [isPending, startTransition] = useTransition();

  function toggle(row: Row, active: boolean) {
    startTransition(async () => {
      await toastAction(setMedicineActive("org", row.id, active), "Saving…");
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
              <Button size="sm" onClick={() => setTarget({ row: null, mode: "save" })}>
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
          headers={[{ label: "Medicine" }, { label: "Pack" }, { label: "Price" }, { label: "On" }, ...(canManage ? [{ label: "", align: "right" as const }] : [])]}
          isEmpty={medicines.data.length === 0}
          empty="No medicines yet. Add one, or import a CSV."
        >
          {medicines.data.map((row) => (
            <tr key={row.id} className={row.isActive ? undefined : "opacity-60"}>
              <td className={cell}>
                <div className="font-medium text-slate-900">
                  {row.displayName}
                  {row.forEveryone ? (
                    <Badge tone="success" className="ml-2">
                      Open to every doctor
                    </Badge>
                  ) : null}
                </div>
                <div className="text-xs text-slate-500">{row.generic}</div>
              </td>
              <td className={cell}>{row.pack ?? "—"}</td>
              <td className={cell}>{row.price ? `৳${row.price}` : "—"}</td>
              <td className={cell}>
                <Switch label={`${row.displayName} on`} checked={row.isActive} disabled={!canManage || isPending || row.forEveryone} onChange={(on) => toggle(row, on)} />
              </td>
              {canManage ? (
                <td className={`${cell} text-right`}>
                  {row.forEveryone ? null : (
                    <div className="flex justify-end gap-1">
                      <Button size="sm" variant="ghost" aria-label={`Edit ${row.displayName}`} disabled={isPending} onClick={() => setTarget({ row, mode: "save" })}>
                        <Pencil className="h-4 w-4" />
                      </Button>
                      <Button size="sm" variant="ghost" aria-label={`Delete ${row.displayName}`} disabled={isPending} onClick={() => setDeleting(row)}>
                        <Trash2 className="h-4 w-4" />
                      </Button>
                    </div>
                  )}
                </td>
              ) : null}
            </tr>
          ))}
        </DataTable>
        <Pagination
          meta={medicines.meta}
          noun="medicines"
          hrefForPage={(page) => `${routes.orgMedicines}${queryString({ search: filters.search, status: filters.status, page })}`}
        />
      </Card>

      <MedicineModal area="org" target={target} forms={forms} onClose={() => setTarget(null)} />

      <ConfirmDialog
        open={deleting !== null}
        title="Delete medicine"
        description={deleting ? `${deleting.displayName} is removed for good. A medicine that doctors have prescribed cannot be deleted; switch it off instead.` : ""}
        confirmLabel="Delete"
        destructive
        pending={isPending}
        onCancel={() => setDeleting(null)}
        onConfirm={() =>
          deleting &&
          startTransition(async () => {
            await toastAction(deleteMedicine("org", deleting.id), "Deleting…");
            setDeleting(null);
          })
        }
      />

      <Modal
        open={importing}
        onClose={() => setImporting(false)}
        title="Import medicines"
        description="A CSV with a header row: brand, generic, form, strength, pack, price. Rows that match an existing medicine update it, so importing the same file twice adds nothing."
        className="max-w-3xl"
        footer={
          <div className="flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setImporting(false)}>
              Cancel
            </Button>
            <Button disabled={isPending || !preview?.token} onClick={confirmImport}>
              Import {preview ? preview.counts.new + preview.counts.update : ""} medicines
            </Button>
          </div>
        }
      >
        <div className="space-y-5 px-6 py-6 sm:px-8">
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
        </div>
      </Modal>
    </>
  );
}
