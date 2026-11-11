import { Head } from "@inertiajs/react";
import Link from "next/link";
import { Pencil, Plus } from "lucide-react";
import { useTransition } from "react";
import { deleteHospital } from "@/actions/admin";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { Paginated } from "@/types/api";
import type { AdminHospitalRow } from "@/types/admin";

interface Props {
  hospitals: unknown;
  filters: { search: string | null };
}

export default function AdminHospitals({ hospitals: raw, filters }: Props) {
  const hospitals = camel<Paginated<AdminHospitalRow>>(raw);
  const [isPending, startTransition] = useTransition();

  function remove(hospital: AdminHospitalRow) {
    if (!window.confirm(`Delete ${hospital.name}?`)) return;
    startTransition(async () => {
      await toastAction(deleteHospital(hospital.id), "Deleting…");
    });
  }

  return (
    <>
      <Head title="Hospitals · Admin" />
      <PageHeader
        title="Hospitals"
        actions={
          <Link href="/admin/hospitals/new" className={buttonStyles({ size: "sm" })}>
            <Plus className="h-4 w-4" />
            Add hospital
          </Link>
        }
      />
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar path="/admin/hospitals" search={{ value: filters.search, placeholder: "Search by name" }} />
        </div>
        <DataTable
          headers={[{ label: "Name" }, { label: "Location" }, { label: "Type" }, { label: "", align: "right" }]}
          isEmpty={hospitals.data.length === 0}
          empty="No hospitals found."
        >
          {hospitals.data.map((hospital) => (
            <tr key={hospital.id}>
              <td className={`${cell} font-medium text-slate-900`}>
                {hospital.name} {hospital.featured ? <Badge tone="warning" className="ml-1">Featured</Badge> : null}
              </td>
              <td className={cell}>
                {hospital.area}, {hospital.city}
              </td>
              <td className={cell}>{hospital.ownership}</td>
              <td className={cell}>
                <div className="flex justify-end gap-1">
                  <Link href={`/admin/hospitals/${hospital.id}/edit`} aria-label={`Edit ${hospital.name}`} className={buttonStyles({ variant: "ghost", size: "icon" })}>
                    <Pencil className="h-4 w-4" />
                  </Link>
                  <Button size="sm" variant="danger" disabled={isPending} onClick={() => remove(hospital)}>
                    Delete
                  </Button>
                </div>
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination meta={hospitals.meta} noun="hospitals" hrefForPage={(page) => `/admin/hospitals${queryString({ search: filters.search, page })}`} />
      </Card>
    </>
  );
}
