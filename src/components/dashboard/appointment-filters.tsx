"use client";

import { useRef, useState, useTransition } from "react";
import { usePathname, useRouter } from "next/navigation";
import { LoaderCircle, Search, X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { DatePicker } from "@/components/ui/date-picker";
import { Input, Select } from "@/components/ui/field";
import { buildAppointmentQuery, type AppointmentQuery } from "@/lib/appointments/query";
import { capitalize } from "@/lib/utils";
import { APPOINTMENT_STATUSES, VISIT_TYPES, visitTypeLabel, type AppointmentStatus, type VisitType } from "@/types/appointment";

interface AppointmentFiltersProps {
  chambers: { id: number; name: string }[];
  doctors?: { id: number; name: string }[];
  values: AppointmentQuery;
}

export function AppointmentFilters({ chambers, doctors = [], values }: AppointmentFiltersProps) {
  const router = useRouter();
  const pathname = usePathname();
  const [isPending, startTransition] = useTransition();
  const [search, setSearch] = useState(values.search ?? "");
  const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
  const hasFilters = Boolean(search || values.doctorId || values.chamberId || values.status || values.visitType || values.from || values.to);

  function apply(next: Partial<AppointmentQuery>) {
    clearTimeout(timer.current);
    startTransition(() => {
      router.replace(`${pathname}${buildAppointmentQuery({ ...values, ...next, page: undefined })}`, {
        scroll: false,
      });
    });
  }

  function handleSearch(value: string) {
    setSearch(value);
    clearTimeout(timer.current);
    timer.current = setTimeout(() => apply({ search: value.trim() || undefined }), 300);
  }

  function reset() {
    setSearch("");
    apply({ search: undefined, doctorId: undefined, chamberId: undefined, status: undefined, visitType: undefined, from: undefined, to: undefined });
  }

  return (
    <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:flex-wrap sm:items-center">
      <div className="relative flex-1 sm:min-w-56">
        <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
          {isPending ? (
            <LoaderCircle className="h-4 w-4 animate-spin" />
          ) : (
            <Search className="h-4 w-4" />
          )}
        </span>
        <Input
          type="search"
          value={search}
          onChange={(event) => handleSearch(event.target.value)}
          placeholder="Search patient name, phone or reference"
          aria-label="Search appointments"
          className="pl-9"
        />
      </div>
      {doctors.length > 1 ? (
        <Select
          value={values.doctorId ?? ""}
          onChange={(event) => apply({ doctorId: Number(event.target.value) || undefined, chamberId: undefined })}
          aria-label="Filter by doctor"
          className="sm:w-52"
        >
          <option value="">All doctors</option>
          {doctors.map((doctor) => (
            <option key={doctor.id} value={doctor.id}>
              {doctor.name}
            </option>
          ))}
        </Select>
      ) : null}
      {chambers.length > 1 ? (
        <Select
          value={values.chamberId ?? ""}
          onChange={(event) => apply({ chamberId: Number(event.target.value) || undefined })}
          aria-label="Filter by chamber"
          className="sm:w-52"
        >
          <option value="">All chambers</option>
          {chambers.map((chamber) => (
            <option key={chamber.id} value={chamber.id}>
              {chamber.name}
            </option>
          ))}
        </Select>
      ) : null}
      <Select
        value={values.status ?? ""}
        onChange={(event) =>
          apply({ status: (event.target.value || undefined) as AppointmentStatus | undefined })
        }
        aria-label="Filter by status"
        className="sm:w-40"
      >
        <option value="">All statuses</option>
        {APPOINTMENT_STATUSES.map((status) => (
          <option key={status} value={status}>
            {capitalize(status)}
          </option>
        ))}
      </Select>
      <Select
        value={values.visitType ?? ""}
        onChange={(event) => apply({ visitType: (event.target.value || undefined) as VisitType | undefined })}
        aria-label="Filter by visit type"
        className="sm:w-40"
      >
        <option value="">All visit types</option>
        {VISIT_TYPES.map((type) => (
          <option key={type} value={type}>
            {visitTypeLabel[type]}
          </option>
        ))}
      </Select>
      <DatePicker
        value={values.from ?? null}
        onChange={(date) => apply({ from: date ?? undefined })}
        maxDate={values.to}
        placeholder="From date"
        className="sm:w-40"
      />
      <DatePicker
        value={values.to ?? null}
        onChange={(date) => apply({ to: date ?? undefined })}
        minDate={values.from}
        placeholder="To date"
        className="sm:w-40"
      />
      {hasFilters ? (
        <Button variant="ghost" onClick={reset}>
          <X className="h-4 w-4" />
          Reset
        </Button>
      ) : null}
    </div>
  );
}
