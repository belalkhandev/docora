import { Head } from "@inertiajs/react";
import { OfflinePage } from "@/components/offline/offline-page";
import { routes } from "@/config/site";

export default function OrgOffline() {
  return (
    <>
      <Head title="No internet · Docora" />
      <OfflinePage home={{ href: routes.org, label: "Go to the front desk" }} works="Appointments, the live queue and patient bills of the last 90 days work without it." />
    </>
  );
}
