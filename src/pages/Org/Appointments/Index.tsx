import { Head, Link } from "@inertiajs/react";
import { CalendarCheck, CalendarClock, CalendarDays, Hourglass, Plus, Stethoscope, Tv } from "lucide-react";
import { useState } from "react";
import { AppointmentFilters } from "@/components/dashboard/appointment-filters";
import { AppointmentList } from "@/components/dashboard/appointment-list";
import { AppointmentModal, type AppointmentPrefill } from "@/components/dashboard/appointment-modal";
import { PageHeader } from "@/components/layout/page-header";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Pager } from "@/components/ui/pager";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { followUpOf } from "@/lib/appointments/follow-up";
import { buildAppointmentQuery, type AppointmentQuery } from "@/lib/appointments/query";
import { mapAppointment, mapChamber } from "@/lib/map";
import { capitalize, cn } from "@/lib/utils";
import type { PaginationMeta } from "@/types/api";
import { APPOINTMENT_VIEWS, type Appointment, type AppointmentView } from "@/types/appointment";

interface Props {
  appointments: unknown[];
  pagination: PaginationMeta;
  stats: { today: number; pending: number; upcoming: number; completed: number };
  filters: { view: AppointmentView; search: string | null; doctor_id: number | null; chamber_id: number | null; status: AppointmentQuery["status"] | null; visit_type: AppointmentQuery["visitType"] | null; from: string | null; to: string | null; page: number };
  doctors: { id: number; name: string; chambers: Parameters<typeof mapChamber>[0][] }[];
  bills: { id: number; appointment_id: number; due: number }[] | null;
  canBook: boolean;
  canChangeStatus: boolean;
}

export default function OrgAppointments({ appointments, pagination, stats, filters, doctors: rawDoctors, bills, canBook, canChangeStatus }: Props) {
  const [adding, setAdding] = useState(false);
  const [followUp, setFollowUp] = useState<AppointmentPrefill | null>(null);
  const doctors = rawDoctors.map((doctor) => ({ ...doctor, chambers: doctor.chambers.map(mapChamber) }));
  const bookable = doctors.map((doctor) => ({ ...doctor, chambers: doctor.chambers.filter((chamber) => chamber.isActive) })).filter((doctor) => doctor.chambers.length > 0);
  const query: AppointmentQuery = {
    view: filters.view,
    search: filters.search ?? undefined,
    doctorId: filters.doctor_id ?? undefined,
    chamberId: filters.chamber_id ?? undefined,
    status: filters.status ?? undefined,
    visitType: filters.visit_type ?? undefined,
    from: filters.from ?? undefined,
    to: filters.to ?? undefined,
    page: filters.page,
  };
  const ranged = Boolean(query.from || query.to);
  const filtered = Boolean(query.search || query.doctorId || query.chamberId || query.status || query.visitType || ranged);
  const chambers = doctors.filter((doctor) => !query.doctorId || doctor.id === query.doctorId).flatMap((doctor) => doctor.chambers.map((chamber) => ({ id: chamber.id, name: query.doctorId ? chamber.name : `${doctor.name} · ${chamber.name}` })));
  const billOf = (appointment: Appointment) => {
    const own = (bills ?? []).filter((bill) => bill.appointment_id === appointment.id);
    if (own.length === 0) return { href: appointment.status === "cancelled" ? undefined : `${routes.orgBillNew}?appointment=${appointment.id}`, due: null };
    return { href: routes.orgBill((own.find((bill) => bill.due > 0) ?? own[0]).id), due: own.reduce((sum, bill) => sum + bill.due, 0) };
  };
  const cards = [
    { label: "Today", value: stats.today, icon: CalendarDays },
    { label: "Awaiting confirmation", value: stats.pending, icon: Hourglass },
    { label: "Upcoming", value: stats.upcoming, icon: CalendarClock },
    { label: "Completed", value: stats.completed, icon: CalendarCheck },
  ];

  return (
    <>
      <Head title="Appointments · Docora" />
      <PageHeader
        title="Appointments"
        lead="Appointments of your doctors, in the chambers your organization runs."
        actions={
          <div className="flex items-center gap-2">
            {canChangeStatus && doctors.length > 0 ? (
              <Link href={routes.orgQueue} className={buttonStyles({ variant: "secondary" })}>
                <Tv className="h-4 w-4" />
                Live queue
              </Link>
            ) : null}
            {canBook ? (
              <Button disabled={bookable.length === 0} onClick={() => setAdding(true)}>
                <Plus className="h-4 w-4" />
                Add appointment
              </Button>
            ) : null}
          </div>
        }
      />

      {adding ? <AppointmentModal open doctors={bookable} basePath={routes.orgAppointments} onClose={() => setAdding(false)} /> : null}
      {followUp ? <AppointmentModal open doctors={bookable} prefill={followUp} basePath={routes.orgAppointments} onClose={() => setFollowUp(null)} /> : null}

      {doctors.length === 0 ? (
        <Card className="flex flex-col items-center px-6 py-14 text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
            <Stethoscope className="h-6 w-6" />
          </span>
          <p className="mt-4 text-base font-semibold text-slate-900">No doctor is ready for appointments yet</p>
          <p className="mt-1 max-w-md text-sm text-slate-500">A doctor needs a published profile, an appointments plan or seat, and a chamber that your organization runs. The Doctors page shows what is missing for each one.</p>
          <Link href={routes.orgDoctors} className={buttonStyles({ className: "mt-5" })}>
            Go to doctors
          </Link>
        </Card>
      ) : (
        <div className="space-y-5">
          <div className="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
            {cards.map(({ label, value, icon: Icon }) => (
              <Card key={label} className="flex items-center gap-3 p-4">
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                  <Icon className="h-5 w-5" />
                </span>
                <div className="min-w-0">
                  <p className="text-2xl font-semibold leading-7 text-slate-900">{value}</p>
                  <p className="truncate text-xs text-slate-500">{label}</p>
                </div>
              </Card>
            ))}
          </div>

          <Card>
            <nav aria-label="Appointment views" className="flex gap-1 overflow-x-auto border-b border-slate-100 p-2">
              {APPOINTMENT_VIEWS.map((item) => {
                const current = item === query.view && !ranged;
                return (
                  <Link
                    key={item}
                    href={`${routes.orgAppointments}${buildAppointmentQuery({ ...query, view: item, from: undefined, to: undefined, page: undefined })}`}
                    aria-current={current ? "page" : undefined}
                    className={cn("whitespace-nowrap rounded-lg px-3.5 py-2 text-sm font-medium transition-colors", current ? "bg-brand-50 text-brand-700" : "text-slate-600 hover:bg-slate-100 hover:text-slate-900")}
                  >
                    {capitalize(item)}
                  </Link>
                );
              })}
            </nav>
            <AppointmentFilters doctors={doctors} chambers={chambers} values={query} />
            <AppointmentList
              appointments={appointments.map(mapAppointment)}
              showDate={query.view !== "today" || ranged}
              showDoctor
              billOf={bills ? billOf : undefined}
              canPrescribe={false}
              onFollowUp={(appointment) => setFollowUp(followUpOf(appointment))}
              actions={{ basePath: routes.orgAppointments, canBook, canChangeStatus, canEdit: canBook }}
              emptyLabel={filtered ? "No appointments match your filters." : "No appointments here yet."}
            />
            <Pager
              meta={camel<PaginationMeta>(pagination)}
              noun="appointments"
              className="border-t border-slate-100 px-5 py-3.5"
              hrefForPage={(page) => `${routes.orgAppointments}${buildAppointmentQuery({ ...query, page })}`}
            />
          </Card>
        </div>
      )}
    </>
  );
}
