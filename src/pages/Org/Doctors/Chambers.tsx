import { Head, Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import { ChambersManager } from "@/components/dashboard/chambers-manager";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { mapChamber } from "@/lib/map";
import type { HospitalOption } from "@/types/hospital";

interface Props {
  membershipId: number;
  doctor: { name: string };
  chambers: Parameters<typeof mapChamber>[0][];
  hospitals: HospitalOption[];
}

export default function OrgDoctorChambers({ membershipId, doctor, chambers, hospitals }: Props) {
  return (
    <>
      <Head title={`Chambers of ${doctor.name} · Docora`} />
      <Link href={routes.orgDoctors} className={buttonStyles({ variant: "ghost", size: "sm", className: "mb-3" })}>
        <ArrowLeft className="h-4 w-4" />
        Back to doctors
      </Link>
      <ChambersManager chambers={chambers.map(mapChamber)} currency="BDT" hospitals={hospitals} headerTitle={`Chambers of ${doctor.name}`} basePath={routes.orgDoctorChambers(membershipId)} />
      <p className="mt-4 text-sm text-slate-500">Only the chambers your organization added are listed. {doctor.name} manages any other chamber from their own panel.</p>
    </>
  );
}
