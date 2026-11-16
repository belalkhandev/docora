import { Head, Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import { ChamberForm } from "@/components/dashboard/chamber-form";
import { emptyChamber } from "@/components/dashboard/chambers-manager";
import { PageHeader } from "@/components/layout/page-header";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import type { HospitalOption } from "@/types/hospital";

export default function ChamberCreate({ hospitals }: { hospitals: HospitalOption[] }) {
  return (
    <>
      <Head title="New chamber · Dashboard" />
      <PageHeader
        title="New chamber"
        actions={
          <Link href={routes.dashboardChambers} className={buttonStyles({ variant: "secondary", size: "sm" })}>
            <ArrowLeft className="h-4 w-4" />
            Back to chambers
          </Link>
        }
      />
      <div className="mx-auto max-w-4xl">
        <ChamberForm
          id={null}
          section="create"
          initialValues={emptyChamber}
          currency="BDT"
          hospitals={hospitals}
          returnTo={routes.dashboardChambers}
        />
      </div>
    </>
  );
}
