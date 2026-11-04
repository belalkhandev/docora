"use client";

import { useState, useTransition } from "react";
import { listPrescriptions } from "@/actions/prescriptions";
import { ViewMoreButton } from "@/components/ui/view-more";
import type { Paginated } from "@/types/api";
import type { RxListParams, RxSummary } from "@/types/prescription";
import { PrescriptionTable } from "./table";

export function PrescriptionResults({ initial, params }: { initial: Paginated<RxSummary>; params: RxListParams }) {
  const [rows, setRows] = useState(initial.data);
  const [page, setPage] = useState(initial.meta.currentPage);
  const [isPending, startTransition] = useTransition();
  const { lastPage, total } = initial.meta;

  function loadMore() {
    startTransition(async () => {
      const next = await listPrescriptions({ ...params, page: page + 1 });
      setRows((current) => {
        const known = new Set(current.map((row) => row.id));
        return [...current, ...next.data.filter((row) => !known.has(row.id))];
      });
      setPage(next.meta.currentPage);
    });
  }

  return (
    <>
      <PrescriptionTable rows={rows} />
      {page < lastPage ? (
        <ViewMoreButton onClick={loadMore} loading={isPending} remaining={total - rows.length} />
      ) : null}
    </>
  );
}
