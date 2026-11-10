import { Head } from "@inertiajs/react";
import { settingsPage } from "@/components/settings/settings-layout";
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
      <PrintLayoutEditor doctor={doctor} chamber={chambers[0] ? mapChamber(chambers[0]) : null} settings={settings} />
    </>
  );
}

PrintLayout.layout = settingsPage;
