import { Badge } from "@/components/ui/badge";
import { capitalize } from "@/lib/utils";
import type { DoctorStatus } from "@/types/doctor";

const tones = {
  published: "success",
  pending: "warning",
  draft: "neutral",
  suspended: "danger",
} as const satisfies Record<DoctorStatus, string>;

export function HiddenBadge() {
  return <Badge title="Patients cannot find or book this doctor">Hidden</Badge>;
}

export function UnclaimedBadge() {
  return <Badge tone="brand" title="Imported by Docora. The doctor has no login and cannot be booked online.">Not claimed</Badge>;
}

export function StatusBadge({ status }: { status: DoctorStatus }) {
  return <Badge tone={tones[status]}>{capitalize(status)}</Badge>;
}
