import { first, type RawSearchParams } from "@/lib/doctors/search-params";
import {
  APPOINTMENT_STATUSES,
  APPOINTMENT_VIEWS,
  type AppointmentFilters,
  type AppointmentStatus,
  type AppointmentView,
} from "@/types/appointment";

export interface AppointmentQuery extends AppointmentFilters {
  view: AppointmentView;
}

const DATE = /^\d{4}-\d{2}-\d{2}$/;

function isoDate(value: string | undefined) {
  return value && DATE.test(value) ? value : undefined;
}

export function parseAppointmentQuery(raw: RawSearchParams): AppointmentQuery {
  const view = first(raw.view) as AppointmentView | undefined;
  const status = first(raw.status) as AppointmentStatus | undefined;
  const chamberId = Number(first(raw.chamber));

  return {
    view: view && APPOINTMENT_VIEWS.includes(view) ? view : "today",
    search: first(raw.q)?.trim() || undefined,
    chamberId: Number.isInteger(chamberId) && chamberId > 0 ? chamberId : undefined,
    status: status && APPOINTMENT_STATUSES.includes(status) ? status : undefined,
    from: isoDate(first(raw.from)),
    to: isoDate(first(raw.to)),
    page: Number.isInteger(Number(first(raw.page))) && Number(first(raw.page)) > 1 ? Number(first(raw.page)) : undefined,
  };
}

export function buildAppointmentQuery(query: Partial<AppointmentQuery>) {
  const params = new URLSearchParams();
  if (query.view) params.set("view", query.view);
  if (query.search) params.set("q", query.search);
  if (query.chamberId) params.set("chamber", String(query.chamberId));
  if (query.status) params.set("status", query.status);
  if (query.from) params.set("from", query.from);
  if (query.to) params.set("to", query.to);
  if (query.page && query.page > 1) params.set("page", String(query.page));
  const value = params.toString();

  return value ? `?${value}` : "";
}
