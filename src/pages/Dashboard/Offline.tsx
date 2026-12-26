import { Head, usePage } from "@inertiajs/react";
import { OfflinePage } from "@/components/offline/offline-page";
import { routes } from "@/config/site";

export default function Offline() {
  const { panel } = usePage<{ panel: { kind: string } | null }>().props;

  return (
    <>
      <Head title="No internet · Dashboard" />
      <OfflinePage
        home={{ href: panel?.kind === "assistant" ? routes.dashboardAppointments : routes.dashboard, label: "Go to the dashboard" }}
        works="Appointments, patients and prescriptions of the last 90 days work without it."
      />
    </>
  );
}
