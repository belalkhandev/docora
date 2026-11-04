import { Head, Link } from "@inertiajs/react";
import { ArrowRight, Building2, CalendarClock, CalendarDays, ExternalLink, Hourglass } from "lucide-react";
import { AppointmentList } from "@/components/dashboard/appointment-list";
import { StatusBadge } from "@/components/doctors/status-badge";
import { PageHeader } from "@/components/layout/page-header";
import { buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { routes } from "@/config/site";
import { getProfileCompleteness } from "@/lib/doctors/helpers";
import { mapAppointment, mapDoctor, type SpecialtyRef } from "@/lib/map";

interface Props {
  stats: { today: number; pending: number; upcoming: number; completed: number };
  today: unknown[];
  profile: Parameters<typeof mapDoctor>[0];
  chambers: Parameters<typeof mapDoctor>[2];
  specialties: SpecialtyRef[];
}

export default function Overview({ stats, today, profile, chambers, specialties }: Props) {
  const doctor = mapDoctor(profile, specialties, chambers);
  const appointments = today.map(mapAppointment);
  const completeness = getProfileCompleteness(doctor);
  const isPublished = doctor.status === "published";
  const cards = [
    { label: "Today's appointments", value: stats.today, icon: CalendarDays },
    { label: "Awaiting confirmation", value: stats.pending, icon: Hourglass },
    { label: "Upcoming", value: stats.upcoming, icon: CalendarClock },
    { label: "Chambers", value: doctor.chambers.length, icon: Building2 },
  ];

  return (
    <>
      <Head title="Overview · Dashboard" />
      <PageHeader
        title={`Welcome back, ${doctor.title} ${doctor.lastName}`}
        actions={
          isPublished ? (
            <Link href={routes.doctorProfile(doctor.slug)} target="_blank" className={buttonStyles({ variant: "secondary" })}>
              <ExternalLink className="h-4 w-4" />
              View public profile
            </Link>
          ) : (
            <StatusBadge status={doctor.status} />
          )
        }
      />

      <div className="space-y-5">
        {isPublished ? null : (
          <div className="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Your profile is not public yet. Complete your profile and add a chamber; it goes live once our team verifies your registration.
          </div>
        )}

        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
          {cards.map(({ label, value, icon: Icon }) => (
            <Card key={label} className="flex items-center gap-3 p-4">
              <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-700">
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
          <CardHeader
            title="Today's serial list"
            description="Patients booked for today, in order of time."
            action={
              <Link href={routes.dashboardAppointments} className={buttonStyles({ variant: "ghost", size: "sm" })}>
                All appointments
                <ArrowRight className="h-3.5 w-3.5" />
              </Link>
            }
          />
          <AppointmentList appointments={appointments} showDate={false} emptyLabel="No appointments booked for today." />
        </Card>

        {completeness.percent < 100 ? (
          <Card>
            <CardHeader
              title="Profile completeness"
              description="Complete profiles receive more appointment requests."
              action={<span className="text-2xl font-semibold text-brand-700">{completeness.percent}%</span>}
            />
            <CardBody>
              <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                <div className="h-full rounded-full bg-brand-600" style={{ width: `${completeness.percent}%` }} />
              </div>
              <ul className="mt-4 grid gap-2 sm:grid-cols-2">
                {completeness.missing.map((item) => (
                  <li key={item} className="flex items-center gap-2.5 text-sm text-slate-600">
                    <span className="h-1.5 w-1.5 rounded-full bg-amber-400" />
                    {item}
                  </li>
                ))}
              </ul>
            </CardBody>
          </Card>
        ) : null}
      </div>
    </>
  );
}
