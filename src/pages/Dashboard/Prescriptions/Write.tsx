import { Head } from "@inertiajs/react";
import { PrescriptionWriter } from "@/components/prescription/writer";
import { camel } from "@/lib/api/client";
import { mapAppointment, mapChamber } from "@/lib/map";
import type { RxDocument, RxSettings, RxTemplate } from "@/types/prescription";

interface Props {
  doctor: Parameters<typeof PrescriptionWriter>[0]["doctor"];
  chambers: Parameters<typeof mapChamber>[0][];
  settings: RxSettings;
  templates: unknown[];
  appointments: unknown[];
  document: unknown | null;
  templateMode?: boolean;
}

export default function Write({ doctor, chambers, settings, templates, appointments, document, templateMode = false }: Props) {
  const doc = document ? camel<RxDocument>(document) : null;

  return (
    <>
      <Head title="Prescription · Dashboard" />
      <PrescriptionWriter
        key={templateMode ? "template" : doc ? `${doc.id}-${doc.status}` : "new"}
        doctor={doctor}
        chambers={chambers.map(mapChamber)}
        settings={settings}
        templates={camel<RxTemplate[]>(templates)}
        appointments={appointments.map(mapAppointment)}
        document={doc}
        templateMode={templateMode}
      />
    </>
  );
}
