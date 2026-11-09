import { Head } from "@inertiajs/react";
import { PageHeader } from "@/components/layout/page-header";
import { PrintLayoutEditor } from "@/components/prescription/print-layout-editor";
import { mapChamber } from "@/lib/map";
import type { RxSettings } from "@/types/prescription";

interface Props {
  doctor: Parameters<typeof PrintLayoutEditor>[0]["doctor"];
  chambers: Parameters<typeof mapChamber>[0][];
  settings: RxSettings;
}

export default function PrintLayout({ doctor, chambers, settings }: Props) {
  return (
    <>
      <Head title="Print setup · Dashboard" />
      <PageHeader title="Print setup" />
      <PrintLayoutEditor doctor={doctor} chamber={chambers[0] ? mapChamber(chambers[0]) : null} settings={settings} />
    </>
  );
}
