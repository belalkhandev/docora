import { router } from "@inertiajs/react";
import { Pager } from "@/components/ui/pager";
import { routes } from "@/config/site";
import { buildRxListQuery } from "@/lib/prescription/list-params";
import type { Paginated } from "@/types/api";
import type { RxListParams, RxSummary } from "@/types/prescription";
import { PrescriptionTable } from "./table";

export function PrescriptionResults({ list, params }: { list: Paginated<RxSummary>; params: RxListParams }) {
  const hrefForPage = (page: number) => `${routes.rxList}${buildRxListQuery({ ...params, page })}`;
  const { currentPage } = list.meta;

  function onDeleted() {
    if (list.data.length === 1 && currentPage > 1) router.visit(hrefForPage(currentPage - 1), { replace: true });
    else router.reload();
  }

  return (
    <div className="space-y-4">
      <PrescriptionTable rows={list.data} onDeleted={onDeleted} />
      <Pager meta={list.meta} noun="prescriptions" hrefForPage={hrefForPage} />
    </div>
  );
}
