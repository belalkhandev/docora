import { first, type RawSearchParams } from "@/lib/doctors/search-params";
import type { RxListParams, RxStatus } from "@/types/prescription";

const STATUSES: RxStatus[] = ["draft", "finalized", "voided"];
const DATE = /^\d{4}-\d{2}-\d{2}$/;

export function parseRxListParams(raw: RawSearchParams, perPage: number): RxListParams {
  const status = first(raw.status);
  const from = first(raw.from);
  const to = first(raw.to);
  const page = Number(first(raw.page));

  return {
    search: first(raw.q)?.trim() || undefined,
    status: STATUSES.includes(status as RxStatus) ? (status as RxStatus) : undefined,
    from: from && DATE.test(from) ? from : undefined,
    to: to && DATE.test(to) ? to : undefined,
    page: Number.isInteger(page) && page > 0 ? page : 1,
    perPage,
  };
}

export function hasRxFilters({ search, chamberId, status, from, to }: RxListParams) {
  return !!(search?.trim() || chamberId || status || from || to);
}

export function buildRxListQuery(params: RxListParams) {
  const query = new URLSearchParams();
  if (params.search) query.set("q", params.search);
  if (params.chamberId) query.set("chamber", String(params.chamberId));
  if (params.status) query.set("status", params.status);
  if (params.from) query.set("from", params.from);
  if (params.to) query.set("to", params.to);
  if (params.page && params.page > 1) query.set("page", String(params.page));
  const value = query.toString();

  return value ? `?${value}` : "";
}
