import { Head } from "@inertiajs/react";
import { settingsPage } from "@/components/settings/settings-layout";
import { LayoutEditor } from "@/components/prescription/layout-editor";
import { mapChamber } from "@/lib/map";
import type { RxSettings } from "@/types/prescription";

interface Props {
  doctor: Parameters<typeof LayoutEditor>[0]["doctor"];
  chambers: Parameters<typeof mapChamber>[0][];
  settings: RxSettings;
}

export default function Layout({ doctor, chambers, settings }: Props) {
  return (
    <>
      <Head title="Writing layout · Dashboard" />
      <LayoutEditor doctor={doctor} chamber={chambers[0] ? mapChamber(chambers[0]) : null} settings={settings} />
    </>
  );
}

Layout.layout = settingsPage;
