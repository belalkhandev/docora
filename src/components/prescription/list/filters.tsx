"use client";

import { useState, type FormEvent, type KeyboardEvent } from "react";
import { usePathname, useRouter } from "next/navigation";
import { RotateCcw, Search, X } from "lucide-react";
import { buildRxListQuery, hasRxFilters } from "@/lib/prescription/list-params";
import type { RxListParams, RxStatus } from "@/types/prescription";
import { Button } from "@/components/ui/button";
import { DatePicker } from "@/components/ui/date-picker";
import { Select } from "@/components/ui/select";

const input =
  "rounded-sm border border-gray-200 bg-white px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 transition";

const SCANNED = /^[2-9A-HJKMNP-Z]{8}$|^RX-\d+(-R\d+)?$|\/rx\/[0-9a-f-]{36}/i;

interface PrescriptionFiltersProps {
  chambers: { id: number; name: string }[];
  values: RxListParams;
}

export function PrescriptionFilters({ chambers, values }: PrescriptionFiltersProps) {
  const router = useRouter();
  const pathname = usePathname();
  const [draft, setDraft] = useState(values);
  const search = draft.search ?? "";
  const hasApplied = hasRxFilters(values);
  const canSubmit = hasApplied || hasRxFilters(draft);

  function change(next: Partial<RxListParams>) {
    setDraft((current) => ({ ...current, ...next }));
  }

  function apply(event: FormEvent) {
    event.preventDefault();
    router.replace(`${pathname}${buildRxListQuery({ ...draft, search: search.trim(), page: 1 })}`);
  }

  function reset() {
    setDraft({});
    if (hasApplied) router.replace(pathname);
  }

  function openScanned(event: KeyboardEvent) {
    const code = search.trim();
    if (event.key !== "Enter" || !SCANNED.test(code)) return;
    event.preventDefault();
    const others = buildRxListQuery({ ...draft, search: undefined, page: 1 });
    router.push(`${pathname}/find${others ? `${others}&` : "?"}code=${encodeURIComponent(code)}`);
  }

  return (
    <form onSubmit={apply} className="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center">
      <div className="relative max-w-sm flex-1 lg:min-w-64">
        <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400" />
        <input
          type="text"
          value={search}
          onChange={(event) => change({ search: event.target.value })}
          onKeyDown={openScanned}
          placeholder="Search or scan ref, prescription no, patient or mobile"
          aria-label="Search prescriptions"
          className={`${input} w-full pl-9 pr-8`}
        />
        {search ? (
          <button
            type="button"
            onClick={() => change({ search: undefined })}
            aria-label="Clear search"
            className="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
          >
            <X className="h-3.5 w-3.5" />
          </button>
        ) : null}
      </div>
      {chambers.length > 1 ? (
        <Select bare
          value={draft.chamberId ?? ""}
          onChange={(event) => change({ chamberId: Number(event.target.value) || undefined })}
          aria-label="Chamber"
          className={`${input} lg:w-52`}
        >
          <option value="">All chambers</option>
          {chambers.map((chamber) => (
            <option key={chamber.id} value={chamber.id}>
              {chamber.name}
            </option>
          ))}
        </Select>
      ) : null}
      <Select bare
        value={draft.status ?? ""}
        onChange={(event) => change({ status: (event.target.value || undefined) as RxStatus | undefined })}
        aria-label="Status"
        className={input}
      >
        <option value="">All statuses</option>
        <option value="draft">Draft</option>
        <option value="finalized">Finalized</option>
        <option value="voided">Voided</option>
      </Select>
      <DatePicker
        value={draft.from ?? null}
        onChange={(next) => change({ from: next || undefined })}
        maxDate={draft.to}
        placeholder="From date"
        className="w-full lg:w-44"
      />
      <DatePicker
        value={draft.to ?? null}
        onChange={(next) => change({ to: next || undefined })}
        minDate={draft.from}
        placeholder="To date"
        className="w-full lg:w-44"
      />
      <div className="flex gap-2">
        <Button type="submit" disabled={!canSubmit} className="flex-1">
          <Search className="h-4 w-4" />
          Search
        </Button>
        <Button variant="secondary" disabled={!canSubmit} onClick={reset} className="flex-1">
          <RotateCcw className="h-4 w-4" />
          Reset
        </Button>
      </div>
    </form>
  );
}
