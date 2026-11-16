import { Head } from "@inertiajs/react";
import { ChambersManager } from "@/components/dashboard/chambers-manager";
import { routes } from "@/config/site";
import { mapChamber } from "@/lib/map";
import type { HospitalOption } from "@/types/hospital";

interface Props {
  chambers: Parameters<typeof mapChamber>[0][];
  hospitals: HospitalOption[];
}

export default function ChambersIndex({ chambers, hospitals }: Props) {
  return (
    <>
      <Head title="Chambers · Dashboard" />
      <ChambersManager
        chambers={chambers.map(mapChamber)}
        currency="BDT"
        hospitals={hospitals}
        headerTitle="Chambers"
        newHref={routes.dashboardChamberNew}
        detailsHref={routes.dashboardChamberShow}
      />
    </>
  );
}
