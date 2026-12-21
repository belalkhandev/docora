import { Head } from "@inertiajs/react";
import { QueueBoard, type QueueProps } from "@/components/dashboard/queue-board";
import { routes } from "@/config/site";

export default function OrgQueue(props: QueueProps) {
  return (
    <>
      <Head title="Live queue · Docora" />
      <QueueBoard {...props} basePath={routes.orgAppointments} />
    </>
  );
}
