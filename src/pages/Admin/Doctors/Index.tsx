import { Head } from "@inertiajs/react";
import { DoctorFilters } from "@/components/doctors/doctor-filters";
import { DoctorStats } from "@/components/doctors/doctor-stats";
import { DoctorTable } from "@/components/doctors/doctor-table";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { buildDoctorListQuery } from "@/lib/doctors/search-params";
import type { Paginated } from "@/types/api";
import type { DoctorListParams, DoctorStats as Stats, DoctorStatus, DoctorSummary } from "@/types/doctor";

interface Props {
  doctors: unknown;
  stats: Stats;
  specialties: string[];
  filters: { search: string | null; specialty: string | null; status: DoctorStatus | null };
}

export default function AdminDoctorsIndex({ doctors: raw, stats, specialties, filters }: Props) {
  const doctors = camel<Paginated<DoctorSummary>>(raw);
  const params: DoctorListParams = {
    search: filters.search ?? undefined,
    specialty: filters.specialty ?? undefined,
    status: filters.status ?? undefined,
  };

  return (
    <>
      <Head title="Doctors · Admin" />
      <PageHeader title="Doctors" />
      <div className="space-y-5">
        <DoctorStats stats={stats} />
        <Card>
          <div className="border-b border-slate-100 p-4 sm:p-5">
            <DoctorFilters specialties={specialties} values={params} />
          </div>
          <DoctorTable doctors={doctors.data} />
          <Pagination
            meta={doctors.meta}
            hrefForPage={(page) => `${routes.adminDoctors}${buildDoctorListQuery({ ...params, page })}`}
          />
        </Card>
      </div>
    </>
  );
}
