"use client";

import { useRef, useState, useTransition } from "react";
import { usePathname, useRouter } from "next/navigation";
import { LoaderCircle, Search, X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input, Select } from "@/components/ui/field";
import { buildDoctorListQuery } from "@/lib/doctors/search-params";
import { capitalize } from "@/lib/utils";
import { DOCTOR_STATUSES, type DoctorListParams } from "@/types/doctor";

interface DoctorFiltersProps {
  specialties: string[];
  values: Pick<DoctorListParams, "search" | "specialty" | "status">;
}

const SEARCH_DEBOUNCE_MS = 300;

export function DoctorFilters({ specialties, values }: DoctorFiltersProps) {
  const router = useRouter();
  const pathname = usePathname();
  const [isPending, startTransition] = useTransition();
  const [search, setSearch] = useState(values.search ?? "");
  const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
  const hasFilters = Boolean(search || values.specialty || values.status);

  function apply(next: Pick<DoctorListParams, "search" | "specialty" | "status">) {
    clearTimeout(timer.current);
    startTransition(() => {
      router.replace(`${pathname}${buildDoctorListQuery(next)}`, { scroll: false });
    });
  }

  function handleSearch(value: string) {
    setSearch(value);
    clearTimeout(timer.current);
    timer.current = setTimeout(
      () => apply({ ...values, search: value.trim() || undefined }),
      SEARCH_DEBOUNCE_MS,
    );
  }

  function handleReset() {
    setSearch("");
    apply({});
  }

  return (
    <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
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
          placeholder="Search by name, email, specialty or city"
          aria-label="Search doctors"
          className="pl-9"
        />
      </div>
      <Select
        value={values.specialty ?? ""}
        onChange={(event) =>
          apply({ ...values, search: search.trim() || undefined, specialty: event.target.value || undefined })
        }
        aria-label="Filter by specialty"
        className="sm:w-48"
      >
        <option value="">All specialties</option>
        {specialties.map((specialty) => (
          <option key={specialty} value={specialty}>
            {specialty}
          </option>
        ))}
      </Select>
      <Select
        value={values.status ?? ""}
        onChange={(event) =>
          apply({
            ...values,
            search: search.trim() || undefined,
            status: (event.target.value || undefined) as DoctorListParams["status"],
          })
        }
        aria-label="Filter by status"
        className="sm:w-52"
      >
        <option value="">All statuses</option>
        {DOCTOR_STATUSES.map((status) => (
          <option key={status} value={status}>
            {capitalize(status)}
          </option>
        ))}
        <option value="unclaimed">Imported, not claimed</option>
      </Select>
      {hasFilters ? (
        <Button variant="ghost" onClick={handleReset}>
          <X className="h-4 w-4" />
          Reset
        </Button>
      ) : null}
    </div>
  );
}
