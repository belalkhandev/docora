import { Head, Link, router } from "@inertiajs/react";
import { AnimatePresence } from "framer-motion";
import { useCallback, useState, type ReactNode } from "react";
import { createPortal } from "react-dom";
import { Activity, ArrowLeft, CalendarDays, CalendarPlus, Eye, FilePlus2, FileText, LayoutGrid, LoaderCircle, Pencil, UserPlus, UsersRound } from "lucide-react";
import { toast } from "sonner";
import { deletePatient, startPrescription } from "@/actions/prescriptions";
import { AppointmentModal } from "@/components/dashboard/appointment-modal";
import { PageHeader } from "@/components/layout/page-header";
import { PatientCard } from "@/components/patient/patient-card";
import { LatestVitals, NextAppointment, Visits } from "@/components/patient/patient-overview";
import { DeleteButton, deletePatientText } from "@/components/prescription/delete-button";
import { PrescriptionTable } from "@/components/prescription/list/table";
import { PatientAppointments } from "@/components/prescription/patient-appointments";
import { PatientModal } from "@/components/prescription/patient-modal";
import { PatientVitals, VitalsPanel } from "@/components/prescription/patient-vitals";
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

type Tab = "overview" | "prescriptions" | "appointments" | "vitals" | "family";

function formatDate(value: string) {
  const [year, month, day] = value.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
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
  const [tab, setTab] = useState<Tab>("overview");
  const [dialog, setDialog] = useState<"edit" | "add" | "vitals" | "appointment" | null>(null);
  const [starting, setStarting] = useState(false);
  const closeDialog = useCallback(() => setDialog(null), []);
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
    { key: "overview" as const, label: "Overview", count: null, icon: LayoutGrid },
    { key: "prescriptions" as const, label: "Prescriptions", count: rows.length, icon: FileText },
    { key: "appointments" as const, label: "Appointments", count: appointments.length, icon: CalendarDays },
    { key: "vitals" as const, label: "Vital signs", count: vitals.length, icon: Activity },
    ...(isMain ? [{ key: "family" as const, label: "Other patients", count: others.length, icon: UsersRound }] : []),
  ];
  const vitalsButton = (
    <button type="button" onClick={() => setDialog("vitals")} className={buttonStyles({ variant: "secondary" })}>
      <Activity className="h-4 w-4" />
      Add vital signs
    </button>
  );
  const addButton = (
    <button type="button" onClick={() => setDialog("add")} className={buttonStyles({ variant: "secondary", size: "sm" })}>
      <UserPlus className="h-4 w-4" />
      Add patient
    </button>
  );
  const heading = tabs.find((item) => item.key === tab)?.label;
  const headingText = tab === "family" && patient.phone ? `${heading} on ${patient.phone}` : heading;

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

      {typeof document === "undefined"
        ? null
        : createPortal(
            <AnimatePresence>
              {dialog === "vitals" ? (
                <VitalsPanel
                  patientId={patient.id}
                  patientName={patient.name}
                  onClose={closeDialog}
                  onSaved={() => {
                    closeDialog();
                    setTab((current) => (current === "overview" ? current : "vitals"));
                  }}
                />
              ) : null}
            </AnimatePresence>,
            document.body,
          )}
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

      <div className="flex min-w-0 flex-col gap-4">
        <PatientCard
          patient={patient}
          parent={parent}
          actions={
            <>
              {vitalsButton}
              <button type="button" onClick={book} className={buttonStyles({ variant: "secondary" })}>
                <CalendarPlus className="h-4 w-4" />
                Add appointment
              </button>
              <button type="button" onClick={() => setDialog("edit")} className={buttonStyles({ variant: "secondary" })}>
                <Pencil className="h-4 w-4" />
                Edit
              </button>
              <DeleteButton
                label={`Delete ${patient.name}`}
                title="Delete patient"
                description={deletePatientText(patient.name)}
                remove={() => deletePatient(patient.id)}
                onDeleted={() => router.visit(routes.rxPatients, { replace: true })}
                className="max-md:col-span-2"
              />
            </>
          }
          tabs={
            <div role="tablist" aria-label="Patient sections" className="flex overflow-x-auto border-t border-gray-200 px-2 sm:px-3.5">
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
                      "relative inline-flex shrink-0 items-center gap-2 whitespace-nowrap px-2.5 py-3.5 text-sm font-medium transition-colors",
                      active ? "text-brand-700" : "text-slate-500 hover:text-slate-800",
                    )}
                  >
                    <Icon className="h-4 w-4" />
                    {label}
                    {count === null ? null : (
                      <span className={cn("rounded-full px-2 py-0.5 text-xs tabular-nums", active ? "bg-brand-50" : "bg-slate-100")}>{count}</span>
                    )}
                    {active ? <span className="absolute inset-x-0 bottom-0 h-0.5 bg-brand-600" /> : null}
                  </button>
                );
              })}
            </div>
          }
        />

        <div role="tabpanel" id="patient-panel" aria-labelledby={`patient-tab-${tab}`} className="flex min-w-0 flex-col gap-4">
          {tab === "overview" ? null : (
            <div className="flex min-h-8 flex-wrap items-center justify-between gap-2">
              <h2 className="text-base font-semibold text-gray-900">{headingText}</h2>
              {tab === "family" && others.length > 0 ? addButton : null}
            </div>
          )}
          {tab === "overview" ? (
            <>
              <NextAppointment appointments={appointments} patientName={patient.name} />
              <LatestVitals records={vitals} patient={patient} action={vitalsButton} />
              <Visits rows={rows} patientCode={patient.code} onShowAll={() => setTab("prescriptions")} />
            </>
          ) : tab === "prescriptions" ? (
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
  );
}
