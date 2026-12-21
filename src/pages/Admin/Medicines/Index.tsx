import { Head } from "@inertiajs/react";
import { Globe, Pencil, Plus, Trash2 } from "lucide-react";
import { useState, useTransition } from "react";
import { deleteMedicine, setMedicineActive } from "@/actions/catalog";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { MedicineModal, type MedicineTarget } from "@/components/catalog/medicine-modal";
import { OwnerCell, ownerFilter } from "@/components/catalog/owner-cell";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { Paginated } from "@/types/api";
import type { CatalogOwner, MedicineRow } from "@/types/catalog";

type Row = MedicineRow & { owner: CatalogOwner };

interface Props {
  medicines: unknown;
  filters: { search: string | null; status: string | null; owner: string | null };
  forms: string[];
  activeCount: number;
}

export default function AdminMedicines({ medicines: raw, filters, forms, activeCount }: Props) {
  const medicines = camel<Paginated<Row>>(raw);
  const [target, setTarget] = useState<MedicineTarget | null>(null);
  const [deleting, setDeleting] = useState<Row | null>(null);
  const [isPending, startTransition] = useTransition();

  return (
    <>
      <Head title="Medicines · Admin" />
      <PageHeader
        title="Medicines"
        actions={
          <Button size="sm" onClick={() => setTarget({ row: null, mode: "save" })}>
            <Plus className="h-4 w-4" />
            Add medicine
          </Button>
        }
      />
      <p className="mb-4 text-sm text-slate-500">{activeCount.toLocaleString("en")} medicines are open to every doctor. Organizations and doctors also add their own, which you can check and open to everyone.</p>
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar
            path={routes.adminMedicines}
            search={{ value: filters.search, placeholder: "Brand, generic or company" }}
            selects={[
              ownerFilter(filters.owner),
              {
                name: "status",
                value: filters.status,
                placeholder: "On and off",
                options: [
                  { value: "active", label: "On" },
                  { value: "inactive", label: "Off" },
                ],
              },
            ]}
          />
        </div>
        <DataTable
          minWidth={860}
          headers={[{ label: "Medicine" }, { label: "Company" }, { label: "Added by" }, { label: "On" }, { label: "", align: "right" }]}
          isEmpty={medicines.data.length === 0}
          empty="No medicines match."
        >
          {medicines.data.map((row) => (
            <tr key={row.id} className={row.isActive ? undefined : "opacity-60"}>
              <td className={cell}>
                <div className="font-medium text-slate-900">{row.displayName}</div>
                <div className="text-xs text-slate-500">{row.generic || "No generic"}</div>
              </td>
              <td className={cell}>{row.company ?? "—"}</td>
              <td className={cell}>
                <OwnerCell owner={row.owner} />
              </td>
              <td className={cell}>
                <Switch
                  label={`${row.displayName} on`}
                  checked={row.isActive}
                  disabled={isPending}
                  onChange={(on) =>
                    startTransition(async () => {
                      await toastAction(setMedicineActive("admin", row.id, on), "Saving…");
                    })
                  }
                />
              </td>
              <td className={`${cell} text-right`}>
                <div className="flex justify-end gap-1">
                  {row.owner.forEveryone ? null : (
                    <Button size="sm" variant="secondary" disabled={isPending} onClick={() => setTarget({ row, mode: "everyone" })}>
                      <Globe className="h-4 w-4" />
                      Open to everyone
                    </Button>
                  )}
                  <Button size="sm" variant="ghost" aria-label={`Edit ${row.displayName}`} disabled={isPending} onClick={() => setTarget({ row, mode: "save" })}>
                    <Pencil className="h-4 w-4" />
                  </Button>
                  <Button size="sm" variant="ghost" aria-label={`Delete ${row.displayName}`} disabled={isPending} onClick={() => setDeleting(row)}>
                    <Trash2 className="h-4 w-4" />
                  </Button>
                </div>
              </td>
            </tr>
          ))}
        </DataTable>
        {medicines.meta.total > 0 ? (
          <Pagination meta={medicines.meta} noun="medicines" hrefForPage={(page) => `${routes.adminMedicines}${queryString({ ...filters, page })}`} />
        ) : null}
      </Card>

      <MedicineModal area="admin" target={target} forms={forms} onClose={() => setTarget(null)} />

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
            await toastAction(deleteMedicine("admin", deleting.id), "Deleting…");
            setDeleting(null);
          })
        }
      />
    </>
  );
}
