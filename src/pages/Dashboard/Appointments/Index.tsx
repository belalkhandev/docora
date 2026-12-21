import { Head, Link } from "@inertiajs/react";
import { useState } from "react";
import { toast } from "sonner";
import { CalendarCheck, CalendarClock, CalendarDays, Hourglass, Plus, Tv } from "lucide-react";
import { AppointmentFilters } from "@/components/dashboard/appointment-filters";
import { AppointmentList } from "@/components/dashboard/appointment-list";
import { AppointmentModal, type AppointmentPrefill } from "@/components/dashboard/appointment-modal";
import { SmsOutbox } from "@/components/dashboard/sms-outbox";
import { PageHeader } from "@/components/layout/page-header";
import { buttonStyles } from "@/components/ui/button";
import { Pager } from "@/components/ui/pager";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { followUpOf } from "@/lib/appointments/follow-up";
import { buildAppointmentQuery, type AppointmentQuery } from "@/lib/appointments/query";
import { mapAppointment, mapChamber, mapSms } from "@/lib/map";
import { capitalize, cn } from "@/lib/utils";
import type { PaginationMeta } from "@/types/api";
import { APPOINTMENT_VIEWS, type AppointmentView } from "@/types/appointment";

interface Props {
  appointments: unknown[];
  pagination: PaginationMeta;
  stats: { today: number; pending: number; upcoming: number; completed: number } | null;
  filters: { view: AppointmentView; search: string | null; chamber_id: number | null; status: AppointmentQuery["status"] | null; visit_type: AppointmentQuery["visitType"] | null; from: string | null; to: string | null; page: number };
  chambers: Parameters<typeof mapChamber>[0][];
  sms: unknown[];
  canPrescribe: boolean;
  canRunQueue: boolean;
}

const emptyLabels: Record<AppointmentView, string> = {
  today: "No appointments for today.",
  upcoming: "No upcoming appointments.",
  past: "No past appointments.",
  all: "No appointments yet.",
};

export default function AppointmentsIndex({ appointments, pagination, stats, filters, chambers, sms, canPrescribe, canRunQueue }: Props) {
  const [adding, setAdding] = useState(false);
  const [followUp, setFollowUp] = useState<AppointmentPrefill | null>(null);
  const bookable = chambers.map(mapChamber).filter((chamber) => chamber.isActive);
  const query: AppointmentQuery = {
    view: filters.view,
    search: filters.search ?? undefined,
    chamberId: filters.chamber_id ?? undefined,
    status: filters.status ?? undefined,
    visitType: filters.visit_type ?? undefined,
    from: filters.from ?? undefined,
    to: filters.to ?? undefined,
    page: filters.page,
  };
  const ranged = Boolean(query.from || query.to);
  const filtered = Boolean(query.search || query.chamberId || query.status || query.visitType || ranged);
  const cards = stats
    ? [
        { label: "Today", value: stats.today, icon: CalendarDays },
        { label: "Awaiting confirmation", value: stats.pending, icon: Hourglass },
        { label: "Upcoming", value: stats.upcoming, icon: CalendarClock },
        { label: "Completed", value: stats.completed, icon: CalendarCheck },
      ]
    : [];

  return (
    <>
      <Head title="Appointments · Dashboard" />
      <PageHeader
        title="Appointments"
        actions={
          <div className="flex items-center gap-2">
            {canRunQueue ? (
              <Link href={routes.dashboardQueue} className={buttonStyles({ variant: "secondary" })}>
                <Tv className="h-4 w-4" />
                Live queue
              </Link>
            ) : null}
            <button type="button" onClick={() => (bookable.length > 0 ? setAdding(true) : toast.error("Switch on a chamber first to book appointments."))} className={buttonStyles()}>
              <Plus className="h-4 w-4" />
              Add appointment
            </button>
          </div>
        }
      />

      {adding ? <AppointmentModal open chambers={bookable} onClose={() => setAdding(false)} /> : null}
      {followUp ? <AppointmentModal open chambers={bookable} prefill={followUp} onClose={() => setFollowUp(null)} /> : null}

      <div className="space-y-5">
        {cards.length > 0 ? (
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
        ) : null}

        <Card>
          <nav aria-label="Appointment views" className="flex gap-1 overflow-x-auto border-b border-slate-100 p-2">
            {APPOINTMENT_VIEWS.map((item) => (
              <Link
                key={item}
                href={`${routes.dashboardAppointments}${buildAppointmentQuery({ ...query, view: item, from: undefined, to: undefined, page: undefined })}`}
                aria-current={item === query.view && !ranged ? "page" : undefined}
                className={cn(
                  "whitespace-nowrap rounded-lg px-3.5 py-2 text-sm font-medium transition-colors",
                  item === query.view && !ranged ? "bg-brand-50 text-brand-700" : "text-slate-600 hover:bg-slate-100 hover:text-slate-900",
                )}
              >
                {capitalize(item)}
              </Link>
            ))}
          </nav>
          <AppointmentFilters chambers={chambers.map(({ id, name }) => ({ id, name }))} values={query} />
          <AppointmentList
            appointments={appointments.map(mapAppointment)}
            showDate={query.view !== "today" || ranged}
            canPrescribe={canPrescribe}
            onFollowUp={bookable.length > 0 ? (appointment) => setFollowUp(followUpOf(appointment)) : undefined}
            emptyLabel={filtered ? "No appointments match your filters." : emptyLabels[query.view]}
          />
          <Pager
            meta={camel<PaginationMeta>(pagination)}
            noun="appointments"
            className="border-t border-slate-100 px-5 py-3.5"
            hrefForPage={(page) => `${routes.dashboardAppointments}${buildAppointmentQuery({ ...query, page })}`}
          />
        </Card>

        <SmsOutbox messages={sms.map(mapSms)} />
      </div>
    </>
  );
}
