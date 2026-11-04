import { formatNear, parseNear } from "@/lib/geo";
import { DOCTOR_STATUSES, type DoctorListParams, type DoctorStatus } from "@/types/doctor";

export type RawSearchParams = Record<string, string | string[] | undefined>;

export function first(value: string | string[] | undefined) {
  return Array.isArray(value) ? value[0] : value;
}

function isDoctorStatus(value: string | undefined): value is DoctorStatus {
  return DOCTOR_STATUSES.includes(value as DoctorStatus);
}

export function parseDoctorListParams(raw: RawSearchParams, perPage: number) {
  const status = first(raw.status);
  const page = Number(first(raw.page));

  return {
    search: first(raw.q)?.trim() || undefined,
    specialty: first(raw.specialty) || undefined,
    area: first(raw.area) || undefined,
    status: isDoctorStatus(status) ? status : undefined,
    near: parseNear(first(raw.near)),
    page: Number.isInteger(page) && page > 0 ? page : 1,
    perPage,
  } satisfies DoctorListParams;
}

export function buildDoctorListQuery(params: DoctorListParams) {
  const query = new URLSearchParams();
  if (params.search) query.set("q", params.search);
  if (params.area) query.set("area", params.area);
  if (params.specialty) query.set("specialty", params.specialty);
  if (params.status) query.set("status", params.status);
  if (params.near) query.set("near", formatNear(params.near));
  if (params.page && params.page > 1) query.set("page", String(params.page));
  const value = query.toString();

  return value ? `?${value}` : "";
}
