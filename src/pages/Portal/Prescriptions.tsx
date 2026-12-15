import { Link } from "@inertiajs/react";
import { ChevronRight, FileText, Pill } from "lucide-react";
import { useState } from "react";
import { DateTile, EmptyState, PageHeader, PersonTabs, PortalLayout, cardClass, type PortalPerson } from "@/components/portal/portal-layout";
import { firstName } from "@/lib/portal";
import { cn } from "@/lib/utils";

interface Item {
  id: number;
  number: string | null;
  patient: string;
  doctor: string | null;
  date: string;
  diagnoses: string[];
  medicines: number;
}

export default function Prescriptions({ phone, people, prescriptions }: { phone: string; people: PortalPerson[]; prescriptions: Item[] }) {
  const [who, setWho] = useState("all");
  const multiple = people.length > 1;
  const rows = prescriptions.filter((item) => who === "all" || item.patient === who);

  return (
    <PortalLayout title="Prescriptions" phone={phone} active="prescriptions">
      <PageHeader title="Prescriptions" description={`${rows.length} ${rows.length === 1 ? "prescription" : "prescriptions"} from your doctors`}>
        {multiple ? (
          <PersonTabs
            options={[{ key: "all", label: "Everyone" }, ...people.map((item) => ({ key: item.name, label: firstName(item.name) }))]}
            value={who}
            onChange={setWho}
          />
        ) : null}
      </PageHeader>

      <div className={cn(cardClass, "mt-7 overflow-hidden")}>
        {rows.length === 0 ? <EmptyState icon={FileText} title="No prescriptions yet" text="They appear here as soon as your doctor completes one." /> : null}
        <ul className="divide-y divide-slate-100">
          {rows.map((item) => (
            <li key={item.id}>
              <Link href={`/patient/prescriptions/${item.id}`} className="group flex items-center gap-4 px-4 py-4 transition-colors hover:bg-slate-50 md:px-6">
                <DateTile value={item.date} />
                <div className="min-w-0 flex-1">
                  <p className="truncate font-medium">{item.doctor ?? "Doctor"}</p>
                  <p className="mt-0.5 truncate text-sm text-slate-500">
                    {[multiple ? `For ${firstName(item.patient)}` : "", item.diagnoses.join(", ")].filter(Boolean).join(" · ") || item.number || "Prescription"}
                  </p>
                </div>
                <span className="hidden items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-[13px] font-medium text-emerald-700 sm:inline-flex">
                  <Pill className="h-3.5 w-3.5" aria-hidden />
                  {item.medicines} {item.medicines === 1 ? "medicine" : "medicines"}
                </span>
                <ChevronRight className="h-5 w-5 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5" aria-hidden />
              </Link>
            </li>
          ))}
        </ul>
      </div>
    </PortalLayout>
  );
}
