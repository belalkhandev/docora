import { CalendarDays, Clock, Hash, MapPin, Stethoscope } from "lucide-react";
import { useState } from "react";
import { DateTile, EmptyState, PageHeader, PersonTabs, PortalLayout, StatusBadge, cardClass, relativeDay, type PortalPerson } from "@/components/portal/portal-layout";
import { daysFromToday, firstName, formatShort, formatTime } from "@/lib/portal";
import { cn } from "@/lib/utils";

interface Item {
  id: number;
  patient: string;
  doctor: string | null;
  chamber: string | null;
  date: string;
  serial: number | string | null;
  time: string | null;
  status: "pending" | "confirmed" | "completed" | "cancelled";
}

export default function Appointments({ phone, people, upcoming, history }: { phone: string; people: PortalPerson[]; upcoming: Item[]; history: Item[] }) {
  const [who, setWho] = useState("all");
  const multiple = people.length > 1;
  const keep = (item: Item) => who === "all" || item.patient.trim().toLowerCase() === who.trim().toLowerCase();
  const next = upcoming.filter(keep);
  const past = history.filter(keep);

  return (
    <PortalLayout title="Appointments" phone={phone} active="appointments">
      <PageHeader title="Appointments" description="Upcoming visits and your history with each doctor.">
        {multiple ? (
          <PersonTabs
            options={[{ key: "all", label: "Everyone" }, ...people.map((item) => ({ key: item.name, label: firstName(item.name) }))]}
            value={who}
            onChange={setWho}
          />
        ) : null}
      </PageHeader>

      {next.length > 0 ? (
        <div className="mt-7 grid gap-4 md:grid-cols-2">
          {next.map((item) => (
            <section key={item.id} className="relative overflow-hidden rounded-2xl bg-brand-700 p-6 text-white shadow-lg shadow-brand-900/15">
              <span className="pointer-events-none absolute -right-14 -top-14 h-44 w-44 rounded-full bg-white/10" aria-hidden />
              <div className="relative">
                <div className="flex items-center justify-between gap-3">
                  <p className="text-sm font-medium text-brand-100">Upcoming{multiple ? ` · ${firstName(item.patient)}` : ""}</p>
                  <span className="rounded-full bg-white/15 px-3 py-1 text-xs font-medium">{relativeDay(daysFromToday(item.date))}</span>
                </div>
                <p className="mt-4 text-2xl font-semibold leading-none md:text-3xl">{formatShort(item.date)}</p>
                <div className="mt-5 grid gap-2.5 text-sm text-brand-50 sm:grid-cols-2">
                  {item.time ? <Detail icon={Clock}>{formatTime(item.time)}</Detail> : null}
                  {item.serial ? <Detail icon={Hash}>Serial {item.serial}</Detail> : null}
                  {item.doctor ? <Detail icon={Stethoscope}>{item.doctor}</Detail> : null}
                  {item.chamber ? <Detail icon={MapPin}>{item.chamber}</Detail> : null}
                </div>
                <p className="mt-5 border-t border-white/20 pt-4 text-[13px] font-medium">{item.status === "confirmed" ? "Confirmed" : "Awaiting confirmation"}</p>
              </div>
            </section>
          ))}
        </div>
      ) : null}

      <h2 className="mt-10 text-lg font-semibold">History</h2>
      <div className={cn(cardClass, "mt-4 overflow-hidden")}>
        {past.length === 0 ? <EmptyState icon={CalendarDays} title="No appointments yet" text="Visits you book with a doctor show up here." /> : null}
        <ul className="divide-y divide-slate-100">
          {past.map((item) => (
            <li key={item.id} className="flex items-center gap-4 px-4 py-4 md:px-6">
              <DateTile value={item.date} muted />
              <div className="min-w-0 flex-1">
                <p className="truncate font-medium">{item.doctor ?? "Doctor"}</p>
                <p className="mt-0.5 truncate text-sm text-slate-500">
                  {[multiple ? `For ${firstName(item.patient)}` : "", item.chamber, item.serial ? `Serial ${item.serial}` : ""].filter(Boolean).join(" · ")}
                </p>
              </div>
              <StatusBadge status={item.status} />
            </li>
          ))}
        </ul>
      </div>
    </PortalLayout>
  );
}

function Detail({ icon: Icon, children }: { icon: typeof Clock; children: React.ReactNode }) {
  return (
    <p className="flex min-w-0 items-center gap-2.5">
      <Icon className="h-4 w-4 shrink-0" aria-hidden />
      <span className="truncate">{children}</span>
    </p>
  );
}
