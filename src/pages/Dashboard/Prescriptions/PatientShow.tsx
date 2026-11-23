import { Head, Link, router } from "@inertiajs/react";
import { useState, type ReactNode } from "react";
import { ArrowLeft, FilePlus2, LoaderCircle, Pencil } from "lucide-react";
import { toast } from "sonner";
import { startPrescription } from "@/actions/prescriptions";
import { PageHeader } from "@/components/layout/page-header";
import { FollowUpBadge, FollowUpButton } from "@/components/prescription/list/follow-up";
import { PatientModal } from "@/components/prescription/patient-modal";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { cn } from "@/lib/utils";
import type { RxPatient, RxStatus, RxSummary } from "@/types/prescription";

interface Props {
  patient: unknown;
  prescriptions: unknown[];
}

const tone: Record<RxStatus, string> = {
  draft: "bg-amber-50 text-amber-700",
  finalized: "bg-emerald-50 text-emerald-700",
  voided: "bg-red-50 text-red-700",
};

const label: Record<RxStatus, string> = { draft: "Draft", finalized: "Finalized", voided: "Voided" };

function formatDate(value: string) {
  const [year, month, day] = value.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
}

function Detail({ title, children }: { title: string; children: ReactNode }) {
  return (
    <div className="min-w-0">
      <dt className="text-xs text-gray-500">{title}</dt>
      <dd className="mt-0.5 truncate text-sm font-medium text-gray-900">{children}</dd>
    </div>
  );
}

function Tags({ title, items, className }: { title: string; items: string[]; className: string }) {
  if (items.length === 0) return null;

  return (
    <div className="mt-4">
      <p className="text-xs text-gray-500">{title}</p>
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

export default function PatientShow({ patient: rawPatient, prescriptions: rawRows }: Props) {
  const patient = camel<RxPatient>(rawPatient);
  const rows = rawRows.map((row) => camel<RxSummary>(row));
  const [editing, setEditing] = useState(false);
  const [starting, setStarting] = useState(false);
  const open = (id: number) => router.visit(`${routes.rxWrite}/${id}`);

  async function write() {
    setStarting(true);
    const result = await startPrescription(patient.id);
    if (result.ok && result.data) open(result.data);
    else {
      setStarting(false);
      toast.error(result.ok ? "Could not start the prescription." : result.message);
    }
  }

  return (
    <div className="space-y-4">
      <Head title={`${patient.name} · Patients`} />
      <PageHeader
        title={patient.name}
        actions={
          <>
            <Link href={routes.rxPatients} className={buttonStyles({ variant: "secondary" })}>
              <ArrowLeft className="h-4 w-4" />
              Patients
            </Link>
            <button type="button" onClick={() => setEditing(true)} className={buttonStyles({ variant: "secondary" })}>
              <Pencil className="h-4 w-4" />
              Edit
            </button>
            <button type="button" onClick={write} disabled={starting} className={buttonStyles()}>
              {starting ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <FilePlus2 className="h-4 w-4" />}
              New prescription
            </button>
          </>
        }
      />

      {editing ? (
        <PatientModal
          open
          patient={patient}
          onClose={() => setEditing(false)}
          onSaved={() => {
            setEditing(false);
            router.reload();
          }}
        />
      ) : null}

      <div className="grid gap-4 lg:grid-cols-[22rem_minmax(0,1fr)] lg:items-start">
        <section className="rounded-xl bg-white p-5 ring-1 ring-gray-200">
          <div className="flex items-center gap-3">
            <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-blue-50 text-lg font-semibold text-[#136AFB]">
              {patient.name.charAt(0).toUpperCase()}
            </span>
            <div className="min-w-0">
              <h2 className="truncate text-base font-semibold text-gray-900">{patient.name}</h2>
              <p className="truncate text-xs text-gray-500">{patient.code}</p>
            </div>
          </div>
          <dl className="mt-5 grid grid-cols-2 gap-x-4 gap-y-3.5">
            <Detail title="Mobile">{patient.phone || "-"}</Detail>
            <Detail title="Gender">{patient.gender ? patient.gender.charAt(0).toUpperCase() + patient.gender.slice(1) : "-"}</Detail>
            <Detail title="Age">{patient.age || "-"}</Detail>
            <Detail title="Date of birth">{patient.dateOfBirth ? formatDate(patient.dateOfBirth) : "-"}</Detail>
            <Detail title="Blood group">{patient.bloodGroup || "-"}</Detail>
            <Detail title="Weight">{patient.weight ? `${patient.weight} kg` : "-"}</Detail>
            <Detail title="Height">{patient.height ? `${patient.height} cm` : "-"}</Detail>
            <Detail title="Email">{patient.email || "-"}</Detail>
            <Detail title="City / area">{patient.city || "-"}</Detail>
            <Detail title="Address">{patient.address || "-"}</Detail>
            <Detail title="Guardian">{patient.guardianName || "-"}</Detail>
            <Detail title="Guardian mobile">{patient.guardianPhone || "-"}</Detail>
          </dl>
          <Tags title="Allergies" items={patient.allergies} className="bg-red-50 text-red-700" />
          <Tags title="Chronic conditions" items={patient.conditions} className="bg-blue-50 text-blue-700" />
          {patient.notes ? (
            <div className="mt-4">
              <p className="text-xs text-gray-500">Notes</p>
              <p className="mt-1 whitespace-pre-wrap text-sm text-gray-700">{patient.notes}</p>
            </div>
          ) : null}
        </section>

        <section className="rounded-xl bg-white ring-1 ring-gray-200">
          <div className="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
            <h2 className="text-base font-semibold text-gray-900">
              Prescriptions <span className="text-sm font-normal text-gray-400">· {rows.length}</span>
            </h2>
          </div>
          {rows.length === 0 ? (
            <p className="px-5 py-10 text-center text-sm text-gray-500">No prescriptions yet. Start the first one with New prescription.</p>
          ) : (
            <ul className="divide-y divide-gray-100">
              {rows.map((row) => (
                <li
                  key={row.id}
                  role="button"
                  tabIndex={0}
                  onClick={() => open(row.id)}
                  onKeyDown={(event) => {
                    if (event.key === "Enter") open(row.id);
                  }}
                  className="flex cursor-pointer flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 transition hover:bg-blue-50/40"
                >
                  <div className="min-w-0 flex-1 basis-56">
                    <div className="flex items-center gap-2">
                      <span className="text-sm font-semibold text-gray-900">{row.number ?? "Draft"}</span>
                      <span className={cn("rounded-full px-2.5 py-0.5 text-xs font-medium", tone[row.status])}>{label[row.status]}</span>
                    </div>
                    <p className="mt-0.5 truncate text-xs text-gray-500">
                      {formatDate(row.date)}
                      {row.diagnoses.length > 0 ? ` · ${row.diagnoses.join(", ")}` : ""}
                    </p>
                    <FollowUpBadge row={row} />
                  </div>
                  <FollowUpButton row={row} />
                </li>
              ))}
            </ul>
          )}
        </section>
      </div>
    </div>
  );
}
