import { ChevronRight, FlaskConical } from "lucide-react";
import { useState } from "react";
import { DateTile, EmptyState, PageHeader, PersonTabs, PortalLayout, cardClass } from "@/components/portal/portal-layout";
import { firstName } from "@/lib/portal";
import { cn } from "@/lib/utils";

interface Item {
  id: number;
  name: string;
  patient: string;
  place: string;
  date: string;
}

export default function Reports({ phone, reports }: { phone: string; reports: Item[] }) {
  const [who, setWho] = useState("all");
  const names = [...new Set(reports.map((item) => item.patient))];
  const multiple = names.length > 1;
  const rows = reports.filter((item) => who === "all" || item.patient === who);

  return (
    <PortalLayout title="Lab reports" phone={phone} active="reports">
      <PageHeader title="Lab reports" description={`${rows.length} ${rows.length === 1 ? "report" : "reports"} from your organizations`}>
        {multiple ? <PersonTabs options={[{ key: "all", label: "Everyone" }, ...names.map((name) => ({ key: name, label: firstName(name) }))]} value={who} onChange={setWho} /> : null}
      </PageHeader>
      <div className={cn(cardClass, "mt-7 overflow-hidden")}>
        {rows.length === 0 ? <EmptyState icon={FlaskConical} title="No lab reports yet" text="They appear here as soon as the organization uploads one." /> : null}
        <ul className="divide-y divide-slate-100">
          {rows.map((item) => (
            <li key={item.id}>
              <a href={`/patient/reports/${item.id}`} target="_blank" rel="noreferrer" className="group flex items-center gap-4 px-4 py-4 transition-colors hover:bg-slate-50 md:px-6">
                <DateTile value={item.date} />
                <div className="min-w-0 flex-1">
                  <p className="truncate font-medium">{item.name}</p>
                  <p className="mt-0.5 truncate text-sm text-slate-500">{[multiple ? `For ${firstName(item.patient)}` : "", item.place].filter(Boolean).join(" · ")}</p>
                </div>
                <ChevronRight className="h-5 w-5 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5" aria-hidden />
              </a>
            </li>
          ))}
        </ul>
      </div>
    </PortalLayout>
  );
}
