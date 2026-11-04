import { Head } from "@inertiajs/react";
import { AssistantsManager } from "@/components/dashboard/assistants-manager";
import { PageHeader } from "@/components/layout/page-header";
import { mapAssistant, mapChamber } from "@/lib/map";

interface Props {
  assistants: unknown[];
  chambers: Parameters<typeof mapChamber>[0][];
}

export default function AssistantsIndex({ assistants, chambers }: Props) {
  return (
    <>
      <Head title="Assistants · Dashboard" />
      <PageHeader title="Assistants" />
      <AssistantsManager
        assistants={assistants.map((item) => ({ ...mapAssistant(item), status: "active" as const }))}
        chambers={chambers.map(mapChamber).map(({ id, name, area }) => ({ id, name, area }))}
      />
    </>
  );
}
