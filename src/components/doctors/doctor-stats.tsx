import { CircleCheck, Clock, FileText, Users } from "lucide-react";
import { Card } from "@/components/ui/card";
import type { DoctorStats as Stats } from "@/types/doctor";

export function DoctorStats({ stats }: { stats: Stats }) {
  const items = [
    { label: "Total doctors", value: stats.total, icon: Users, tone: "bg-brand-50 text-brand-700" },
    {
      label: "Published",
      value: stats.published,
      icon: CircleCheck,
      tone: "bg-emerald-50 text-emerald-700",
    },
    {
      label: "Pending review",
      value: stats.pending,
      icon: Clock,
      tone: "bg-amber-50 text-amber-700",
    },
    { label: "Drafts", value: stats.draft, icon: FileText, tone: "bg-slate-100 text-slate-600" },
  ];

  return (
    <div className="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
      {items.map(({ label, value, icon: Icon, tone }) => (
        <Card key={label} className="flex items-center gap-3 p-4">
          <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-md ${tone}`}>
            <Icon className="h-5 w-5" />
          </span>
          <div className="min-w-0">
            <p className="text-2xl font-semibold leading-7 text-slate-900">{value}</p>
            <p className="truncate text-xs text-slate-500">{label}</p>
          </div>
        </Card>
      ))}
    </div>
  );
}
