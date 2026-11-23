"use client";

import { useEffect, useState, type ReactNode } from "react";
import { createPortal } from "react-dom";
import { useRouter } from "next/navigation";
import { AnimatePresence, motion } from "framer-motion";
import { FilePlus2, LoaderCircle, Pencil, X } from "lucide-react";
import { toast } from "sonner";
import { getPatientProfile, startPrescription, type PatientProfile } from "@/actions/prescriptions";
import { routes } from "@/config/site";
import { cn } from "@/lib/utils";
import type { RxStatus } from "@/types/prescription";
import { FollowUpBadge, FollowUpButton } from "./list/follow-up";
import { PatientModal } from "./patient-modal";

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

interface PatientPanelProps {
  patientId: number | null;
  onClose: () => void;
  onChanged: () => void;
}

export function PatientPanel({ patientId, onClose, onChanged }: PatientPanelProps) {
  const router = useRouter();
  const [profile, setProfile] = useState<PatientProfile | null>(null);
  const [loadedId, setLoadedId] = useState<number | null>(null);
  const [editing, setEditing] = useState(false);
  const [starting, setStarting] = useState(false);
  const loading = patientId !== null && loadedId !== patientId;

  useEffect(() => {
    if (patientId === null) return;
    let live = true;
    void getPatientProfile(patientId).then((result) => {
      if (!live) return;
      if (result.ok && result.data) setProfile(result.data);
      else if (!result.ok) toast.error(result.message);
      setLoadedId(patientId);
    });

    return () => {
      live = false;
    };
  }, [patientId]);

  useEffect(() => {
    if (patientId === null) return;
    const close = (event: KeyboardEvent) => {
      if (event.key === "Escape" && !editing) onClose();
    };
    window.addEventListener("keydown", close);
    return () => window.removeEventListener("keydown", close);
  }, [patientId, editing, onClose]);

  async function write() {
    if (!profile) return;
    setStarting(true);
    const result = await startPrescription(profile.patient.id);
    if (result.ok && result.data) router.push(`${routes.rxWrite}/${result.data}`);
    else {
      setStarting(false);
      toast.error(result.ok ? "Could not start the prescription." : result.message);
    }
  }

  if (typeof document === "undefined") return null;

  const patient = profile && profile.patient.id === patientId ? profile.patient : null;
  const rows = patient && profile ? profile.prescriptions : [];

  return createPortal(
    <AnimatePresence>
      {patientId !== null ? (
        <>
          <motion.div
            className="fixed inset-0 z-[60] bg-black/30 print:hidden"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={onClose}
          />
          <motion.aside
            role="dialog"
            aria-label="Patient details"
            className="fixed inset-y-0 right-0 z-[61] flex w-full max-w-md flex-col bg-white shadow-2xl print:hidden"
            initial={{ x: "100%" }}
            animate={{ x: 0 }}
            exit={{ x: "100%" }}
            transition={{ duration: 0.22, ease: "easeOut" }}
          >
            <div className="flex shrink-0 items-start justify-between gap-3 border-b border-gray-100 px-5 py-4">
              <div className="flex min-w-0 items-center gap-3">
                <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-50 text-base font-semibold text-[#136AFB]">
                  {patient ? patient.name.charAt(0).toUpperCase() : "·"}
                </span>
                <div className="min-w-0">
                  <h2 className="truncate text-base font-semibold text-gray-900">{patient?.name ?? "Patient"}</h2>
                  <p className="truncate text-xs text-gray-500">{patient?.code ?? ""}</p>
                </div>
              </div>
              <button type="button" onClick={onClose} aria-label="Close" className="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                <X className="h-5 w-5" />
              </button>
            </div>

            {loading || !patient ? (
              <div className="flex flex-1 items-center justify-center text-gray-400">
                <LoaderCircle className="h-6 w-6 animate-spin" />
              </div>
            ) : (
              <div className="thin-scrollbar min-h-0 flex-1 overflow-y-auto">
                <div className="flex gap-2 border-b border-gray-100 px-5 py-4">
                  <button
                    type="button"
                    onClick={write}
                    disabled={starting}
                    className="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-md bg-[#136AFB] px-4 text-sm font-semibold text-white hover:bg-[#0f57d1] disabled:opacity-60"
                  >
                    {starting ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <FilePlus2 className="h-4 w-4" />}
                    New prescription
                  </button>
                  <button
                    type="button"
                    onClick={() => setEditing(true)}
                    className="inline-flex h-10 items-center gap-2 rounded-md border border-gray-200 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50"
                  >
                    <Pencil className="h-4 w-4" />
                    Edit
                  </button>
                </div>

                <section className="border-b border-gray-100 px-5 py-4">
                  <h3 className="mb-3 text-sm font-semibold text-gray-900">Patient details</h3>
                  <dl className="grid grid-cols-2 gap-x-4 gap-y-3">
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
                  {patient.allergies.length > 0 ? (
                    <div className="mt-4">
                      <p className="text-xs text-gray-500">Allergies</p>
                      <div className="mt-1.5 flex flex-wrap gap-1.5">
                        {patient.allergies.map((item) => (
                          <span key={item} className="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700">
                            {item}
                          </span>
                        ))}
                      </div>
                    </div>
                  ) : null}
                  {patient.conditions.length > 0 ? (
                    <div className="mt-3">
                      <p className="text-xs text-gray-500">Chronic conditions</p>
                      <div className="mt-1.5 flex flex-wrap gap-1.5">
                        {patient.conditions.map((item) => (
                          <span key={item} className="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700">
                            {item}
                          </span>
                        ))}
                      </div>
                    </div>
                  ) : null}
                  {patient.notes ? (
                    <div className="mt-3">
                      <p className="text-xs text-gray-500">Notes</p>
                      <p className="mt-1 whitespace-pre-wrap text-sm text-gray-700">{patient.notes}</p>
                    </div>
                  ) : null}
                </section>

                <section className="px-5 py-4">
                  <h3 className="mb-3 text-sm font-semibold text-gray-900">
                    Prescriptions <span className="font-normal text-gray-400">· {rows.length}</span>
                  </h3>
                  {rows.length === 0 ? (
                    <p className="rounded-lg bg-gray-50 px-4 py-6 text-center text-sm text-gray-500">No prescriptions yet. Start the first one above.</p>
                  ) : (
                    <ul className="space-y-2.5">
                      {rows.map((row) => (
                        <li
                          key={row.id}
                          role="button"
                          tabIndex={0}
                          onClick={() => router.push(`${routes.rxWrite}/${row.id}`)}
                          onKeyDown={(event) => {
                            if (event.key === "Enter") router.push(`${routes.rxWrite}/${row.id}`);
                          }}
                          className="cursor-pointer rounded-lg border border-gray-200 p-3 transition hover:border-blue-300 hover:bg-blue-50/30"
                        >
                          <div className="flex items-center justify-between gap-2">
                            <span className="text-sm font-semibold text-gray-900">{row.number ?? "Draft"}</span>
                            <span className={cn("rounded-full px-2.5 py-0.5 text-xs font-medium", tone[row.status])}>{label[row.status]}</span>
                          </div>
                          <p className="mt-0.5 text-xs text-gray-500">
                            {formatDate(row.date)}
                            {row.diagnoses.length > 0 ? ` · ${row.diagnoses.join(", ")}` : ""}
                          </p>
                          <FollowUpBadge row={row} />
                          {row.status === "finalized" && row.followUpDate ? (
                            <div className="mt-2">
                              <FollowUpButton row={row} />
                            </div>
                          ) : null}
                        </li>
                      ))}
                    </ul>
                  )}
                </section>
              </div>
            )}
          </motion.aside>

          {editing && patient ? (
            <PatientModal
              open
              patient={patient}
              onClose={() => setEditing(false)}
              onSaved={(saved) => {
                setProfile((current) => (current ? { ...current, patient: saved } : current));
                setEditing(false);
                onChanged();
              }}
            />
          ) : null}
        </>
      ) : null}
    </AnimatePresence>,
    document.body,
  );
}
