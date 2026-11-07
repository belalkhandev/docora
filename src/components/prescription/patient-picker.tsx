"use client";

import { useEffect, useRef, useState, useSyncExternalStore, type FormEvent } from "react";
import { createPortal } from "react-dom";
import { useRouter } from "next/navigation";
import { LoaderCircle, Search, UserPlus, X } from "lucide-react";
import { toast } from "sonner";
import { createPatient, searchPatients, startPrescription } from "@/actions/prescriptions";
import { routes } from "@/config/site";
import { toastAction } from "@/lib/toast";
import { capitalize, cn } from "@/lib/utils";
import type { ActionFailure } from "@/types/api";
import { GENDERS, type Gender } from "@/types/appointment";
import type { RxPatient } from "@/types/prescription";
import { RxDialog, dialogCancel, dialogConfirm, dialogInput } from "./dialog";
import { useDropdownPosition, useOutside } from "./editor/ui";
import { Select } from "@/components/ui/select";

function MatchText({ text, term }: { text: string; term: string }) {
  const at = term ? text.toLowerCase().indexOf(term) : -1;
  if (at < 0) return <>{text}</>;

  return (
    <>
      {text.slice(0, at)}
      <span className="font-semibold text-[#136AFB]">{text.slice(at, at + term.length)}</span>
      {text.slice(at + term.length)}
    </>
  );
}

function GenderAvatar({ gender }: { gender?: string | null }) {
  const value = gender?.toLowerCase();
  const female = value === "female";
  const male = value === "male";

  return (
    <svg
      viewBox="0 0 40 40"
      aria-hidden="true"
      className="h-9 w-9 shrink-0 overflow-hidden rounded-full ring-1 ring-black/5"
    >
      <rect width="40" height="40" fill={female ? "#FCE7F3" : male ? "#DBEAFE" : "#E2E8F0"} />
      {female ? <path d="M9 24c0-9 4-15 11-15s11 6 11 15c0 4-1 7-3 9H12c-2-2-3-5-3-9Z" fill="#7C3F58" /> : null}
      <path d="M6 40c1-8 7-12 14-12s13 4 14 12Z" fill={female ? "#EC4899" : male ? "#3B82F6" : "#94A3B8"} />
      <rect x="17" y="22" width="6" height="7" rx="2" fill="#E8B898" />
      <ellipse cx="20" cy="17" rx="6.5" ry="7.5" fill="#F2C9A5" />
      {male ? <path d="M13.5 15.5c0-5 3-7.5 6.5-7.5s6.5 2.5 6.5 7.5c-1.5-2-4-3-6.5-3s-5 1-6.5 3Z" fill="#3F2A1D" /> : null}
      {female ? <path d="M13.5 17c0-6 2.8-9 6.5-9s6.5 3 6.5 9c-1.2-3-3.8-4.5-6.5-4.5S14.7 14 13.5 17Z" fill="#7C3F58" /> : null}
    </svg>
  );
}

interface PatientModalProps {
  open: boolean;
  initialName: string;
  initialPhone: string;
  onClose: () => void;
  onSaved: (patient: RxPatient) => void;
}

function PatientModal({ open, initialName, initialPhone, onClose, onSaved }: PatientModalProps) {
  const [values, setValues] = useState({
    name: initialName,
    phone: initialPhone,
    age: "",
    gender: "female" as Gender,
    weight: "",
    bloodGroup: "",
  });
  const [failure, setFailure] = useState<ActionFailure | null>(null);
  const [busy, setBusy] = useState(false);
  const errors = failure?.fieldErrors ?? {};

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    const result = await toastAction(createPatient(values), "Adding patient…");
    setBusy(false);
    if (result.ok && result.data) onSaved(result.data);
    else if (!result.ok) setFailure(result);
  }

  const label = "mb-1.5 block text-sm font-medium text-gray-700";
  const invalid = "border-red-300 focus:border-red-500 focus:ring-red-100";

  return (
    <RxDialog open={open} onClose={onClose} title="Add patient" className="max-w-lg!">
      <form onSubmit={handleSubmit} noValidate className="space-y-4">
        <div>
          <label htmlFor="pt-name" className={label}>
            Name
          </label>
          <input
            id="pt-name"
            autoFocus
            value={values.name}
            onChange={(event) => setValues({ ...values, name: event.target.value })}
            className={cn(dialogInput, errors.name && invalid)}
          />
          {errors.name ? <p className="mt-1 text-xs text-red-600">{errors.name}</p> : null}
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <label htmlFor="pt-phone" className={label}>
              Mobile number
            </label>
            <input
              id="pt-phone"
              type="tel"
              placeholder="+880 1XXX XXXXXX"
              value={values.phone}
              onChange={(event) => setValues({ ...values, phone: event.target.value })}
              className={cn(dialogInput, errors.phone && invalid)}
            />
            {errors.phone ? <p className="mt-1 text-xs text-red-600">{errors.phone}</p> : null}
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label htmlFor="pt-age" className={label}>
                Age
              </label>
              <input
                id="pt-age"
                value={values.age}
                onChange={(event) => setValues({ ...values, age: event.target.value })}
                className={dialogInput}
              />
            </div>
            <div>
              <label htmlFor="pt-gender" className={label}>
                Gender
              </label>
              <Select bare
                id="pt-gender"
                value={values.gender}
                onChange={(event) => setValues({ ...values, gender: event.target.value as Gender })}
                className={dialogInput}
              >
                {GENDERS.map((gender) => (
                  <option key={gender} value={gender}>
                    {capitalize(gender)}
                  </option>
                ))}
              </Select>
            </div>
          </div>
          <div>
            <label htmlFor="pt-weight" className={label}>
              Weight (kg)
            </label>
            <input
              id="pt-weight"
              value={values.weight}
              onChange={(event) => setValues({ ...values, weight: event.target.value })}
              className={dialogInput}
            />
          </div>
          <div>
            <label htmlFor="pt-blood" className={label}>
              Blood group
            </label>
            <input
              id="pt-blood"
              placeholder="e.g. B+"
              value={values.bloodGroup}
              onChange={(event) => setValues({ ...values, bloodGroup: event.target.value })}
              className={dialogInput}
            />
          </div>
        </div>
        <div className="flex justify-end gap-2 pt-2">
          <button type="button" onClick={onClose} disabled={busy} className={dialogCancel}>
            Cancel
          </button>
          <button type="submit" disabled={busy} className={dialogConfirm}>
            {busy ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
            Add patient
          </button>
        </div>
      </form>
    </RxDialog>
  );
}

export const PATIENT_SEARCH_ID = "rx-patient-search";

interface PatientPickerProps {
  chamberId: number | null;
}

export function PatientPicker({ chamberId }: PatientPickerProps) {
  const router = useRouter();
  const [query, setQuery] = useState("");
  const [open, setOpen] = useState(false);
  const [highlight, setHighlight] = useState(0);
  const [list, setList] = useState<RxPatient[]>([]);
  const [searched, setSearched] = useState<string | null>(null);
  const [starting, setStarting] = useState(false);
  const [adding, setAdding] = useState(false);
  const mounted = useSyncExternalStore(
    () => () => undefined,
    () => true,
    () => false,
  );
  const box = useRef<HTMLDivElement>(null);
  const menuStyle = useDropdownPosition(box, open, 440);
  useOutside(box, () => setOpen(false), open);

  const term = query.trim().toLowerCase();
  const isPhone = /^\+?\d[\d\s-]*$/.test(query.trim());
  const loading = searched !== term;
  const canCreate = !loading && term !== "" && list.length === 0;

  useEffect(() => {
    if (!open) return;
    const timer = window.setTimeout(async () => {
      setList(await searchPatients(term));
      setHighlight(0);
      setSearched(term);
    }, 220);

    return () => window.clearTimeout(timer);
  }, [term, open]);

  async function choose(patient: RxPatient) {
    setOpen(false);
    setQuery("");
    setStarting(true);
    const result = await startPrescription(patient.id, null, chamberId);
    if (result.ok && result.data) router.push(`${routes.rxWrite}/${result.data}`);
    else {
      setStarting(false);
      toast.error(result.ok ? "Could not start the prescription." : result.message);
    }
  }

  return (
    <section className="mt-6 print:hidden">
      <div
        ref={box}
        className="flex h-[42px] overflow-hidden rounded-lg border border-slate-300 bg-white p-[2px] transition focus-within:border-[#136AFB]"
      >
        <div className="relative flex-1">
          {starting ? (
            <LoaderCircle className="absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 animate-spin text-[#136AFB]" />
          ) : (
            <Search className="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-500" />
          )}
          <input
            id={PATIENT_SEARCH_ID}
            autoFocus
            disabled={starting}
            value={query}
            onChange={(event) => {
              setQuery(event.target.value);
              setOpen(event.target.value.trim() !== "");
            }}
            onKeyDown={(event) => {
              if (event.key === "ArrowDown") {
                event.preventDefault();
                if (!open) {
                  setOpen(true);
                  return;
                }
                setHighlight((current) => Math.max(0, Math.min(current + 1, list.length - 1)));
              }
              if (event.key === "ArrowUp") {
                event.preventDefault();
                setHighlight((current) => Math.max(current - 1, 0));
              }
              if (event.key === "Enter" && open && list[highlight]) {
                event.preventDefault();
                void choose(list[highlight]);
              }
              if (event.key === "Enter" && open && canCreate) {
                event.preventDefault();
                setOpen(false);
                setAdding(true);
              }
            }}
            placeholder={starting ? "Starting the prescription…" : "Search Patient by phone/name or patient id"}
            aria-label="Search patient"
            className="h-full w-full bg-transparent pl-11 pr-9 text-sm text-slate-700 placeholder:text-slate-500 focus:outline-none"
          />
          {query ? (
            <button
              type="button"
              title="Clear"
              aria-label="Clear"
              onClick={() => {
                setQuery("");
                setOpen(false);
              }}
              className="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
            >
              <X className="h-[15px] w-[15px]" strokeWidth={2} />
            </button>
          ) : null}
        </div>
        <button
          type="button"
          disabled={starting}
          onClick={() => {
            setOpen(false);
            setAdding(true);
          }}
          className="h-full shrink-0 rounded-md bg-[#136AFB] px-7 text-sm font-semibold text-white transition hover:bg-[#0f57d1] disabled:opacity-50"
        >
          Add Patient
        </button>
      </div>

      {open && mounted
        ? createPortal(
            <div
              data-rx-portal
              style={menuStyle}
              className="thin-scrollbar z-[60] overflow-y-auto rounded-xl bg-white py-2 shadow-lg ring-1 ring-slate-200 print:hidden"
            >
              <div>
                {list.map((patient, index) => (
                  <button
                    key={patient.id}
                    type="button"
                    onMouseDown={(event) => event.preventDefault()}
                    onMouseEnter={() => setHighlight(index)}
                    onClick={() => void choose(patient)}
                    className={cn(
                      "flex w-full items-center gap-3 border-b border-slate-100 px-4 py-2 text-left text-sm transition last:border-b-0",
                      index === highlight ? "bg-slate-100" : "",
                    )}
                  >
                    <GenderAvatar gender={patient.gender} />
                    <span className="min-w-0 flex-1">
                      <span className="block truncate font-medium text-slate-900">
                        <MatchText text={patient.name} term={term} />
                      </span>
                      <span className="mt-0.5 flex items-center gap-x-1.5 truncate text-xs text-slate-500">
                        {[
                          patient.phone ? <MatchText key="phone" text={patient.phone} term={term} /> : null,
                          patient.age ? <span key="age">Age {patient.age}</span> : null,
                          patient.bloodGroup ? <span key="blood">Blood {patient.bloodGroup}</span> : null,
                          patient.code ? <MatchText key="code" text={patient.code} term={term} /> : null,
                        ]
                          .filter(Boolean)
                          .flatMap((node, i) =>
                            i === 0
                              ? [node]
                              : [
                                  <span key={`dot${i}`} aria-hidden="true">
                                    ·
                                  </span>,
                                  node,
                                ],
                          )}
                      </span>
                    </span>
                  </button>
                ))}
              </div>
              {canCreate ? (
                <button
                  type="button"
                  onMouseDown={(event) => event.preventDefault()}
                  onClick={() => {
                    setOpen(false);
                    setAdding(true);
                  }}
                  className={cn(
                    "flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left transition hover:bg-blue-50",
                    list.length > 0 && "mt-1 border-t border-slate-100 pt-3",
                  )}
                >
                  <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                    <UserPlus className="h-4 w-4" strokeWidth={2} />
                  </span>
                  <span className="min-w-0">
                    <span className="block truncate text-sm font-semibold text-blue-700">
                      Create patient &quot;{query.trim()}&quot;
                    </span>
                    <span className="block text-xs text-slate-500">
                      No match found - add as a new {isPhone ? "phone number" : "name"}
                    </span>
                  </span>
                </button>
              ) : null}
              {loading && list.length === 0 ? (
                <div className="flex items-center justify-center gap-2 px-3 py-8 text-sm text-slate-400">
                  <LoaderCircle className="h-[15px] w-[15px] animate-spin" /> Searching…
                </div>
              ) : null}
              {!loading && !canCreate && list.length === 0 && term === "" ? (
                <p className="px-3 py-8 text-center text-sm text-slate-400">Start typing a name, phone or patient id</p>
              ) : null}
            </div>,
            document.body,
          )
        : null}

      <PatientModal
        key={adding ? term : "closed"}
        open={adding}
        initialName={isPhone ? "" : query.trim()}
        initialPhone={isPhone ? query.trim() : ""}
        onClose={() => setAdding(false)}
        onSaved={(patient) => {
          setAdding(false);
          void choose(patient);
        }}
      />
    </section>
  );
}
