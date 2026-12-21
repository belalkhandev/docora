import { Head, Link } from "@inertiajs/react";
import { Building2 } from "lucide-react";
import { AppointmentForm } from "@/components/dashboard/appointment-form";
import { AppointmentStatusBadge } from "@/components/dashboard/appointment-status-badge";
import { emptyPatientValues, patientValuesFrom } from "@/components/patient/patient-fields";
import { PageHeader } from "@/components/layout/page-header";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { mapAppointment, mapChamber } from "@/lib/map";
import { toISODate } from "@/lib/utils";

interface Props {
  appointment: unknown | null;
  chambers: Parameters<typeof mapChamber>[0][];
}

export default function AppointmentFormPage({ appointment: raw, chambers: rawChambers }: Props) {
  const appointment = raw ? mapAppointment(raw) : null;
  const chambers = rawChambers.map(mapChamber).filter((item) => item.isActive || item.id === appointment?.chamberId);
  const chamber = chambers[0];

  if (!appointment && !chamber) {
    return (
      <>
        <Head title="Add appointment · Dashboard" />
        <PageHeader title="Add appointment" />
        <Card className="flex flex-col items-center px-6 py-14 text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
            <Building2 className="h-6 w-6" />
          </span>
          <p className="mt-4 text-base font-semibold text-slate-900">Switch on a chamber first</p>
          <p className="mt-1 max-w-sm text-sm text-slate-500">Appointments are booked into a chamber&apos;s visiting hours. Add a chamber or switch one on.</p>
          <Link href={routes.dashboardChambers} className={buttonStyles({ className: "mt-5" })}>
            Go to chambers
          </Link>
        </Card>
      </>
    );
  }

  if (appointment) {
    return (
      <>
        <Head title="Edit appointment · Dashboard" />
        <PageHeader title={`Edit ${appointment.reference}`} actions={<AppointmentStatusBadge status={appointment.status} />} />
        <AppointmentForm
          id={appointment.id}
          chambers={chambers}
          currency="BDT"
          serial={appointment.serialLabel}
          initialValues={{
            chamberId: appointment.chamberId,
            date: appointment.date,
            patient: patientValuesFrom(appointment),
            status: appointment.status,
            patientEmail: appointment.patientEmail ?? "",
            session: appointment.session,
            visitType: appointment.visitType,
          }}
        />
      </>
    );
  }

  return (
    <>
      <Head title="Add appointment · Dashboard" />
      <PageHeader title="Add appointment" />
      <AppointmentForm
        id={null}
        chambers={chambers}
        currency="BDT"
        initialValues={{ chamberId: chamber.id, date: toISODate(new Date()), patient: emptyPatientValues, status: "confirmed", patientEmail: "", session: null, visitType: "new" }}
      />
    </>
  );
}
