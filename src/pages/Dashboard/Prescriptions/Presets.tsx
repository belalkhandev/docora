import { Head } from "@inertiajs/react";
import { PresetsEditor } from "@/components/prescription/presets-editor";
import type { RxSettings } from "@/types/prescription";

export default function Presets({ settings }: { settings: RxSettings }) {
  return (
    <>
      <Head title="Preset data · Dashboard" />
      <PresetsEditor initial={settings.presets} />
    </>
  );
}
