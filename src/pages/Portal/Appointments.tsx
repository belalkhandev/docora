import { useState } from "react";
import { PersonTabs, PortalLayout, type PortalPerson } from "@/components/portal/portal-layout";
import { daysFromToday, firstName, formatDay, formatShort, formatTime } from "@/lib/portal";

interface Item {
  id: number;
  patient: string;
  doctor: string | null;
  chamber: string | null;
  date: string;
  serial: number | null;
  time: string | null;
  status: "pending" | "confirmed" | "completed" | "cancelled";
}

const statusStyle: Record<Item["status"], { label: string; className: string }> = {
  pending: { label: "Pending", className: "text-[#8A5A00]" },
  confirmed: { label: "Confirmed", className: "text-[#08439B]" },
  completed: { label: "Completed", className: "text-[#0B6B49]" },
  cancelled: { label: "Cancelled", className: "text-[#B42346]" },
};

export default function Appointments({ phone, people, upcoming, history }: { phone: string; people: PortalPerson[]; upcoming: Item[]; history: Item[] }) {
  const [who, setWho] = useState("all");
  const multiple = people.length > 1;
  const keep = (item: Item) => who === "all" || item.patient.trim().toLowerCase() === who.trim().toLowerCase();
  const next = upcoming.filter(keep);
  const past = history.filter(keep);

  return (
    <PortalLayout title="Appointments" phone={phone} active="appointments">
      <h1 className="text-[28px] font-extrabold leading-tight tracking-tight md:text-4xl">Appointments</h1>

      {multiple ? (
        <PersonTabs
          options={[{ key: "all", label: "Everyone" }, ...people.map((item) => ({ key: item.name, label: firstName(item.name) }))]}
          value={who}
          onChange={setWho}
        />
      ) : null}

      {next.map((item) => {
        const days = daysFromToday(item.date);

        return (
          <div key={item.id} className="mt-7 flex flex-wrap items-center justify-between gap-5 rounded-[20px] bg-[#0A5BD3] p-6 text-white md:p-7">
            <div>
              <p className="text-[13px] font-bold opacity-85">Upcoming appointment{multiple ? ` · ${firstName(item.patient)}` : ""}</p>
              <p className="mt-3 text-2xl font-extrabold leading-tight tracking-tight md:text-3xl">
                {formatShort(item.date)}
                {item.time ? ` · ${formatTime(item.time)}` : ""}
              </p>
              <p className="mt-2 text-[15px] opacity-90">
                {[item.doctor, item.chamber].filter(Boolean).join(", ")}
                {item.serial ? ` · Serial ${item.serial}` : ""}
              </p>
            </div>
            <span className="rounded-full bg-white px-4 py-2 text-[13px] font-extrabold text-[#08439B]">
              {item.status === "confirmed" ? "Confirmed" : "Awaiting confirmation"} · {days === 0 ? "today" : days === 1 ? "tomorrow" : `in ${days} days`}
            </span>
          </div>
        );
      })}

      <h2 className="mt-8 text-xl font-extrabold tracking-tight">History</h2>
      <div className="mt-3 rounded-[20px] bg-white px-5 py-1 md:px-7">
        {past.length === 0 ? <p className="py-10 text-center text-sm text-slate-600">No appointments yet.</p> : null}
        {past.map((item) => (
          <div key={item.id} className="flex flex-wrap items-center gap-x-5 gap-y-1.5 border-t border-[#EEF1F7] py-5 first:border-t-0">
            <span className="w-[104px] shrink-0 text-sm font-bold text-[#5B6779]">{formatDay(item.date)}</span>
            <div className="min-w-0 flex-[1_1_240px]">
              <p className="text-base font-bold">{item.doctor ?? "Doctor"}</p>
              <p className="mt-0.5 text-sm text-slate-600">
                {[item.chamber, item.serial ? `Serial ${item.serial}` : ""].filter(Boolean).join(" · ")}
              </p>
            </div>
            {multiple ? <span className="text-[13px] font-semibold text-[#5B6779]">For {firstName(item.patient)}</span> : null}
            <span className={`w-24 text-right text-[13px] font-bold ${statusStyle[item.status].className}`}>{statusStyle[item.status].label}</span>
          </div>
        ))}
      </div>
    </PortalLayout>
  );
}
