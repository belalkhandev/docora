import { Badge } from "@/components/ui/badge";
import { capitalize } from "@/lib/utils";
import type { AppointmentStatus } from "@/types/appointment";

const tones = {
  pending: "warning",
  confirmed: "brand",
  completed: "success",
  cancelled: "neutral",
} as const satisfies Record<AppointmentStatus, string>;

export function AppointmentStatusBadge({ status }: { status: AppointmentStatus }) {
  return <Badge tone={tones[status]}>{capitalize(status)}</Badge>;
}
