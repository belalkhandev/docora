import { Head } from "@inertiajs/react";
import { settingsPage } from "@/components/settings/settings-layout";
import { PresetsEditor } from "@/components/prescription/presets-editor";
import type { RxSettings } from "@/types/prescription";

export default function Presets({ settings }: { settings: RxSettings }) {
  return (
    <>
      <Head title="Quick presets · Dashboard" />
      <PresetsEditor initial={settings.presets} />
    </>
  );
}

Presets.layout = settingsPage;
