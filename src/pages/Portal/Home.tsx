import { Link, router } from "@inertiajs/react";
import { CalendarDays, ChevronRight, FileText } from "lucide-react";
import type { ReactNode } from "react";
import { PersonTabs, PortalLayout, type PortalPerson } from "@/components/portal/portal-layout";
import { daysFromToday, firstName, formatDay, formatShort, formatTime, greeting } from "@/lib/portal";
import { cn } from "@/lib/utils";

interface Last {
  id: number;
  number: string | null;
  date: string;
  doctor: string | null;
  diagnoses: string[];
  medicines: { name: string; generic: string; schedule: string }[];
  tests: string[];
  advices: string[];
}

interface Alert {
  kind: "prescription" | "follow_up";
  title: string;
  text: string;
  href: string;
  action: string;
}

interface Appointment {
  id: number;
  patient: string;
  doctor: string | null;
  chamber: string | null;
  date: string;
  serial: number | null;
  time: string | null;
  status: string;
}

interface HomeProps {
  phone: string;
  people: PortalPerson[];
  person_id: number | null;
  person: string | null;
  last: Last | null;
  alerts: Alert[];
  next_appointment: Appointment | null;
  last_appointment: Appointment | null;
  recent_appointments: Appointment[];
  recent_prescriptions: RecentPrescription[];
}

interface RecentPrescription {
  id: number;
  patient: string;
  doctor: string | null;
  date: string;
  diagnoses: string[];
}

const appointmentStatus: Record<string, { label: string; className: string }> = {
  pending: { label: "Pending", className: "text-[#8A5A00]" },
  confirmed: { label: "Confirmed", className: "text-[#08439B]" },
  completed: { label: "Completed", className: "text-[#0B6B49]" },
  cancelled: { label: "Cancelled", className: "text-[#B42346]" },
};

const tones = {
  prescription: { card: "border-[#F2D48E] bg-[#FFF6E0]", chip: "bg-[#FFE7A8]", ink: "text-[#7A4B00]", label: "New prescription", icon: FileText },
  follow_up: { card: "border-[#BFD4F8] bg-[#EAF1FE]", chip: "bg-[#CFE0FB]", ink: "text-[#08439B]", label: "Coming up", icon: CalendarDays },
};

export default function Home({ phone, people, person_id, person, last, alerts, next_appointment, last_appointment, recent_appointments, recent_prescriptions }: HomeProps) {
  const choose = (key: string) => router.get("/patient", { person: key }, { preserveScroll: true, preserveState: false });

  return (
    <PortalLayout title="Home" phone={phone} active="home">
      <h1 className="text-[28px] font-extrabold leading-tight tracking-tight md:text-4xl">
        {greeting()}, {firstName(person ?? "")}
      </h1>

      {people.length > 1 ? (
        <PersonTabs options={people.map((item) => ({ key: String(item.id), label: firstName(item.name) }))} value={String(person_id)} onChange={choose} />
      ) : null}

      {alerts.length > 0 ? (
        <div className="mt-7 grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(260px,1fr))]">
          {alerts.map((alert) => {
            const tone = tones[alert.kind];

            return (
              <div key={alert.kind} className={cn("flex flex-col gap-3.5 rounded-[20px] border p-5", tone.card)}>
                <div className="flex items-center gap-3">
                  <span className={cn("flex h-10 w-10 items-center justify-center rounded-xl", tone.chip, tone.ink)}>
                    <tone.icon className="h-5 w-5" aria-hidden />
                  </span>
                  <span className={cn("text-xs font-extrabold uppercase tracking-wider", tone.ink)}>{tone.label}</span>
                </div>
                <div>
                  <p className="text-[17px] font-bold leading-snug">{alert.title}</p>
                  {alert.text ? <p className="mt-1.5 text-sm leading-relaxed text-slate-600">{alert.text}</p> : null}
                </div>
                <Link href={alert.href} className={cn("text-sm font-bold", tone.ink)}>
                  {alert.action} →
                </Link>
              </div>
            );
          })}
        </div>
      ) : null}

      <div className="mt-6 flex flex-wrap items-start gap-6">
        {last ? (
          <section className="min-w-0 flex-[999_1_600px] rounded-[20px] bg-white p-5 md:p-7">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
              <h2 className="text-xl font-extrabold tracking-tight">Your last prescription</h2>
              <Link href={`/patient/prescriptions/${last.id}`} className="text-sm font-bold text-[#0A5BD3]">
                Open prescription
              </Link>
            </div>
            <p className="mt-1.5 text-sm text-slate-600">
              {[last.doctor, formatDay(last.date), last.diagnoses.join(", ")].filter(Boolean).join(" · ")}
            </p>

            {last.medicines.length > 0 ? (
              <>
                <p className="mb-1 mt-7 text-[13px] font-bold text-[#5B6779]">Medicines</p>
                <div>
                  {last.medicines.map((medicine, index) => (
                    <div key={index} className="flex flex-wrap justify-between gap-x-5 gap-y-1 border-t border-[#EEF1F7] py-4">
                      <div>
                        <p className="text-base font-bold">{medicine.name}</p>
                        {medicine.generic ? <p className="mt-0.5 text-[13px] text-[#5B6779]">{medicine.generic}</p> : null}
                      </div>
                      <p className="text-sm text-slate-700 sm:text-right">{medicine.schedule}</p>
                    </div>
                  ))}
                </div>
              </>
            ) : null}

            {last.tests.length > 0 ? (
              <>
                <p className="mb-1 mt-6 text-[13px] font-bold text-[#5B6779]">Tests advised</p>
                <div>
                  {last.tests.map((test, index) => (
                    <div key={index} className="border-t border-[#EEF1F7] py-3.5 text-[15px] font-semibold">
                      {test}
                    </div>
                  ))}
                </div>
              </>
            ) : null}

            {last.advices.length > 0 ? (
              <div className="mt-6 rounded-2xl bg-[#F4F6FB] px-5 py-4">
                <p className="mb-2 text-xs font-extrabold uppercase tracking-wider text-[#5B6779]">Doctor's advice</p>
                <ul className="list-disc space-y-1 pl-[18px] text-sm leading-relaxed text-slate-700">
                  {last.advices.map((advice, index) => (
                    <li key={index}>{advice}</li>
                  ))}
                </ul>
              </div>
            ) : null}
          </section>
        ) : (
          <section className="min-w-0 flex-[999_1_600px] rounded-[20px] bg-white p-7 text-center text-sm text-slate-600">
            No prescriptions yet. They appear here as soon as your doctor completes one.
          </section>
        )}

        <div className="flex min-w-0 flex-[1_1_320px] flex-col gap-4">
          {next_appointment ? (
            <NextCard appointment={next_appointment} showPerson={people.length > 1} />
          ) : last_appointment ? (
            <div className="rounded-[20px] bg-white p-7">
              <p className="text-[13px] font-bold text-[#5B6779]">Last appointment</p>
              <p className="mt-3 text-2xl font-extrabold leading-tight tracking-tight">{formatShort(last_appointment.date)}</p>
              <p className="mt-1.5 text-[15px] font-semibold">
                {last_appointment.serial ? `Serial ${last_appointment.serial} · ` : ""}
                <span className="capitalize">{last_appointment.status}</span>
              </p>
              <p className="mt-3 text-sm text-slate-600">{[last_appointment.doctor, last_appointment.chamber].filter(Boolean).join(", ")}</p>
              <p className="mt-3.5 text-[13px] text-[#5B6779]">No upcoming visit.</p>
            </div>
          ) : null}
          <SideList title="Appointments" href="/patient/appointments" action="All appointments" empty="No past appointments yet.">
            {recent_appointments.map((item) => (
              <div key={item.id} className="px-5 py-3.5">
                <div className="flex items-center justify-between gap-3">
                  <p className="text-sm font-bold">{formatDay(item.date)}</p>
                  <span className={cn("text-xs font-bold", appointmentStatus[item.status]?.className)}>{appointmentStatus[item.status]?.label ?? item.status}</span>
                </div>
                <p className="mt-0.5 truncate text-[13px] text-slate-600">{[item.doctor, item.chamber].filter(Boolean).join(" · ")}</p>
              </div>
            ))}
          </SideList>
          <SideList title="Prescriptions" href="/patient/prescriptions" action="All prescriptions" empty="No prescriptions yet.">
            {recent_prescriptions.map((item) => (
              <Link key={item.id} href={`/patient/prescriptions/${item.id}`} className="block px-5 py-3.5 hover:bg-slate-50">
                <div className="flex items-center justify-between gap-3">
                  <p className="text-sm font-bold">{formatDay(item.date)}</p>
                  <ChevronRight className="h-4 w-4 text-[#5B6779]" aria-hidden />
                </div>
                <p className="mt-0.5 truncate text-[13px] text-slate-600">{[item.doctor, item.diagnoses.join(", ")].filter(Boolean).join(" · ")}</p>
              </Link>
            ))}
          </SideList>
        </div>
      </div>
    </PortalLayout>
  );
}

function NextCard({ appointment, showPerson }: { appointment: Appointment; showPerson: boolean }) {
  const days = daysFromToday(appointment.date);
  const when = days === 0 ? "today" : days === 1 ? "tomorrow" : `in ${days} days`;

  return (
    <div className="rounded-[20px] bg-[#0A5BD3] p-7 text-white">
      <p className="text-[13px] font-bold opacity-85">Next appointment</p>
      <p className="mt-3.5 text-3xl font-extrabold leading-none tracking-tight">{formatShort(appointment.date)}</p>
      <p className="mt-1.5 text-[15px] font-semibold">
        {[formatTime(appointment.time), appointment.serial ? `Serial ${appointment.serial}` : ""].filter(Boolean).join(" · ")}
      </p>
      <p className="mt-4 text-sm opacity-90">
        {[appointment.doctor, appointment.chamber].filter(Boolean).join(", ")}
        {showPerson ? ` · for ${appointment.patient}` : ""}
      </p>
      <div className="mt-4 border-t border-white/25 pt-3.5 text-[13px] font-bold">
        {appointment.status === "confirmed" ? "Confirmed" : "Awaiting confirmation"} · {when}
      </div>
    </div>
  );
}

function SideList({ title, href, action, empty, children }: { title: string; href: string; action: string; empty: string; children: ReactNode[] }) {
  return (
    <section className="overflow-hidden rounded-[20px] bg-white">
      <h2 className="px-5 pb-2 pt-5 text-base font-extrabold tracking-tight">{title}</h2>
      <div className="divide-y divide-[#EEF1F7] border-t border-[#EEF1F7]">
        {children.length === 0 ? <p className="px-5 py-6 text-center text-sm text-slate-600">{empty}</p> : children}
      </div>
      <Link href={href} className="flex items-center justify-between border-t border-[#EEF1F7] bg-[#F8FAFE] px-5 py-3.5 text-sm font-bold text-[#0A5BD3] hover:bg-[#F0F5FD]">
        {action}
        <ChevronRight className="h-4 w-4" aria-hidden />
      </Link>
    </section>
  );
}
