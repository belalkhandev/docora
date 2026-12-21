import { Badge } from "@/components/ui/badge";
import type { CatalogOwner } from "@/types/catalog";

export const ownerFilter = (value: string | null) => ({
  name: "owner",
  value,
  placeholder: "Added by anyone",
  options: [
    { value: "everyone", label: "Open to everyone" },
    { value: "organization", label: "Organizations only" },
    { value: "doctor", label: "Doctors only" },
  ],
  className: "sm:w-52",
});

export function OwnerCell({ owner }: { owner: CatalogOwner }) {
  return (
    <div className="space-y-1">
      <div className="text-slate-900">{owner.name ?? (owner.type === "docora" ? "Docora" : "—")}</div>
      {owner.forEveryone ? <Badge tone="success">Everyone</Badge> : <Badge tone={owner.type === "doctor" ? "warning" : "brand"}>{owner.type === "doctor" ? "This doctor only" : "Its doctors only"}</Badge>}
    </div>
  );
}
