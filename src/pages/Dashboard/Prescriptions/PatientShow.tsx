import { Head, Link, router } from "@inertiajs/react";
import { useState, type ReactNode } from "react";
import { Activity, ArrowLeft, CalendarDays, CalendarPlus, CornerLeftUp, Eye, FilePlus2, FileText, LoaderCircle, Pencil, UserPlus, UsersRound } from "lucide-react";
import { toast } from "sonner";
import { startPrescription } from "@/actions/prescriptions";
import { AppointmentModal } from "@/components/dashboard/appointment-modal";
import { PageHeader } from "@/components/layout/page-header";
import { PrescriptionTable } from "@/components/prescription/list/table";
import { PatientAppointments } from "@/components/prescription/patient-appointments";
import { PatientModal } from "@/components/prescription/patient-modal";
import { PatientVitals, VitalsModal } from "@/components/prescription/patient-vitals";
import { Avatar } from "@/components/ui/avatar";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { bookingForPatient } from "@/lib/appointments/follow-up";
import { mapAppointment, mapChamber } from "@/lib/map";
import { capitalize, cn } from "@/lib/utils";
import type { RxFamilyMember, RxPatient, RxSummary, RxVitalRecord } from "@/types/prescription";

interface Props {
  patient: unknown;
  /** The main patient this one belongs to. Null on a main patient, or when only another doctor has that patient. */
  parent: { id: number; name: string } | null;
  prescriptions: unknown[];
  appointments: unknown[];
  vitals: RxVitalRecord[];
  chambers: Parameters<typeof mapChamber>[0][];
  family: unknown[];
  isMain: boolean;
}

type Tab = "prescriptions" | "appointments" | "vitals" | "family";

function formatDate(value: string) {
  const [year, month, day] = value.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
}

function PatientAvatar({ name }: { name: string }) {
  const [first = "", ...rest] = name.trim().split(/\s+/);

  return <Avatar firstName={first} lastName={rest.at(-1) ?? ""} src={null} size="xl" className="rounded-2xl" />;
}

function Detail({ title, children }: { title: string; children: ReactNode }) {
  if (!children) return null;

  return (
    <div className="flex items-start justify-between gap-4 py-2 text-sm">
      <dt className="shrink-0 text-gray-500">{title}</dt>
      <dd className="min-w-0 break-words text-right font-medium text-gray-900">{children}</dd>
    </div>
  );
}

function Tags({ title, items, className }: { title: string; items: string[]; className: string }) {
  if (items.length === 0) return null;

  return (
    <div>
      <p className="text-sm text-gray-500">{title}</p>
      <div className="mt-1.5 flex flex-wrap gap-1.5">
        {items.map((item) => (
          <span key={item} className={cn("rounded-full px-2.5 py-0.5 text-xs font-medium", className)}>
            {item}
          </span>
        ))}
      </div>
    </div>
  );
}

function EmptyPanel({ icon, title, text, action }: { icon: ReactNode; title: string; text: string; action?: ReactNode }) {
  return (
    <div className="flex flex-col items-center rounded-xl bg-white px-5 py-14 text-center ring-1 ring-gray-200">
      <span className="text-gray-300">{icon}</span>
      <p className="mt-3 text-sm font-semibold text-gray-900">{title}</p>
      <p className="mt-1 max-w-sm text-sm text-gray-500">{text}</p>
      {action ? <div className="mt-4">{action}</div> : null}
    </div>
  );
}

const head = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500";

function FamilyList({ members }: { members: RxFamilyMember[] }) {
  const viewLink = (member: RxFamilyMember) => (
    <Link
      href={routes.rxPatient(member.id)}
      aria-label={`View ${member.name}`}
      className={buttonStyles({ variant: "secondary", size: "sm" })}
    >
      <Eye className="h-3.5 w-3.5" />
      View
    </Link>
  );

  return (
    <>
      <div className="hidden overflow-hidden rounded-xl bg-white ring-1 ring-gray-200 sm:block">
        <div className="overflow-x-auto">
          <table className="w-full border-collapse text-sm">
            <thead>
              <tr className="border-b border-gray-200 bg-gray-50">
                <th scope="col" className={cn(head, "w-14 whitespace-nowrap")}>
                  SL
                </th>
                {["Patient", "Age", "Gender", "Prescriptions", "Last visit", "Action"].map((title) => (
                  <th key={title} scope="col" className={head}>
                    {title}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {members.map((member, index) => (
                <tr key={member.id} className="border-b border-gray-100 last:border-0">
                  <td className="px-5 py-4 align-middle text-sm font-medium tabular-nums text-gray-400">{index + 1}</td>
                  <td className="px-5 py-4 align-middle">
                    <p className="text-sm font-medium text-gray-900">{member.name}</p>
                    <p className="text-xs text-gray-500">{member.code}</p>
                  </td>
                  <td className="whitespace-nowrap px-5 py-4 align-middle text-sm text-gray-600">{member.age || "-"}</td>
                  <td className="px-5 py-4 align-middle text-sm text-gray-600">{member.gender ? capitalize(member.gender) : "-"}</td>
                  <td className="px-5 py-4 align-middle text-sm tabular-nums text-gray-600">{member.visits}</td>
                  <td className="whitespace-nowrap px-5 py-4 align-middle text-sm text-gray-600">
                    {member.lastVisit ? formatDate(member.lastVisit) : "-"}
                  </td>
                  <td className="px-5 py-4 align-middle">{viewLink(member)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      <div className="flex flex-col gap-3 sm:hidden">
        {members.map((member) => (
          <div key={member.id} className="space-y-1.5 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p className="text-sm font-semibold text-gray-900">{member.name}</p>
            <p className="text-xs text-gray-500">
              {[member.code, member.age, capitalize(member.gender)].filter(Boolean).join(" · ")}
            </p>
            <p className="text-xs text-gray-500">
              {member.visits} {member.visits === 1 ? "prescription" : "prescriptions"}
              {member.lastVisit ? ` · Last on ${formatDate(member.lastVisit)}` : ""}
            </p>
            <div className="pt-1">{viewLink(member)}</div>
          </div>
        ))}
      </div>
    </>
  );
}

export default function PatientShow({ patient: rawPatient, parent, prescriptions: rawRows, appointments: rawAppointments, vitals, chambers, family: rawFamily, isMain }: Props) {
  const patient = camel<RxPatient>(rawPatient);
  const rows = rawRows.map((row) => camel<RxSummary>(row));
  const appointments = rawAppointments.map(mapAppointment);
  const others = rawFamily.map((row) => camel<RxFamilyMember>(row));
  const [tab, setTab] = useState<Tab>("prescriptions");
  const [dialog, setDialog] = useState<"edit" | "add" | "vitals" | "appointment" | null>(null);
  const [starting, setStarting] = useState(false);
  const bookable = chambers.map(mapChamber).filter((chamber) => chamber.isActive);

  function book() {
    if (bookable.length === 0) toast.error("Switch on a chamber first to book appointments.");
    else if (!patient.phone) {
      toast.error("Add a mobile number to this patient first. Appointments need one.");
      setDialog("edit");
    } else setDialog("appointment");
  }

  async function write() {
    setStarting(true);
    const result = await startPrescription(patient.id);
    if (result.ok && result.data) router.visit(routes.rxWriteShow(result.data));
    else {
      setStarting(false);
      toast.error(result.ok ? "Could not start the prescription." : result.message);
    }
  }

  const tabs = [
    { key: "prescriptions" as const, label: "Prescriptions", count: rows.length, icon: FileText },
    { key: "appointments" as const, label: "Appointments", count: appointments.length, icon: CalendarDays },
    { key: "vitals" as const, label: "Vital signs", count: vitals.length, icon: Activity },
    ...(isMain ? [{ key: "family" as const, label: "Other patients", count: others.length, icon: UsersRound }] : []),
  ];
  const vitalsButton = (className?: string) => (
    <button type="button" onClick={() => setDialog("vitals")} className={buttonStyles({ variant: "secondary", size: "sm", className })}>
      <Activity className="h-4 w-4" />
      Add vital signs
    </button>
  );
  const bookButton = (className?: string) => (
    <button type="button" onClick={book} className={buttonStyles({ variant: "secondary", size: "sm", className })}>
      <CalendarPlus className="h-4 w-4" />
      Add appointment
    </button>
  );
  const addButton = (
    <button type="button" onClick={() => setDialog("add")} className={buttonStyles({ variant: "secondary", size: "sm" })}>
      <UserPlus className="h-4 w-4" />
      Add patient
    </button>
  );
  const tabAction =
    tab === "vitals" ? vitalsButton() : tab === "appointments" ? bookButton() : tab === "family" && others.length > 0 ? addButton : null;

  return (
    <div>
      <Head title={`${patient.name} · Patients`} />
      <PageHeader
        title={patient.name}
        actions={
          <>
            <Link href={routes.rxPatients} className={buttonStyles({ variant: "secondary" })}>
              <ArrowLeft className="h-4 w-4" />
              Patients
            </Link>
            <button type="button" onClick={write} disabled={starting} className={buttonStyles()}>
              {starting ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <FilePlus2 className="h-4 w-4" />}
              Write prescription
            </button>
          </>
        }
      />

      {dialog === "vitals" ? (
        <VitalsModal
          patientId={patient.id}
          patientName={patient.name}
          onClose={() => setDialog(null)}
          onSaved={() => {
            setDialog(null);
            setTab("vitals");
          }}
        />
      ) : null}
      {dialog === "appointment" ? (
        <AppointmentModal open chambers={bookable} prefill={bookingForPatient(patient)} onClose={() => setDialog(null)} onSaved={() => setTab("appointments")} />
      ) : null}
      {dialog === "edit" || dialog === "add" ? (
        <PatientModal
          open
          patient={dialog === "edit" ? patient : undefined}
          initialPhone={dialog === "add" ? (patient.phone ?? "") : ""}
          onClose={() => setDialog(null)}
          onSaved={() => {
            setDialog(null);
            router.reload();
          }}
        />
      ) : null}

      <div className="grid gap-4 lg:grid-cols-[18rem_minmax(0,1fr)] lg:items-start">
        <aside className="flex flex-col gap-5 rounded-xl bg-white p-5 ring-1 ring-gray-200">
          <div className="relative mx-auto">
            <PatientAvatar name={patient.name} />
            {patient.bloodGroup ? (
              <span
                title="Blood group"
                className="absolute -bottom-2 -right-3 rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700 ring-2 ring-white"
              >
                <span className="sr-only">Blood group </span>
                {patient.bloodGroup}
              </span>
            ) : null}
          </div>

          <div className="flex flex-col items-center gap-1 text-center">
            <h2 className="break-words text-lg font-semibold text-gray-900">{patient.name}</h2>
            <p className="text-sm text-gray-500">{patient.code}</p>
            {parent ? (
              <Link
                href={routes.rxPatient(parent.id)}
                className="mt-1 inline-flex max-w-full items-center gap-1.5 text-sm font-medium text-[#136AFB] hover:underline"
              >
                <CornerLeftUp className="h-4 w-4 shrink-0" aria-hidden />
                <span className="truncate">Parent patient: {parent.name}</span>
              </Link>
            ) : null}
          </div>

          <div className="flex flex-col gap-2">
            {vitalsButton("w-full")}
            {bookButton("w-full")}
          </div>

          <dl className="divide-y divide-gray-100 border-y border-gray-100">
            <Detail title="Mobile">{patient.phone}</Detail>
            <Detail title="Gender">{patient.gender ? capitalize(patient.gender) : null}</Detail>
            <Detail title="Age">{patient.age}</Detail>
            <Detail title="Date of birth">{patient.dateOfBirth ? formatDate(patient.dateOfBirth) : null}</Detail>
            <Detail title="Weight">{patient.weight ? `${patient.weight} kg` : null}</Detail>
            <Detail title="Height">{patient.height ? `${patient.height} cm` : null}</Detail>
            <Detail title="Email">{patient.email}</Detail>
            <Detail title="City / area">{patient.city}</Detail>
            <Detail title="Address">{patient.address}</Detail>
            <Detail title="Guardian">{patient.guardianName}</Detail>
            <Detail title="Guardian mobile">{patient.guardianPhone}</Detail>
          </dl>

          <Tags title="Allergies" items={patient.allergies} className="bg-red-50 text-red-700" />
          <Tags title="Chronic conditions" items={patient.conditions} className="bg-blue-50 text-blue-700" />
          {patient.notes ? (
            <div>
              <p className="text-sm text-gray-500">Notes</p>
              <p className="mt-1 whitespace-pre-wrap break-words text-sm text-gray-700">{patient.notes}</p>
            </div>
          ) : null}

          <button type="button" onClick={() => setDialog("edit")} className={buttonStyles({ variant: "secondary", className: "w-full" })}>
            <Pencil className="h-4 w-4" />
            Edit patient
          </button>
        </aside>

        <div className="flex min-w-0 flex-col gap-4">
          <div className="flex flex-wrap items-center justify-between gap-x-4 rounded-xl bg-white px-2 ring-1 ring-gray-200">
            <div role="tablist" aria-label="Patient sections" className="flex max-w-full overflow-x-auto">
              {tabs.map(({ key, label, count, icon: Icon }) => {
                const active = tab === key;

                return (
                  <button
                    key={key}
                    type="button"
                    role="tab"
                    id={`patient-tab-${key}`}
                    aria-selected={active}
                    aria-controls="patient-panel"
                    onClick={() => setTab(key)}
                    className={cn(
                      "relative inline-flex items-center gap-2 whitespace-nowrap px-3 py-3.5 text-sm font-medium transition-colors",
                      active ? "text-brand-700" : "text-slate-500 hover:text-slate-800",
                    )}
                  >
                    <Icon className="h-4 w-4" />
                    {label}
                    <span className={cn("rounded-full px-2 py-0.5 text-xs tabular-nums", active ? "bg-brand-50" : "bg-slate-100")}>{count}</span>
                    {active ? <span className="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-brand-600" /> : null}
                  </button>
                );
              })}
            </div>
            {tabAction ? <div className="px-2 py-1.5">{tabAction}</div> : null}
          </div>

          <div role="tabpanel" id="patient-panel" aria-labelledby={`patient-tab-${tab}`}>
            {tab === "prescriptions" ? (
              rows.length > 0 ? (
                <PrescriptionTable rows={rows} showPatient={others.length > 0} />
              ) : (
                <EmptyPanel
                  icon={<FileText className="h-9 w-9" />}
                  title="No prescriptions yet"
                  text="Start the first one with Write prescription."
                />
              )
            ) : tab === "appointments" ? (
              appointments.length > 0 ? (
                <PatientAppointments appointments={appointments} showPatient={isMain} />
              ) : (
                <EmptyPanel
                  icon={<CalendarDays className="h-9 w-9" />}
                  title="No appointments yet"
                  text={patient.phone ? `Appointments booked ${isMain ? "" : `for ${patient.name} `}with ${patient.phone} appear here.` : "Appointments are matched by mobile number, and this patient has none."}
                />
              )
            ) : tab === "vitals" ? (
              vitals.length > 0 ? (
                <PatientVitals patientId={patient.id} records={vitals} />
              ) : (
                <EmptyPanel
                  icon={<Activity className="h-9 w-9" />}
                  title="No vital signs yet"
                  text={`Readings you add for ${patient.name}, and those written on prescriptions, appear here.`}
                />
              )
            ) : others.length > 0 ? (
              <FamilyList members={others} />
            ) : (
              <EmptyPanel
                icon={<UsersRound className="h-9 w-9" />}
                title="No other patients on this number"
                text={
                  patient.phone
                    ? `Family members you add with ${patient.phone} appear here.`
                    : "Add a mobile number to this patient first. Family members who use the same number then appear here."
                }
                action={patient.phone ? addButton : undefined}
              />
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
