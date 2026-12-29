import { Link, router, usePage } from "@inertiajs/react";
import { ArrowRight, BellRing, CalendarCheck, CalendarDays, ChevronRight, Clock, FileText, FlaskConical, Hash, Lightbulb, MapPin, Pill, Stethoscope } from "lucide-react";
import type { ReactNode } from "react";
import {
  CardHeader,
  DateTile,
  EmptyState,
  PageHeader,
  PersonTabs,
  PortalLayout,
  StatusBadge,
  cardClass,
  relativeDay,
  type PortalPerson,
} from "@/components/portal/portal-layout";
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
  serial: number | string | null;
  time: string | null;
  status: string;
}

interface RecentPrescription {
  id: number;
  patient: string;
  doctor: string | null;
  date: string;
  diagnoses: string[];
}

interface HomeProps {
  phone: string;
  account: { name: string };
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

const tones = {
  prescription: { card: "border-amber-200 bg-amber-50", chip: "bg-white text-amber-700", ink: "text-amber-700", label: "New prescription", icon: FileText },
  follow_up: { card: "border-brand-200 bg-brand-50", chip: "bg-white text-brand-700", ink: "text-brand-700", label: "Coming up", icon: BellRing },
};

export default function Home({ phone, account, people, person_id, person, last, alerts, next_appointment, last_appointment, recent_appointments, recent_prescriptions }: HomeProps) {
  const { routes } = usePage<{ routes?: { doctors?: string } }>().props;
  const name = firstName(person ?? account.name);
  const choose = (key: string) => router.get("/patient", { person: key }, { preserveScroll: true, preserveState: false });

  return (
    <PortalLayout title="Overview" phone={phone} active="home">
      <PageHeader title={name ? `${greeting()}, ${name}` : greeting()} description="Your prescriptions and visits, all in one place.">
        {people.length > 1 ? (
          <PersonTabs options={people.map((item) => ({ key: String(item.id), label: firstName(item.name) }))} value={String(person_id)} onChange={choose} />
        ) : null}
      </PageHeader>

      {alerts.length > 0 ? (
        <div className="mt-7 grid gap-4 md:grid-cols-2">
          {alerts.map((alert) => {
            const tone = tones[alert.kind];

            return (
              <Link key={alert.kind} href={alert.href} className={cn("group flex items-center gap-4 rounded-2xl border p-4 transition-shadow hover:shadow-md md:p-5", tone.card)}>
                <span className={cn("flex h-11 w-11 shrink-0 items-center justify-center rounded-xl shadow-sm", tone.chip)}>
                  <tone.icon className="h-5 w-5" aria-hidden />
                </span>
                <div className="min-w-0 flex-1">
                  <p className={cn("text-xs font-medium uppercase tracking-wider", tone.ink)}>{tone.label}</p>
                  <p className="mt-1 font-semibold leading-snug">{alert.title}</p>
                  {alert.text ? <p className="mt-0.5 text-sm text-slate-600">{alert.text}</p> : null}
                </div>
                <span className={cn("hidden items-center gap-1 text-sm font-medium sm:inline-flex", tone.ink)}>
                  {alert.action}
                  <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-0.5" aria-hidden />
                </span>
              </Link>
            );
          })}
        </div>
      ) : null}

      <div className="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]">
        <div className="flex min-w-0 flex-col gap-6 xl:order-2">
          {next_appointment ? (
            <NextCard appointment={next_appointment} showPerson={people.length > 1} />
          ) : last_appointment ? (
            <LastCard appointment={last_appointment} />
          ) : (
            <section className={cardClass}>
              <EmptyState
                icon={CalendarDays}
                title="No visits yet"
                text="Your appointments show up here once you book with a doctor."
                action={
                  <a href={routes?.doctors ?? "/doctors"} className="inline-flex h-10 items-center rounded-full bg-brand-600 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-700 lg:hidden">
                    Find doctors
                  </a>
                }
              />
            </section>
          )}

          <SideList title="Recent appointments" icon={CalendarCheck} href="/patient/appointments" empty="No past appointments yet.">
            {recent_appointments.map((item) => (
              <div key={item.id} className="flex items-center gap-3.5 px-5 py-3.5">
                <DateTile value={item.date} muted />
                <div className="min-w-0 flex-1">
                  <p className="truncate text-sm font-medium">{item.doctor ?? "Doctor"}</p>
                  <p className="mt-0.5 truncate text-[13px] text-slate-500">{item.chamber ?? formatDay(item.date)}</p>
                </div>
                <StatusBadge status={item.status} />
              </div>
            ))}
          </SideList>

          <SideList title="Recent prescriptions" icon={FileText} href="/patient/prescriptions" empty="No prescriptions yet.">
            {recent_prescriptions.map((item) => (
              <Link key={item.id} href={`/patient/prescriptions/${item.id}`} className="group flex items-center gap-3.5 px-5 py-3.5 transition-colors hover:bg-slate-50">
                <DateTile value={item.date} muted />
                <div className="min-w-0 flex-1">
                  <p className="truncate text-sm font-medium">{item.doctor ?? "Doctor"}</p>
                  <p className="mt-0.5 truncate text-[13px] text-slate-500">{item.diagnoses.join(", ") || formatDay(item.date)}</p>
                </div>
                <ChevronRight className="h-4 w-4 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5" aria-hidden />
              </Link>
            ))}
          </SideList>
        </div>

        <div className="min-w-0 xl:order-1">{last ? <LastPrescription last={last} /> : <NoPrescription />}</div>
      </div>
    </PortalLayout>
  );
}

function LastPrescription({ last }: { last: Last }) {
  return (
    <section className={cn(cardClass, "p-5 md:p-7")}>
      <CardHeader
        icon={FileText}
        title="Latest prescription"
        meta={[last.doctor, formatDay(last.date)].filter(Boolean).join(" · ")}
        action={
          <Link
            href={`/patient/prescriptions/${last.id}`}
            className="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-full bg-brand-600 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-700"
          >
            <span className="hidden sm:inline">View prescription</span>
            <span className="sm:hidden">View</span>
            <ArrowRight className="h-4 w-4" aria-hidden />
          </Link>
        }
      />

      {last.diagnoses.length > 0 ? (
        <div className="mt-5 flex flex-wrap gap-2">
          {last.diagnoses.map((diagnosis, index) => (
            <span key={index} className="rounded-full bg-slate-100 px-3 py-1.5 text-[13px] font-medium text-slate-700">
              {diagnosis}
            </span>
          ))}
        </div>
      ) : null}

      {last.medicines.length > 0 ? (
        <Block label="Medicines" count={last.medicines.length}>
          <ul className="divide-y divide-slate-100 rounded-xl border border-slate-200">
            {last.medicines.map((medicine, index) => (
              <li key={index} className="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3.5">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                  <Pill className="h-4 w-4" aria-hidden />
                </span>
                <div className="min-w-0 flex-[1_1_12rem]">
                  <p className="font-medium leading-snug">{medicine.name}</p>
                  {medicine.generic ? <p className="mt-0.5 text-[13px] text-slate-500">{medicine.generic}</p> : null}
                </div>
                {medicine.schedule ? <span className="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[13px] font-medium text-slate-700">{medicine.schedule}</span> : null}
              </li>
            ))}
          </ul>
        </Block>
      ) : null}

      {last.tests.length > 0 ? (
        <Block label="Tests advised" count={last.tests.length}>
          <div className="flex flex-wrap gap-2">
            {last.tests.map((test, index) => (
              <span key={index} className="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-medium">
                <FlaskConical className="h-4 w-4 text-violet-700" aria-hidden />
                {test}
              </span>
            ))}
          </div>
        </Block>
      ) : null}

      {last.advices.length > 0 ? (
        <div className="mt-7 rounded-xl bg-amber-50 p-4 md:p-5">
          <p className="flex items-center gap-2 text-sm font-semibold text-amber-700">
            <Lightbulb className="h-4 w-4" aria-hidden />
            Doctor's advice
          </p>
          <ul className="mt-2.5 space-y-1.5 text-sm leading-relaxed text-slate-700">
            {last.advices.map((advice, index) => (
              <li key={index} className="flex gap-2.5">
                <span className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-700" aria-hidden />
                {advice}
              </li>
            ))}
          </ul>
        </div>
      ) : null}
    </section>
  );
}

function NoPrescription() {
  return (
    <section className={cardClass}>
      <EmptyState icon={FileText} title="No prescriptions yet" text="They appear here as soon as your doctor completes one." />
    </section>
  );
}

function Block({ label, count, children }: { label: string; count: number; children: ReactNode }) {
  return (
    <div className="mt-7">
      <p className="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-700">
        {label}
        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">{count}</span>
      </p>
      {children}
    </div>
  );
}

function NextCard({ appointment, showPerson }: { appointment: Appointment; showPerson: boolean }) {
  const days = daysFromToday(appointment.date);

  return (
    <section className="relative overflow-hidden rounded-2xl bg-brand-700 p-6 text-white shadow-lg shadow-brand-900/15 md:p-7">
      <span className="pointer-events-none absolute -right-14 -top-14 h-44 w-44 rounded-full bg-white/10" aria-hidden />
      <span className="pointer-events-none absolute -bottom-20 right-10 h-40 w-40 rounded-full bg-white/5" aria-hidden />
      <div className="relative">
        <div className="flex items-center justify-between gap-3">
          <p className="text-sm font-medium text-brand-100">Next appointment</p>
          <span className="rounded-full bg-white/15 px-3 py-1 text-xs font-medium">{relativeDay(days)}</span>
        </div>
        <p className="mt-4 text-3xl font-semibold leading-none">{formatShort(appointment.date)}</p>
        <div className="mt-5 space-y-2.5 text-sm text-brand-50">
          {appointment.time || appointment.serial ? (
            <p className="flex items-center gap-2.5">
              {appointment.time ? <Clock className="h-4 w-4 shrink-0" aria-hidden /> : <Hash className="h-4 w-4 shrink-0" aria-hidden />}
              {[formatTime(appointment.time), appointment.serial ? `Serial ${appointment.serial}` : ""].filter(Boolean).join(" · ")}
            </p>
          ) : null}
          {appointment.doctor ? (
            <p className="flex items-center gap-2.5">
              <Stethoscope className="h-4 w-4 shrink-0" aria-hidden />
              {appointment.doctor}
            </p>
          ) : null}
          {appointment.chamber ? (
            <p className="flex items-center gap-2.5">
              <MapPin className="h-4 w-4 shrink-0" aria-hidden />
              {appointment.chamber}
            </p>
          ) : null}
        </div>
        <p className="mt-5 border-t border-white/20 pt-4 text-[13px] font-medium">
          {appointment.status === "confirmed" ? "Confirmed" : "Awaiting confirmation"}
          {showPerson ? ` · for ${appointment.patient}` : ""}
        </p>
      </div>
    </section>
  );
}

function LastCard({ appointment }: { appointment: Appointment }) {
  return (
    <section className={cn(cardClass, "p-6")}>
      <div className="flex items-center justify-between gap-3">
        <p className="text-sm font-medium text-slate-500">Last appointment</p>
        <StatusBadge status={appointment.status} />
      </div>
      <p className="mt-3 text-2xl font-semibold leading-tight">{formatShort(appointment.date)}</p>
      <p className="mt-2 text-sm text-slate-600">
        {[appointment.doctor, appointment.chamber, appointment.serial ? `Serial ${appointment.serial}` : ""].filter(Boolean).join(" · ")}
      </p>
      <p className="mt-4 rounded-xl bg-slate-50 px-3.5 py-2.5 text-[13px] text-slate-500">No upcoming visit booked.</p>
    </section>
  );
}

function SideList({ title, icon, href, empty, children }: { title: string; icon: typeof FileText; href: string; empty: string; children: ReactNode[] }) {
  return (
    <section className={cn(cardClass, "overflow-hidden")}>
      <div className="px-5 pb-4 pt-5">
        <CardHeader
          icon={icon}
          title={title}
          action={
            <Link href={href} className="shrink-0 text-sm font-medium text-brand-700 hover:text-brand-800">
              View all
            </Link>
          }
        />
      </div>
      <div className="divide-y divide-slate-100 border-t border-slate-100">
        {children.length === 0 ? <p className="px-5 py-8 text-center text-sm text-slate-500">{empty}</p> : children}
      </div>
    </section>
  );
}
