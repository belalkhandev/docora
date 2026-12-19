"use client";

import { useEffect, useRef, useState } from "react";
import { usePathname, useRouter } from "next/navigation";
import { Search, X } from "lucide-react";
import { buildRxListQuery } from "@/lib/prescription/list-params";
import type { RxListParams, RxStatus } from "@/types/prescription";
import { DatePicker } from "@/components/ui/date-picker";
import { Select } from "@/components/ui/select";

const input =
  "rounded-sm border border-gray-200 bg-white px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 transition";

const SCANNED = /^[2-9A-HJKMNP-Z]{8}$|^RX-\d+(-R\d+)?$|\/rx\/[0-9a-f-]{36}/i;

export function PrescriptionFilters({ values }: { values: RxListParams }) {
  const router = useRouter();
  const pathname = usePathname();
  const [search, setSearch] = useState(values.search ?? "");
  const first = useRef(true);
  const timer = useRef(0);

  function apply(next: Partial<RxListParams>) {
    router.replace(`${pathname}${buildRxListQuery({ ...values, ...next, page: 1 })}`);
  }

  useEffect(() => {
    if (first.current) {
      first.current = false;
      return;
    }
    timer.current = window.setTimeout(() => {
      router.replace(`${pathname}${buildRxListQuery({ ...values, search: search.trim() || undefined, page: 1 })}`);
    }, 300);

    return () => window.clearTimeout(timer.current);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [search]);

  function openScanned() {
    const code = search.trim();
    if (!SCANNED.test(code)) return;
    window.clearTimeout(timer.current);
    router.push(`${pathname}/find?code=${encodeURIComponent(code)}`);
  }

  return (
    <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
      <div className="relative max-w-sm flex-1">
        <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400" />
        <input
          type="text"
          value={search}
          onChange={(event) => setSearch(event.target.value)}
          onKeyDown={(event) => event.key === "Enter" && openScanned()}
          placeholder="Search or scan ref, prescription no, patient or mobile"
          aria-label="Search prescriptions"
          className={`${input} w-full pl-9 pr-8`}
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
      <Select bare
        value={values.status ?? ""}
        onChange={(event) => apply({ status: (event.target.value || undefined) as RxStatus | undefined })}
        aria-label="Status"
        className={input}
      >
        <option value="">All statuses</option>
        <option value="draft">Draft</option>
        <option value="finalized">Finalized</option>
        <option value="voided">Voided</option>
      </Select>
      <DatePicker
        value={values.from ?? null}
        onChange={(next) => apply({ from: next || undefined })}
        maxDate={values.to}
        placeholder="From date"
        className="w-full lg:w-44"
      />
      <DatePicker
        value={values.to ?? null}
        onChange={(next) => apply({ to: next || undefined })}
        minDate={values.from}
        placeholder="To date"
        className="w-full lg:w-44"
      />
    </div>
  );
}
