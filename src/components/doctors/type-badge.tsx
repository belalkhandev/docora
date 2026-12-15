import { Badge } from "@/components/ui/badge";
import { capitalize } from "@/lib/utils";
import type { DoctorType } from "@/types/doctor";

const tones = {
  medical: "neutral",
  dental: "brand",
} as const satisfies Record<DoctorType, string>;

export function TypeBadge({ type }: { type: DoctorType }) {
  return (
    <Badge tone={tones[type]} className="shrink-0">
      {capitalize(type)}
    </Badge>
  );
}
