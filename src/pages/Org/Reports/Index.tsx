import { Head } from "@inertiajs/react";
import { cell, DataTable } from "@/components/admin/data-table";
import { PageHeader } from "@/components/layout/page-header";
import { Card, CardHeader } from "@/components/ui/card";

interface DoctorRow {
  doctor_id: number;
  name: string;
  specialty: string | null;
  joined_at: string | null;
  months: { month: string; prescriptions: number; appointments: number }[];
  prescriptions: number;
  appointments: number;
}

interface Props {
  report: {
    summary: { doctors: number; seats: number; seats_used: number; catalog: number | null };
    months: string[];
    doctors: DoctorRow[] | null;
  };
}

const monthLabel = (month: string) => new Intl.DateTimeFormat("en-GB", { month: "short", year: "2-digit" }).format(new Date(`${month}-01T00:00:00`));

export default function OrgReports({ report }: Props) {
  const { summary, months, doctors } = report;
  const tiles = [
    { label: "Doctors", value: summary.doctors },
    { label: "Seats used", value: `${summary.seats_used} / ${summary.seats}` },
    ...(summary.catalog !== null ? [{ label: "Medicines in your list", value: summary.catalog }] : []),
  ];

  return (
    <>
      <Head title="Reports · Docora" />
      <PageHeader title="Reports" lead="Counts only, by doctor and month, from the day each doctor joined. Patients, prescriptions and appointments stay private to the doctor." />
      <div className="space-y-4">
        <div className="grid gap-4 sm:grid-cols-3">
          {tiles.map((tile) => (
            <div key={tile.label} className="rounded-xl border border-slate-200 bg-white p-5">
              <p className="text-sm text-slate-500">{tile.label}</p>
              <p className="mt-1 text-3xl font-semibold tabular-nums text-slate-900">{tile.value}</p>
            </div>
          ))}
        </div>

        {doctors ? (
          <Card>
            <CardHeader title="Activity by doctor" description={`Last ${months.length} months. Each cell: prescriptions / appointments.`} />
            <DataTable
              headers={[{ label: "Doctor" }, ...months.map((month) => ({ label: monthLabel(month), align: "right" as const })), { label: "Total", align: "right" }]}
              minWidth={760}
              isEmpty={doctors.length === 0}
              empty="No doctors yet."
            >
              {doctors.map((doctor) => (
                <tr key={doctor.doctor_id}>
                  <td className={cell}>
                    <div className="font-medium text-slate-900">{doctor.name}</div>
                    <div className="text-xs text-slate-500">{doctor.specialty ?? ""}</div>
                  </td>
                  {doctor.months.map((month) => (
                    <td key={month.month} className={`${cell} text-right tabular-nums`}>
                      <span className="text-slate-900">{month.prescriptions}</span>
                      <span className="text-slate-400"> / {month.appointments}</span>
                    </td>
                  ))}
                  <td className={`${cell} text-right font-semibold tabular-nums text-slate-900`}>
                    {doctor.prescriptions}
                    <span className="font-normal text-slate-400"> / {doctor.appointments}</span>
                  </td>
                </tr>
              ))}
            </DataTable>
          </Card>
        ) : (
          <p className="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">Per-doctor activity is not shown for your account type or role.</p>
        )}
      </div>
    </>
  );
}
