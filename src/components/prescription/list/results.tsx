import { Pager } from "@/components/ui/pager";
import { routes } from "@/config/site";
import { buildRxListQuery } from "@/lib/prescription/list-params";
import type { Paginated } from "@/types/api";
import type { RxListParams, RxSummary } from "@/types/prescription";
import { PrescriptionTable } from "./table";

export function PrescriptionResults({ list, params }: { list: Paginated<RxSummary>; params: RxListParams }) {
  return (
    <div className="space-y-4">
      <PrescriptionTable rows={list.data} />
      <Pager meta={list.meta} noun="prescriptions" hrefForPage={(page) => `${routes.rxList}${buildRxListQuery({ ...params, page })}`} />
    </div>
  );
}
