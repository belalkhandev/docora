import { Link } from "@inertiajs/react";
import { CalendarDays, ChevronRight, FileText } from "lucide-react";
import { useState } from "react";
import { PortalLayout } from "@/components/portal/portal-layout";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { cn, formatDate } from "@/lib/utils";

interface Person {
  id: number;
  name: string;
  gender: string;
  age: string | null;
  is_child: boolean;
}

interface Appointment {
  id: number;
  reference: string;
  patient: string;
  doctor: string | null;
  chamber: string | null;
  date: string;
  serial: number | null;
  time: string | null;
  status: "pending" | "confirmed" | "completed" | "cancelled";
  reason: string | null;
}

interface Prescription {
  id: number;
  number: string | null;
  patient: string;
  doctor: string | null;
  chamber: string | null;
  date: string;
  diagnoses: string[];
  follow_up_date: string | null;
}

interface HomeProps {
  phone: string;
  people: Person[];
  appointments: Appointment[];
  prescriptions: Prescription[];
}

const status: Record<Appointment["status"], { label: string; tone: "neutral" | "brand" | "success" | "danger" }> = {
  pending: { label: "Pending", tone: "neutral" },
  confirmed: { label: "Confirmed", tone: "brand" },
  completed: { label: "Completed", tone: "success" },
  cancelled: { label: "Cancelled", tone: "danger" },
};

export default function Home({ phone, people, appointments, prescriptions }: HomeProps) {
  const [selected, setSelected] = useState<string | null>(null);
  const visibleAppointments = appointments.filter((item) => selected === null || item.patient === selected);
  const visiblePrescriptions = prescriptions.filter((item) => selected === null || item.patient === selected);

  return (
    <PortalLayout title="My records" phone={phone}>
      {people.length > 1 ? (
        <div className="mb-6 flex flex-wrap gap-2" role="tablist" aria-label="Family members">
          <Chip active={selected === null} onClick={() => setSelected(null)}>
            Everyone
          </Chip>
          {people.map((person) => (
            <Chip key={person.id} active={selected === person.name} onClick={() => setSelected(person.name)}>
              {person.name}
            </Chip>
          ))}
        </div>
      ) : people[0] ? (
        <h1 className="mb-6 text-xl font-semibold">{people[0].name}</h1>
      ) : null}

      <Section icon={<FileText className="h-4 w-4" aria-hidden />} title="Prescriptions" empty="No prescriptions yet." isEmpty={visiblePrescriptions.length === 0}>
        {visiblePrescriptions.map((item) => (
          <Link key={item.id} href={`/patient/prescriptions/${item.id}`} className="flex items-center gap-3 px-4 py-3.5 hover:bg-slate-50 sm:px-5">
            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-medium text-slate-900">{item.doctor ?? "Doctor"}</p>
              <p className="truncate text-xs text-slate-500">
                {formatDate(item.date)}
                {people.length > 1 ? ` · ${item.patient}` : ""}
                {item.diagnoses.length > 0 ? ` · ${item.diagnoses.join(", ")}` : ""}
              </p>
            </div>
            {item.number ? <span className="hidden font-mono text-xs text-slate-400 sm:inline">{item.number}</span> : null}
            <ChevronRight className="h-4 w-4 shrink-0 text-slate-400" aria-hidden />
          </Link>
        ))}
      </Section>

      <Section icon={<CalendarDays className="h-4 w-4" aria-hidden />} title="Appointments" empty="No appointments yet." isEmpty={visibleAppointments.length === 0}>
        {visibleAppointments.map((item) => (
          <div key={item.id} className="flex items-center gap-3 px-4 py-3.5 sm:px-5">
            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-medium text-slate-900">{item.doctor ?? "Doctor"}</p>
              <p className="truncate text-xs text-slate-500">
                {formatDate(item.date)}
                {item.serial ? ` · Serial ${item.serial}` : ""}
                {item.chamber ? ` · ${item.chamber}` : ""}
                {people.length > 1 ? ` · ${item.patient}` : ""}
              </p>
            </div>
            <Badge tone={status[item.status].tone}>{status[item.status].label}</Badge>
          </div>
        ))}
      </Section>
    </PortalLayout>
  );
}

Home.layout = (page: React.ReactNode) => page;

function Chip({ active, onClick, children }: { active: boolean; onClick: () => void; children: React.ReactNode }) {
  return (
    <button
      type="button"
      role="tab"
      aria-selected={active}
      onClick={onClick}
      className={cn(
        "rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors",
        active ? "border-brand-600 bg-brand-600 text-white" : "border-slate-200 bg-white text-slate-700 hover:border-slate-300",
      )}
    >
      {children}
    </button>
  );
}

function Section({ icon, title, empty, isEmpty, children }: { icon: React.ReactNode; title: string; empty: string; isEmpty: boolean; children: React.ReactNode }) {
  return (
    <section className="mb-8">
      <h2 className="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-700">
        {icon}
        {title}
      </h2>
      <Card className="divide-y divide-slate-100 overflow-hidden">
        {isEmpty ? <p className="px-5 py-8 text-center text-sm text-slate-500">{empty}</p> : children}
      </Card>
    </section>
  );
}
