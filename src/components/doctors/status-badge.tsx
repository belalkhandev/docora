import { Badge } from "@/components/ui/badge";
import { capitalize } from "@/lib/utils";
import type { DoctorStatus } from "@/types/doctor";

const tones = {
  published: "success",
  pending: "warning",
  draft: "neutral",
  suspended: "danger",
} as const satisfies Record<DoctorStatus, string>;

export function StatusBadge({ status }: { status: DoctorStatus }) {
  return <Badge tone={tones[status]}>{capitalize(status)}</Badge>;
}
