import { Link } from "@inertiajs/react";
import { ChevronRight } from "lucide-react";
import { useState } from "react";
import { PersonTabs, PortalLayout, type PortalPerson } from "@/components/portal/portal-layout";
import { firstName, formatDay } from "@/lib/portal";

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
      <h1 className="text-[28px] font-extrabold leading-tight tracking-tight md:text-4xl">Prescriptions</h1>
      <p className="mt-2 text-[15px] text-slate-600">
        {rows.length} {rows.length === 1 ? "prescription" : "prescriptions"} from your doctors
      </p>

      {multiple ? (
        <PersonTabs
          options={[{ key: "all", label: "Everyone" }, ...people.map((item) => ({ key: item.name, label: firstName(item.name) }))]}
          value={who}
          onChange={setWho}
        />
      ) : null}

      <div className="mt-6 rounded-[20px] bg-white px-5 py-1 md:px-7">
        {rows.length === 0 ? <p className="py-10 text-center text-sm text-slate-600">No prescriptions yet.</p> : null}
        {rows.map((item) => (
          <Link key={item.id} href={`/patient/prescriptions/${item.id}`} className="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-[#EEF1F7] py-5 first:border-t-0">
            <span className="w-[104px] shrink-0 text-sm font-bold text-[#5B6779]">{formatDay(item.date)}</span>
            <div className="min-w-0 flex-[1_1_240px]">
              <p className="text-base font-bold">{item.doctor ?? "Doctor"}</p>
              {item.diagnoses.length > 0 ? <p className="mt-0.5 text-sm text-slate-600">{item.diagnoses.join(", ")}</p> : null}
            </div>
            {multiple ? <span className="text-[13px] font-semibold text-[#5B6779]">For {firstName(item.patient)}</span> : null}
            <span className="w-24 text-[13px] text-[#5B6779]">{item.medicines} medicines</span>
            <ChevronRight className="h-[18px] w-[18px] text-[#5B6779]" aria-hidden />
          </Link>
        ))}
      </div>
    </PortalLayout>
  );
}
