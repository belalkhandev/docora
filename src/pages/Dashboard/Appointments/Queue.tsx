import { Head } from "@inertiajs/react";
import { QueueBoard, type QueueProps } from "@/components/dashboard/queue-board";
import { routes } from "@/config/site";

export default function QueueIndex(props: QueueProps) {
  return (
    <>
      <Head title="Live queue · Appointments · Dashboard" />
      <QueueBoard {...props} basePath={routes.dashboardAppointments} />
    </>
  );
}
