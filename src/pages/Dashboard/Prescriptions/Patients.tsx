import { Head, Link, router } from "@inertiajs/react";
import { FilePlus2, Search, UserPlus, UsersRound, X } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { deletePatient } from "@/actions/prescriptions";
import { DeleteButton, deletePatientText } from "@/components/prescription/delete-button";
import { PageHeader } from "@/components/layout/page-header";
import { Pager } from "@/components/ui/pager";
import { PatientModal } from "@/components/prescription/patient-modal";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { cn } from "@/lib/utils";
import type { Paginated } from "@/types/api";

interface PatientRow {
  id: number;
  code: string;
  name: string;
  phone: string | null;
  age: string | null;
  gender: string;
  weight: string | null;
  bloodGroup: string | null;
  visits: number;
  lastVisit: string | null;
}

interface Props {
  patients: unknown;
  filters: { search: string | null; page: number; per_page: number };
}

const head = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500";

function formatDate(value: string | null) {
  if (!value) return "-";
  const [year, month, day] = value.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
}

function genderLabel(value: string) {
  return value ? value.charAt(0).toUpperCase() + value.slice(1) : "";
}

export default function Patients({ patients, filters }: Props) {
  const list = camel<Paginated<PatientRow>>(patients);
  const { total, from, currentPage } = list.meta;
  const [search, setSearch] = useState(filters.search ?? "");
  const first = useRef(true);
  const [adding, setAdding] = useState(false);
  const view = (id: number) => router.visit(routes.rxPatient(id));

  const visit = (page: number, term = search) =>
    router.get(
      routes.rxPatients,
      { ...(term.trim() ? { search: term.trim() } : {}), ...(page > 1 ? { page } : {}) },
      { preserveScroll: true, preserveState: true, replace: true },
    );

  useEffect(() => {
    if (first.current) {
      first.current = false;
      return;
    }
    const timer = window.setTimeout(() => visit(1), 300);
    return () => window.clearTimeout(timer);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [search]);

  function onDeleted() {
    if (list.data.length === 1 && currentPage > 1) visit(currentPage - 1);
    else router.reload();
  }

  const deleteButton = (row: PatientRow) => (
    <DeleteButton
      iconOnly
      label={`Delete ${row.name}`}
      title="Delete patient"
      description={deletePatientText(row.name)}
      remove={() => deletePatient(row.id)}
      onDeleted={onDeleted}
    />
  );

  const serialStart = from ?? 1;
  const details = (row: PatientRow) => [row.age, genderLabel(row.gender), row.bloodGroup].filter(Boolean).join(" · ");

  return (
    <div className="space-y-4">
      <Head title="Patients · Dashboard" />
      <PageHeader
        title="Patients"
        actions={
          <>
            <Link href={routes.rxWriteNew} className={buttonStyles({ variant: "secondary" })}>
              <FilePlus2 className="h-4 w-4" />
              New prescription
            </Link>
            <button type="button" onClick={() => setAdding(true)} className={buttonStyles()}>
              <UserPlus className="h-4 w-4" />
              Add patient
            </button>
          </>
        }
      />

      {adding ? (
        <PatientModal
          open
          onClose={() => setAdding(false)}
          onSaved={(saved) => {
            setAdding(false);
            view(saved.id);
          }}
        />
      ) : null}

      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="relative max-w-sm flex-1">
          <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400" />
          <input
            type="text"
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Search patient name, ID or mobile…"
            aria-label="Search patients"
            className="w-full rounded-sm border border-gray-200 bg-white py-2.5 pl-9 pr-8 text-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
          />
          {search ? (
            <button
              type="button"
              onClick={() => setSearch("")}
              aria-label="Clear search"
              className="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
            >
              <X className="h-3.5 w-3.5" />
            </button>
          ) : null}
        </div>
        <p className="text-sm text-gray-500">
          {total} {total === 1 ? "patient" : "patients"}
        </p>
      </div>

      {list.data.length === 0 ? (
        <div className="rounded-2xl bg-white p-8 text-center ring-1 ring-gray-100">
          <UsersRound className="mx-auto h-7 w-7 text-gray-300" />
          <p className="mt-3 text-sm font-semibold text-gray-900">{filters.search ? "No patients match this search" : "No patients yet"}</p>
          {!filters.search ? (
            <p className="mx-auto mt-1 max-w-lg text-sm text-gray-500">Add a patient to get started, or they appear here once you write a prescription for them.</p>
          ) : null}
        </div>
      ) : (
        <>
          <div className="hidden overflow-hidden rounded-xl bg-white ring-1 ring-gray-200 sm:block">
            <div className="overflow-x-auto">
              <table className="w-full border-collapse text-sm">
                <thead>
                  <tr className="border-b border-gray-200 bg-gray-50">
                    <th scope="col" className={cn(head, "w-14 whitespace-nowrap")}>
                      SL
                    </th>
                    <th scope="col" className={head}>
                      Patient
                    </th>
                    <th scope="col" className={head}>
                      Mobile
                    </th>
                    <th scope="col" className={head}>
                      Details
                    </th>
                    <th scope="col" className={head}>
                      Prescriptions
                    </th>
                    <th scope="col" className={head}>
                      Last visit
                    </th>
                    <th scope="col" className={head}>
                      Action
                    </th>
                  </tr>
                </thead>
                <tbody>
                  {list.data.map((row, index) => (
                    <tr
                      key={row.id}
                      onClick={() => view(row.id)}
                      className="cursor-pointer border-b border-gray-100 last:border-0 hover:bg-blue-50/40"
                    >
                      <td className="px-5 py-4 align-middle text-sm font-medium tabular-nums text-gray-400">{serialStart + index}</td>
                      <td className="min-w-0 px-5 py-4 align-middle">
                        <p className="truncate text-sm font-medium text-gray-900">{row.name}</p>
                        <p className="truncate text-xs text-gray-500">{row.code}</p>
                      </td>
                      <td className="whitespace-nowrap px-5 py-4 align-middle text-sm text-gray-700">{row.phone ?? "-"}</td>
                      <td className="px-5 py-4 align-middle text-sm text-gray-600">{details(row) || "-"}</td>
                      <td className="px-5 py-4 align-middle text-sm tabular-nums text-gray-700">{row.visits}</td>
                      <td className="whitespace-nowrap px-5 py-4 align-middle text-sm text-gray-600">{formatDate(row.lastVisit)}</td>
                      <td onClick={(event) => event.stopPropagation()} className="cursor-default px-5 py-4 align-middle">
                        {deleteButton(row)}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

          <div className="flex flex-col gap-3 sm:hidden">
            {list.data.map((row) => (
              <div key={row.id} role="button" tabIndex={0} onClick={() => view(row.id)} className="cursor-pointer space-y-1 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-sm font-semibold text-gray-900">{row.name}</span>
                  <span className="text-xs text-gray-500">{row.code}</span>
                </div>
                <p className="text-xs text-gray-500">{[row.phone, details(row)].filter(Boolean).join(" · ")}</p>
                <p className="text-xs text-gray-500">
                  {row.visits} {row.visits === 1 ? "prescription" : "prescriptions"} · Last visit {formatDate(row.lastVisit)}
                </p>
                <div onClick={(event) => event.stopPropagation()} className="-ml-2 w-fit">
                  {deleteButton(row)}
                </div>
              </div>
            ))}
          </div>

          <Pager
            meta={list.meta}
            noun="patients"
            hrefForPage={(page) => {
              const query = new URLSearchParams({ ...(search.trim() ? { search: search.trim() } : {}), ...(page > 1 ? { page: String(page) } : {}) }).toString();
              return `${routes.rxPatients}${query ? `?${query}` : ""}`;
            }}
          />
        </>
      )}
    </div>
  );
}
