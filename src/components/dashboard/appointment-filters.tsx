"use client";

import { useRef, useState, useTransition } from "react";
import { usePathname, useRouter } from "next/navigation";
import { LoaderCircle, Search, X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { DatePicker } from "@/components/ui/date-picker";
import { Input, Select } from "@/components/ui/field";
import { buildAppointmentQuery, type AppointmentQuery } from "@/lib/appointments/query";
import { capitalize } from "@/lib/utils";
import { APPOINTMENT_STATUSES, type AppointmentStatus } from "@/types/appointment";

interface AppointmentFiltersProps {
  chambers: { id: number; name: string }[];
  values: AppointmentQuery;
}

export function AppointmentFilters({ chambers, values }: AppointmentFiltersProps) {
  const router = useRouter();
  const pathname = usePathname();
  const [isPending, startTransition] = useTransition();
  const [search, setSearch] = useState(values.search ?? "");
  const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
  const hasFilters = Boolean(search || values.chamberId || values.status || values.from || values.to);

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
    apply({ search: undefined, chamberId: undefined, status: undefined, from: undefined, to: undefined });
  }

  return (
    <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center">
      <div className="relative flex-1">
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
