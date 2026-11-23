import { Head, Link } from "@inertiajs/react";
import { ExternalLink } from "lucide-react";
import {
  Alerts,
  AgeChart,
  AppointmentRequests,
  BookingsChart,
  GenderChart,
  StatCards,
  UpcomingSchedule,
  buildStatCards,
  type OverviewData,
} from "@/components/dashboard/overview-panels";
import { StatusBadge } from "@/components/doctors/status-badge";
import { PageHeader } from "@/components/layout/page-header";
import { buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { routes } from "@/config/site";
import { getProfileCompleteness } from "@/lib/doctors/helpers";
import { mapAppointment, mapDoctor, type SpecialtyRef } from "@/lib/map";

interface Props {
  profile: Parameters<typeof mapDoctor>[0];
  chambers: Parameters<typeof mapDoctor>[2];
  specialties: SpecialtyRef[];
  overview: OverviewData;
}

export default function Overview({ profile, chambers, specialties, overview }: Props) {
  const doctor = mapDoctor(profile, specialties, chambers);
  const completeness = getProfileCompleteness(doctor);
  const isPublished = doctor.status === "published";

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

        <Alerts alerts={overview.alerts} />

        <div className="grid gap-5 xl:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
          <StatCards cards={buildStatCards(overview)} />
          <BookingsChart trend={overview.trend} />
        </div>

        <div className="grid gap-5 xl:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
          <GenderChart demographics={overview.demographics} />
          <AgeChart demographics={overview.demographics} />
        </div>

        <div className="grid gap-5 xl:grid-cols-[minmax(0,7fr)_minmax(0,3fr)] xl:items-start">
          <UpcomingSchedule appointments={overview.schedule.map(mapAppointment)} canPrescribe={overview.access.prescriptions} />
          <div className="space-y-5">
            <AppointmentRequests requests={overview.requests.map(mapAppointment)} />
            {completeness.percent < 100 ? (
              <Card>
                <CardHeader title="Profile completeness" action={<span className="text-lg font-semibold text-brand-700">{completeness.percent}%</span>} />
                <CardBody>
                  <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                    <div className="h-full rounded-full bg-brand-600" style={{ width: `${completeness.percent}%` }} />
                  </div>
                  <ul className="mt-4 space-y-2">
                    {completeness.missing.map((item) => (
                      <li key={item} className="flex items-center gap-2.5 text-sm text-slate-600">
                        <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" />
                        {item}
                      </li>
                    ))}
                  </ul>
                </CardBody>
              </Card>
            ) : null}
          </div>
        </div>
      </div>
    </>
  );
}
