import { Head } from "@inertiajs/react";
import { AppointmentForm } from "@/components/dashboard/appointment-form";
import { AppointmentStatusBadge } from "@/components/dashboard/appointment-status-badge";
import { PageHeader } from "@/components/layout/page-header";
import { patientValuesFrom } from "@/components/patient/patient-fields";
import { routes } from "@/config/site";
import { mapAppointment, mapChamber } from "@/lib/map";

interface Props {
  appointment: unknown;
  chambers: Parameters<typeof mapChamber>[0][];
}

export default function OrgAppointmentEdit({ appointment: raw, chambers }: Props) {
  const appointment = mapAppointment(raw);

  return (
    <>
      <Head title="Edit appointment · Docora" />
      <PageHeader title={`Edit ${appointment.reference}`} actions={<AppointmentStatusBadge status={appointment.status} />} />
      <AppointmentForm
        id={appointment.id}
        basePath={routes.orgAppointments}
        chambers={chambers.map(mapChamber).filter((item) => item.isActive || item.id === appointment.chamberId)}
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
